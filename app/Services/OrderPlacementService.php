<?php

namespace App\Services;

use App\Jobs\DispatchOrderNotificationJob;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderPlacementService
{
    /**
     * Create an order transactionally with stock protection, coupon application, and queued notification.
     *
     * @param  array<int, array{product_id: int|string, quantity: int|string, selected_color?: ?string}>  $items
     * @param  array{
     *   user_id: int,
     *   coupon_id?: int|string|null,
     *   coupon_code?: ?string,
     *   shipping_cost?: float|int|string,
     *   payment_method?: string,
     *   payment_status?: string,
     *   status?: string,
     *   shipping_address?: ?string
     * }  $attributes
     */
    public function placeOrder(array $attributes, array $items): Order
    {
        $order = DB::transaction(function () use ($attributes, $items) {
            $subtotal = 0.0;
            $preparedItems = [];

            foreach ($items as $index => $line) {
                $product = Product::lockForUpdate()->findOrFail($line['product_id']);
                $qty = (int) $line['quantity'];

                if (! empty($attributes['enforce_server_shipping']) && (! $product->is_visible || $product->is_draft)) {
                    throw ValidationException::withMessages([
                        "items.{$index}.product_id" => ["{$product->name} is not available for purchase."],
                    ]);
                }

                if ($product->stock_quantity < $qty) {
                    throw ValidationException::withMessages([
                        "items.{$index}.quantity" => ["Insufficient stock for {$product->name}. Available: {$product->stock_quantity}."],
                    ]);
                }

                $unitPrice = round((float) $product->price * (1 - ((int) $product->discount_percentage / 100)), 2);
                $lineTotal = round($unitPrice * $qty, 2);
                $subtotal += $lineTotal;

                $preparedItems[] = [
                    'product' => $product,
                    'quantity' => $qty,
                    'selected_color' => $line['selected_color'] ?? null,
                    'unit_price' => $unitPrice,
                    'total_price' => $lineTotal,
                ];
            }

            $coupon = null;
            $discountAmount = 0.0;

            if (! empty($attributes['coupon_id'])) {
                $coupon = Coupon::lockForUpdate()->find($attributes['coupon_id']);
            } elseif (! empty($attributes['coupon_code'])) {
                $coupon = Coupon::lockForUpdate()
                    ->where('code', strtoupper(trim((string) $attributes['coupon_code'])))
                    ->first();
            }

            if ($coupon && $coupon->is_active
                && (! $coupon->expires_at || ! $coupon->expires_at->isPast())
                && ($coupon->usage_limit === null || $coupon->used_count < $coupon->usage_limit)
                && ($coupon->min_order_amount === null || $subtotal >= (float) $coupon->min_order_amount)
            ) {
                $discountAmount = $coupon->type === 'percentage'
                    ? round($subtotal * ((float) $coupon->value / 100), 2)
                    : min((float) $coupon->value, $subtotal);
                $coupon->increment('used_count');
            }

            $shippingCost = ! empty($attributes['enforce_server_shipping'])
                ? (float) config('store.shipping_cost', 85.0)
                : (float) ($attributes['shipping_cost'] ?? 0);
            $totalPrice = max(0, round($subtotal - $discountAmount + $shippingCost, 2));

            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'user_id' => (int) $attributes['user_id'],
                'coupon_id' => $coupon?->id,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'shipping_cost' => $shippingCost,
                'total_price' => $totalPrice,
                'status' => $attributes['status'] ?? 'processing',
                'payment_method' => $attributes['payment_method'] ?? 'cash_on_delivery',
                'payment_status' => $attributes['payment_status'] ?? 'pending',
                'shipping_address' => $attributes['shipping_address'] ?? null,
            ]);

            foreach ($preparedItems as $item) {
                /** @var Product $product */
                $product = $item['product'];

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'selected_color' => $item['selected_color'],
                    'unit_price' => $item['unit_price'],
                    'quantity' => $item['quantity'],
                    'total_price' => $item['total_price'],
                ]);

                $newStock = max(0, $product->stock_quantity - $item['quantity']);
                $product->update([
                    'stock_quantity' => $newStock,
                    'stock_status' => $newStock > 0 ? 'available' : 'sold_out',
                    'sales_count' => $product->sales_count + $item['quantity'],
                ]);
            }

            if (! empty($attributes['clear_cart'])) {
                CartItem::where('user_id', (int) $attributes['user_id'])->delete();
            }

            return $order;
        });

        DispatchOrderNotificationJob::dispatch(
            $order->user_id,
            $order->id,
            'confirmed',
            "Order #{$order->order_number} Confirmed",
            "Your DALILA order #{$order->order_number} has been placed and is now {$order->status}."
        );

        return $order;
    }

    /**
     * Update an existing order inside a transaction, restoring product stock and sales counts
     * if status transitions into 'cancelled', and dispatch status notification on change.
     */
    public function updateOrder(Order $order, array $validated): Order
    {
        $result = DB::transaction(function () use ($order, $validated) {
            $lockedOrder = Order::with('items')->lockForUpdate()->findOrFail($order->id);
            $previousStatus = $lockedOrder->status;
            $nextStatus = $validated['status'] ?? $previousStatus;
            $shouldRestoreStock = $nextStatus === 'cancelled' && $previousStatus !== 'cancelled';

            if (array_key_exists('shipping_cost', $validated)) {
                $validated['total_price'] = max(
                    0,
                    round((float) $lockedOrder->subtotal - (float) $lockedOrder->discount_amount + (float) $validated['shipping_cost'], 2)
                );
            }

            $lockedOrder->update($validated);

            if ($shouldRestoreStock) {
                foreach ($lockedOrder->items as $item) {
                    if (! $item->product_id) {
                        continue;
                    }

                    $product = Product::lockForUpdate()->find($item->product_id);
                    if (! $product) {
                        continue;
                    }

                    $newStock = $product->stock_quantity + (int) $item->quantity;
                    $product->update([
                        'stock_quantity' => $newStock,
                        'stock_status' => $newStock > 0 ? 'available' : $product->stock_status,
                        'sales_count' => max(0, $product->sales_count - (int) $item->quantity),
                    ]);
                }
            }

            return [
                'order' => $lockedOrder,
                'previous_status' => $previousStatus,
                'next_status' => $nextStatus,
            ];
        });

        /** @var Order $updatedOrder */
        $updatedOrder = $result['order'];

        if ($result['next_status'] !== $result['previous_status']) {
            $notifType = match ($result['next_status']) {
                'processing' => 'processed',
                'shipped' => 'shipped',
                'completed' => 'delivered',
                default => 'system',
            };

            DispatchOrderNotificationJob::dispatch(
                $updatedOrder->user_id,
                $updatedOrder->id,
                $notifType,
                "Order #{$updatedOrder->order_number} ".ucfirst($result['next_status']),
                "Order #{$updatedOrder->order_number} status updated to {$result['next_status']}."
            );
        }

        return $updatedOrder;
    }

    private function generateOrderNumber(): string
    {
        do {
            $number = str_pad((string) rand(100000, 999999), 6, '0', STR_PAD_LEFT);
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }
}
