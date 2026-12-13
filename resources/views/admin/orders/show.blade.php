@extends('layouts.admin')

@section('title', 'Order #' . $order->order_number . ' — DALILA Scarves Admin')

@section('content')
    @php
        $badgeClass = match ($order->status) {
            'completed' => 'bg-[#E7F6EC] text-[#15803D]',
            'processing' => 'bg-[#FEF3C7] text-[#D97706]',
            'cancelled' => 'bg-[#FDECEC] text-[#DC2626]',
            'shipped' => 'bg-[#E0F2FE] text-[#0369A1]',
            default => 'bg-[#EFECE4] text-[#4A5A55]',
        };
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="font-serif text-2xl font-bold tracking-wide text-[#1F2D2A]">Order #{{ $order->order_number }}</h1>
                <span class="px-3 py-0.5 rounded-full text-[11px] font-semibold capitalize {{ $badgeClass }}">{{ $order->status }}</span>
            </div>
            <p class="text-xs text-[#64736E] mt-0.5">Placed {{ $order->created_at?->format('M d, Y \a\t h:i A') }}</p>
        </div>
        <div class="flex items-center gap-2.5">
            <a href="{{ route('admin.orders.edit', $order->id) }}" class="px-5 py-2 rounded-full bg-[#0F544D] hover:bg-[#0A3F39] text-white text-xs font-semibold shadow-sm transition">
                Edit Status
            </a>
            <form method="POST" action="{{ route('admin.orders.destroy', $order->id) }}" class="inline" data-confirm-delete data-item-type="order" data-item-name="#{{ $order->order_number }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="px-4 py-2 rounded-full border border-[#FECACA] bg-[#FDECEC] hover:bg-[#FEE2E2] text-xs font-semibold text-[#B42318] transition">
                    Delete
                </button>
            </form>
            <a href="{{ route('admin.orders.index') }}" class="px-4 py-2 rounded-full border border-[#E3DFD7] bg-white hover:bg-[#F3EFE8] text-xs font-medium text-[#4A5A55] transition">
                &larr; Back
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left: Items Table -->
        <div class="lg:col-span-8 bg-white rounded-2xl border border-[#E3DFD7] shadow-[0_6px_24px_rgba(15,84,77,0.05)] p-6">
            <h2 class="text-sm font-semibold text-[#1F2D2A] mb-4">Order Items</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="bg-[#F3EFE8] text-xs font-medium text-[#64736E]">
                            <th class="py-2.5 px-3 rounded-l-lg">Product</th>
                            <th class="py-2.5 px-3">Color</th>
                            <th class="py-2.5 px-3">Unit Price</th>
                            <th class="py-2.5 px-3">Qty</th>
                            <th class="py-2.5 px-3 rounded-r-lg text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFECE4]">
                        @foreach ($order->items as $item)
                            <tr class="hover:bg-[#FAF7F2] transition">
                                <td class="py-3 px-3 font-medium text-[#1F2D2A]">{{ $item->product_name }}</td>
                                <td class="py-3 px-3 text-[#4A5A55]">
                                    @if ($item->selected_color)
                                        <span class="inline-flex items-center gap-1.5 text-xs font-mono">
                                            <span class="w-3.5 h-3.5 rounded-full border border-[#E3DFD7]" style="background-color: {{ $item->selected_color }}"></span>
                                            {{ $item->selected_color }}
                                        </span>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="py-3 px-3">{{ number_format($item->unit_price, 0) }} EGP</td>
                                <td class="py-3 px-3">{{ $item->quantity }}</td>
                                <td class="py-3 px-3 text-right font-semibold text-[#0F544D]">{{ number_format($item->total_price, 0) }} EGP</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Right: Customer & Summary -->
        <div class="lg:col-span-4 space-y-5">
            <div class="bg-white rounded-2xl border border-[#E3DFD7] shadow-[0_6px_24px_rgba(15,84,77,0.05)] p-6 space-y-3 text-xs">
                <h2 class="text-sm font-semibold text-[#1F2D2A] pb-3 border-b border-[#EFECE4]">Customer &amp; Shipping</h2>
                <div><span class="text-[#64736E] block">Customer</span><strong class="text-[#1F2D2A]">{{ $order->user?->name ?? 'Guest' }}</strong> ({{ $order->user?->email }})</div>
                <div><span class="text-[#64736E] block">Shipping Address</span><span class="text-[#1F2D2A]">{{ $order->shipping_address ?? '—' }}</span></div>
                <div><span class="text-[#64736E] block">Payment</span><strong class="capitalize text-[#1F2D2A]">{{ str_replace('_', ' ', $order->payment_method) }} ({{ $order->payment_status }})</strong></div>
            </div>

            <div class="bg-white rounded-2xl border border-[#E3DFD7] shadow-[0_6px_24px_rgba(15,84,77,0.05)] p-6 space-y-2.5 text-xs">
                <h2 class="text-sm font-semibold text-[#1F2D2A] pb-3 border-b border-[#EFECE4]">Payment Breakdown</h2>
                <div class="flex justify-between"><span class="text-[#64736E]">Subtotal</span><span>{{ number_format($order->subtotal, 0) }} EGP</span></div>
                <div class="flex justify-between"><span class="text-[#64736E]">Shipping</span><span>{{ number_format($order->shipping_cost, 0) }} EGP</span></div>
                <div class="flex justify-between"><span class="text-[#64736E]">Discount</span><span class="text-[#0F544D]">-{{ number_format($order->discount_amount, 0) }} EGP</span></div>
                <div class="flex justify-between pt-2.5 border-t border-[#EFECE4] text-sm font-bold"><span class="text-[#1F2D2A]">Total</span><span class="text-[#0F544D]">{{ number_format($order->total_price, 0) }} EGP</span></div>
            </div>
        </div>
    </div>
@endsection
