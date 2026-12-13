<?php

namespace Database\Seeders;

use App\Models\CartItem;
use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with real storefront data & images.
     */
    public function run(): void
    {
        $password = Hash::make('password');

        // 1. Admin Account
        $admin = User::forceCreate([
            'name' => 'Asmaa Kandil',
            'email' => 'admin@dalila.com',
            'phone' => '+20 100 555 0101',
            'password' => $password,
            'role' => 'admin',
            'job_role' => 'Store Manager - General & Executive',
            'avatar' => 'img/avatars/avatar-sara.jpg',
            'cover_photo' => 'img/brand/story-portrait.png',
            'city' => 'Mansoura',
            'address' => 'Hay Elgam3a',
            'is_active' => true,
            'last_login_at' => now()->subHours(2),
            'email_verified_at' => now(),
        ]);

        // 2. Five Sample Customers
        $customersData = [
            [
                'name' => 'Mariam Hassan',
                'email' => 'mariam.hassan@example.com',
                'phone' => '+20 101 234 5678',
                'city' => 'Mansoura',
                'address' => 'El Gomhoria St, Building 14',
                'last_login_at' => now()->subHours(5),
            ],
            [
                'name' => 'Nourhan El-Sayed',
                'email' => 'nourhan.elsayed@example.com',
                'phone' => '+20 102 345 6789',
                'city' => 'Cairo',
                'address' => 'Nasr City, Abbas El Akkad St',
                'last_login_at' => now()->subDays(1),
            ],
            [
                'name' => 'Salma Adel',
                'email' => 'salma.adel@example.com',
                'phone' => '+20 111 456 7890',
                'city' => 'Alexandria',
                'address' => 'Smouha, Fawzy Moaz St',
                'last_login_at' => now()->subDays(2),
            ],
            [
                'name' => 'Hager Tarek',
                'email' => 'hager.tarek@example.com',
                'phone' => '+20 122 567 8901',
                'city' => 'Giza',
                'address' => 'Dokki, Tahrir St, Apt 6',
                'last_login_at' => now()->subDays(3),
            ],
            [
                'name' => 'Yara Mahmoud',
                'email' => 'yara.mahmoud@example.com',
                'phone' => '+20 155 678 9012',
                'city' => 'Tanta',
                'address' => 'El Bahr St, Tower 3',
                'last_login_at' => now()->subDays(6),
            ],
        ];

        $customers = [];
        foreach ($customersData as $data) {
            $customers[] = User::forceCreate([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => $password,
                'role' => 'customer',
                'avatar' => 'img/avatars/avatar-sara.jpg',
                'city' => $data['city'],
                'address' => $data['address'],
                'is_active' => true,
                'last_login_at' => $data['last_login_at'],
                'email_verified_at' => now(),
            ]);
        }

        // 3. Categories, Products (with gallery images), and Blog Articles from dalila-scarves
        $this->call([
            CategorySeeder::class,
            ProductSeeder::class,
            ArticleSeeder::class,
        ]);

        $products = Product::orderBy('id')->get()->values();

        // 4. Discount Coupons
        $couponPercent = Coupon::create([
            'code' => 'DALILA10',
            'type' => 'percentage',
            'value' => 10.00,
            'min_order_amount' => 300.00,
            'usage_limit' => 200,
            'used_count' => 18,
            'expires_at' => now()->addMonths(3),
            'is_active' => true,
        ]);

        $couponFixed = Coupon::create([
            'code' => 'WELCOME50',
            'type' => 'fixed',
            'value' => 50.00,
            'min_order_amount' => 400.00,
            'usage_limit' => 100,
            'used_count' => 9,
            'expires_at' => now()->addMonths(2),
            'is_active' => true,
        ]);

        Coupon::create([
            'code' => 'EID20',
            'type' => 'percentage',
            'value' => 20.00,
            'min_order_amount' => 600.00,
            'usage_limit' => 50,
            'used_count' => 50,
            'expires_at' => now()->subDays(5),
            'is_active' => false,
        ]);

        // 5. Orders across all statuses + Order Items
        $ordersSpecs = [
            [
                'order_number' => '021231',
                'user' => $customers[0],
                'coupon' => $couponPercent,
                'status' => 'completed',
                'payment_method' => 'cash_on_delivery',
                'payment_status' => 'paid',
                'shipping_cost' => 45.00,
                'discount_amount' => 78.00,
                'created_at' => now()->subDays(7),
                'lines' => [
                    ['product' => $products[0], 'color' => '#568276', 'qty' => 2],
                ],
            ],
            [
                'order_number' => '021232',
                'user' => $customers[1],
                'coupon' => $couponFixed,
                'status' => 'shipped',
                'payment_method' => 'card',
                'payment_status' => 'paid',
                'shipping_cost' => 50.00,
                'discount_amount' => 50.00,
                'created_at' => now()->subDays(3),
                'lines' => [
                    ['product' => $products[1], 'color' => '#568276', 'qty' => 1],
                    ['product' => $products[4], 'color' => '#0f544d', 'qty' => 1],
                ],
            ],
            [
                'order_number' => '021233',
                'user' => $customers[2],
                'coupon' => null,
                'status' => 'processing',
                'payment_method' => 'cash_on_delivery',
                'payment_status' => 'pending',
                'shipping_cost' => 50.00,
                'discount_amount' => 0.00,
                'created_at' => now()->subHours(10),
                'lines' => [
                    ['product' => $products[3], 'color' => '#568276', 'qty' => 1],
                    ['product' => $products[2], 'color' => '#6d7b56', 'qty' => 1],
                ],
            ],
            [
                'order_number' => '021234',
                'user' => $customers[3],
                'coupon' => null,
                'status' => 'cancelled',
                'payment_method' => 'card',
                'payment_status' => 'failed',
                'shipping_cost' => 45.00,
                'discount_amount' => 0.00,
                'created_at' => now()->subDays(5),
                'lines' => [
                    ['product' => $products[7], 'color' => '#efe9df', 'qty' => 1],
                ],
            ],
            [
                'order_number' => '021235',
                'user' => $customers[4],
                'coupon' => $couponPercent,
                'status' => 'completed',
                'payment_method' => 'instapay',
                'payment_status' => 'paid',
                'shipping_cost' => 45.00,
                'discount_amount' => 48.00,
                'created_at' => now()->subDays(2),
                'lines' => [
                    ['product' => $products[9], 'color' => '#2b3d4f', 'qty' => 1],
                ],
            ],
        ];

        $orders = [];
        foreach ($ordersSpecs as $spec) {
            $subtotal = 0.0;
            foreach ($spec['lines'] as $line) {
                $unit = round((float) $line['product']->price * (1 - ((int) $line['product']->discount_percentage / 100)), 2);
                $subtotal += $unit * $line['qty'];
            }
            $totalPrice = max(0, $subtotal - $spec['discount_amount'] + $spec['shipping_cost']);

            $order = Order::create([
                'order_number' => $spec['order_number'],
                'user_id' => $spec['user']->id,
                'coupon_id' => $spec['coupon']?->id,
                'subtotal' => $subtotal,
                'discount_amount' => $spec['discount_amount'],
                'shipping_cost' => $spec['shipping_cost'],
                'total_price' => $totalPrice,
                'status' => $spec['status'],
                'payment_method' => $spec['payment_method'],
                'payment_status' => $spec['payment_status'],
                'shipping_address' => "{$spec['user']->address}, {$spec['user']->city}",
                'created_at' => $spec['created_at'],
                'updated_at' => $spec['created_at'],
            ]);

            foreach ($spec['lines'] as $line) {
                $unitPrice = round((float) $line['product']->price * (1 - ((int) $line['product']->discount_percentage / 100)), 2);
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $line['product']->id,
                    'product_name' => $line['product']->name,
                    'selected_color' => $line['color'],
                    'unit_price' => $unitPrice,
                    'quantity' => $line['qty'],
                    'total_price' => $unitPrice * $line['qty'],
                ]);
            }

            $orders[] = $order;
        }

        // 6. Notifications
        $notificationsData = [
            [
                'user_id' => $admin->id,
                'order_id' => $orders[2]->id,
                'type' => 'confirmed',
                'title' => 'New Order Confirmed #021233',
                'message' => 'Salma Adel placed a new order totaling '.number_format((float) $orders[2]->total_price, 2).' EGP.',
                'is_read' => false,
            ],
            [
                'user_id' => $admin->id,
                'order_id' => $orders[2]->id,
                'type' => 'processed',
                'title' => 'Order #021233 Ready for Packing',
                'message' => 'Inventory verified for Textured Scarf and Printed Floral Scarf.',
                'is_read' => false,
            ],
            [
                'user_id' => $admin->id,
                'order_id' => $orders[1]->id,
                'type' => 'shipped',
                'title' => 'Order #021232 Dispatched',
                'message' => 'Courier picked up package bound for Cairo (Nourhan El-Sayed).',
                'is_read' => true,
            ],
            [
                'user_id' => $admin->id,
                'order_id' => $orders[0]->id,
                'type' => 'delivered',
                'title' => 'Order #021231 Delivered',
                'message' => 'Mariam Hassan received order #021231 in Mansoura. Payment settled.',
                'is_read' => true,
            ],
            [
                'user_id' => $admin->id,
                'order_id' => null,
                'type' => 'system',
                'title' => 'Out of Stock Alert',
                'message' => 'Summer Breeze Scarf (SKU 021239) is currently sold out. Consider restocking.',
                'is_read' => false,
            ],
            [
                'user_id' => $customers[1]->id,
                'order_id' => $orders[1]->id,
                'type' => 'shipped',
                'title' => 'Your DALILA Order #021232 Has Shipped',
                'message' => 'Your scarves are on the way to Nasr City, Cairo.',
                'is_read' => false,
            ],
        ];

        foreach ($notificationsData as $notif) {
            Notification::create($notif);
        }

        // 7. Sample Cart Items & Wishlists
        CartItem::create([
            'user_id' => $customers[0]->id,
            'product_id' => $products[2]->id,
            'selected_color' => '#6d7b56',
            'quantity' => 1,
        ]);
        CartItem::create([
            'user_id' => $customers[0]->id,
            'product_id' => $products[3]->id,
            'selected_color' => '#568276',
            'quantity' => 1,
        ]);
        CartItem::create([
            'user_id' => $customers[2]->id,
            'product_id' => $products[6]->id,
            'selected_color' => '#a79989',
            'quantity' => 1,
        ]);

        Wishlist::create(['user_id' => $customers[0]->id, 'product_id' => $products[0]->id]);
        Wishlist::create(['user_id' => $customers[0]->id, 'product_id' => $products[1]->id]);
        Wishlist::create(['user_id' => $customers[1]->id, 'product_id' => $products[4]->id]);
        Wishlist::create(['user_id' => $customers[2]->id, 'product_id' => $products[7]->id]);

        // 8. Sample Contact Messages
        ContactMessage::create([
            'name' => 'Farida Nabil',
            'email' => 'farida.nabil@example.com',
            'phone' => '+20 109 876 5432',
            'subject' => 'Restock inquiry for Summer Breeze Scarf',
            'message' => 'Hello DALILA team! Will the Summer Breeze Scarf be restocked before next month?',
            'is_read' => false,
        ]);

        ContactMessage::create([
            'name' => 'Dina Sherif',
            'email' => 'dina.sherif@example.com',
            'phone' => '+20 114 222 3344',
            'subject' => 'Wholesale & Boutique Collaboration',
            'message' => 'We run a modest fashion boutique in Zamalek and would love to discuss carrying the DALILA Chiffon and Pleated collections.',
            'is_read' => true,
        ]);

        Cache::flush();
    }
}
