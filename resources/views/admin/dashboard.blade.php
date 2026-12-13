@extends('layouts.admin')

@section('title', 'Home — DALILA Scarves Admin')

@section('content')
    @php
        $rev = (float) $totals['revenue'];
        $salesDisplay = $rev >= 1000 ? rtrim(rtrim(number_format($rev / 1000, 1), '0'), '.') . 'k' : number_format($rev, 0);
    @endphp

    <!-- KPI Top Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
        <!-- Products Card -->
        <div class="bg-white rounded-xl border border-[#E3DFD7] shadow-sm p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <div>
                    <div class="text-xs font-medium text-[#64736E]">Products</div>
                    <div class="text-2xl font-bold text-[#1F2D2A] mt-1.5">{{ $totals['products_count'] }}</div>
                </div>
                <div class="w-9 h-9 rounded-full bg-[#DFEDE6] text-[#4A5A55] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                </div>
            </div>
            <div class="text-xs text-[#64736E] mt-3">{{ $totals['low_stock_count'] }} Low-stock products</div>
        </div>

        <!-- Customers Card -->
        <div class="bg-white rounded-xl border border-[#E3DFD7] shadow-sm p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <div>
                    <div class="text-xs font-medium text-[#64736E]">Customers</div>
                    <div class="text-2xl font-bold text-[#1F2D2A] mt-1.5">{{ $totals['customers_count'] }}</div>
                </div>
                <div class="w-9 h-9 rounded-full bg-[#DFEDE6] text-[#4A5A55] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20v-2a4 4 0 00-4-4H7a4 4 0 00-4 4v2m14-9a4 4 0 11-8 0 4 4 0 018 0zm4 9v-2a3 3 0 00-2-2.83"/></svg>
                </div>
            </div>
            <div class="text-xs text-[#64736E] mt-3">+12.5% clients</div>
        </div>

        <!-- Orders Card -->
        <div class="bg-white rounded-xl border border-[#E3DFD7] shadow-sm p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <div>
                    <div class="text-xs font-medium text-[#64736E]">Orders</div>
                    <div class="text-2xl font-bold text-[#1F2D2A] mt-1.5">{{ $totals['orders_count'] }}</div>
                </div>
                <div class="w-9 h-9 rounded-full bg-[#DFEDE6] text-[#4A5A55] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 7h12l1 13H5L6 7z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 7a3 3 0 016 0"/></svg>
                </div>
            </div>
            <div class="text-xs text-[#64736E] mt-3"><span class="text-[#15803D] font-medium">↑ 4.1%</span> The previous period</div>
        </div>

        <!-- Sales Card -->
        <div class="bg-white rounded-xl border border-[#E3DFD7] shadow-sm p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <div>
                    <div class="text-xs font-medium text-[#64736E]">Sales</div>
                    <div class="text-2xl font-bold text-[#1F2D2A] mt-1.5">{{ $salesDisplay }}</div>
                </div>
                <div class="w-9 h-9 rounded-full bg-[#DFEDE6] text-[#4A5A55] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 7h12l1 13H5L6 7z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 7a3 3 0 016 0"/></svg>
                </div>
            </div>
            <div class="text-xs text-[#64736E] mt-3"><span class="text-[#15803D] font-medium">↑ 12.5%</span> The past 6 months</div>
        </div>
    </div>

    <!-- Middle Row: Products (Left) & Best Seller (Right) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <!-- Products Table -->
        <div class="lg:col-span-7 bg-white rounded-xl border border-[#E3DFD7] shadow-sm p-5">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-[15px] font-semibold text-[#1F2D2A]">Products</h2>
                <a href="{{ route('admin.products.index') }}" class="text-xs font-medium text-[#4A5A55] hover:text-[#0F544D] inline-flex items-center gap-1">
                    View All <span aria-hidden="true">↗</span>
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="bg-[#F3EFE8] text-xs font-medium text-[#64736E]">
                            <th class="py-2.5 px-3 rounded-l-lg">Product</th>
                            <th class="py-2.5 px-3">Price</th>
                            <th class="py-2.5 px-3 rounded-r-lg text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFECE4]">
                        @forelse ($latest_products as $product)
                            <tr class="hover:bg-[#FAF7F2] transition">
                                <td class="py-3 px-3">
                                    <div class="flex items-center gap-3">
                                        <input type="checkbox" class="rounded border-[#D2CBC0] text-[#0F544D]">
                                        @include('admin.partials.thumb', [
                                            'path' => $product->primaryImage?->image_path,
                                            'alt' => $product->name,
                                            'size' => 'w-10 h-10',
                                        ])
                                        <div>
                                            <div class="text-[11px] text-[#87948F]">{{ $product->sku }}</div>
                                            <a href="{{ route('admin.products.show', $product->id) }}" class="text-[13px] font-medium text-[#1F2D2A] hover:text-[#0F544D]">
                                                {{ $product->name }}
                                            </a>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 px-3 text-[13px] font-medium text-[#2C4A44]">
                                    {{ number_format($product->price, 0) }}EGP
                                </td>
                                <td class="py-3 px-3 text-center">
                                    @if ($product->stock_status === 'sold_out' || $product->stock_quantity <= 0)
                                        <span class="inline-block px-3 py-1 rounded-md text-[11px] font-medium bg-[#FDECEC] text-[#DC2626]">Sold out</span>
                                    @else
                                        <span class="inline-block px-3 py-1 rounded-md text-[11px] font-medium bg-[#E7F6EC] text-[#15803D]">Available</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="py-6 text-center text-xs text-[#64736E]">No products available yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Best Seller Table -->
        <div class="lg:col-span-5 bg-white rounded-xl border border-[#E3DFD7] shadow-sm p-5">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-[15px] font-semibold text-[#1F2D2A]">Best seller</h2>
                <a href="{{ route('admin.products.index', ['best_seller' => 1]) }}" class="text-xs font-medium text-[#4A5A55] hover:text-[#0F544D] inline-flex items-center gap-1">
                    View All <span aria-hidden="true">↗</span>
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="bg-[#F3EFE8] text-xs font-medium text-[#64736E]">
                            <th class="py-2.5 px-3 rounded-l-lg">Product</th>
                            <th class="py-2.5 px-3">Price</th>
                            <th class="py-2.5 px-3 rounded-r-lg text-right">Sales</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFECE4]">
                        @forelse ($top_selling_products as $product)
                            <tr class="hover:bg-[#FAF7F2] transition">
                                <td class="py-3 px-3">
                                    <div class="flex items-center gap-3">
                                        @include('admin.partials.thumb', [
                                            'path' => $product->primaryImage?->image_path,
                                            'alt' => $product->name,
                                            'size' => 'w-10 h-10',
                                        ])
                                        <div>
                                            <div class="text-[11px] text-[#87948F]">{{ $product->sku }}</div>
                                            <a href="{{ route('admin.products.show', $product->id) }}" class="text-[13px] font-medium text-[#1F2D2A] hover:text-[#0F544D]">
                                                {{ $product->name }}
                                            </a>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 px-3 text-[13px] font-medium text-[#2C4A44]">
                                    {{ number_format($product->price, 0) }}EGP
                                </td>
                                <td class="py-3 px-3 text-right text-[13px] font-semibold text-[#1F2D2A]">
                                    {{ $product->sales_count }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="py-6 text-center text-xs text-[#64736E]">No sales recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Bottom Row: Quick Action (Left) & Latest Orders (Right) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <!-- Quick Action -->
        <div class="lg:col-span-4 bg-white rounded-xl border border-[#E3DFD7] shadow-sm p-5">
            <h2 class="text-[15px] font-semibold text-[#1F2D2A] mb-4">Quick Action</h2>
            <div class="space-y-2.5">
                <a href="{{ route('admin.products.create') }}"
                   class="w-full flex items-center gap-3 px-4 py-3 rounded-lg bg-[#FAF7F2] hover:bg-[#DFEDE6] border border-[#E3DFD7] text-[13px] font-medium text-[#1F2D2A] transition">
                    <span class="text-[#0F544D] font-bold text-base leading-none">+</span>
                    <span>Add New Scarves</span>
                </a>

                <a href="{{ route('admin.orders.index') }}"
                   class="w-full flex items-center gap-3 px-4 py-3 rounded-lg bg-[#FAF7F2] hover:bg-[#DFEDE6] border border-[#E3DFD7] text-[13px] font-medium text-[#1F2D2A] transition">
                    <svg class="w-4 h-4 text-[#0F544D]" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 7h12l1 13H5L6 7z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 7a3 3 0 016 0"/></svg>
                    <span>View Orders</span>
                </a>

                <a href="{{ route('admin.categories.create') }}"
                   class="w-full flex items-center gap-3 px-4 py-3 rounded-lg bg-[#FAF7F2] hover:bg-[#DFEDE6] border border-[#E3DFD7] text-[13px] font-medium text-[#1F2D2A] transition">
                    <svg class="w-4 h-4 text-[#0F544D]" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h5v5H4V5zm10 0h5a1 1 0 011 1v5h-6V5zM4 14h6v6H5a1 1 0 01-1-1v-5zm10 0h6v5a1 1 0 01-1 1h-5v-6z"/></svg>
                    <span>Add Collection</span>
                </a>

                <a href="{{ route('admin.coupons.create') }}"
                   class="w-full flex items-center gap-3 px-4 py-3 rounded-lg bg-[#FAF7F2] hover:bg-[#DFEDE6] border border-[#E3DFD7] text-[13px] font-medium text-[#1F2D2A] transition">
                    <svg class="w-4 h-4 text-[#0F544D]" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M4 7a2 2 0 012-2h12a2 2 0 012 2v3a2 2 0 000 4v3a2 2 0 01-2 2H6a2 2 0 01-2-2v-3a2 2 0 000-4V7z"/></svg>
                    <span>Create Discount Coupon</span>
                </a>
            </div>
        </div>

        <!-- Latest Orders Table -->
        <div class="lg:col-span-8 bg-white rounded-xl border border-[#E3DFD7] shadow-sm p-5">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-[15px] font-semibold text-[#1F2D2A]">Latest Orders</h2>
                <a href="{{ route('admin.orders.index') }}" class="text-xs font-medium text-[#4A5A55] hover:text-[#0F544D] inline-flex items-center gap-1">
                    View All <span aria-hidden="true">↗</span>
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="bg-[#F3EFE8] text-xs font-medium text-[#64736E]">
                            <th class="py-2.5 px-3 rounded-l-lg">Order</th>
                            <th class="py-2.5 px-3">Customer</th>
                            <th class="py-2.5 px-3">Products</th>
                            <th class="py-2.5 px-3">Total</th>
                            <th class="py-2.5 px-3 rounded-r-lg text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFECE4]">
                        @forelse ($recent_orders as $order)
                            @php
                                $badgeClass = match ($order->status) {
                                    'completed' => 'bg-[#E7F6EC] text-[#15803D]',
                                    'processing' => 'bg-[#FEF3C7] text-[#D97706]',
                                    'cancelled' => 'bg-[#FDECEC] text-[#DC2626]',
                                    'shipped' => 'bg-[#E0F2FE] text-[#0369A1]',
                                    default => 'bg-[#EFECE4] text-[#4A5A55]',
                                };
                            @endphp
                            <tr class="hover:bg-[#FAF7F2] transition">
                                <td class="py-3.5 px-3 text-[13px] text-[#64736E]">
                                    <a href="{{ route('admin.orders.show', $order->id) }}" class="hover:text-[#0F544D] font-medium">
                                        {{ $order->order_number }}
                                    </a>
                                </td>
                                <td class="py-3.5 px-3 text-[13px] font-medium text-[#1F2D2A]">
                                    {{ $order->user?->name ?? 'Guest' }}
                                </td>
                                <td class="py-3.5 px-3 text-[13px] text-[#4A5A55]">
                                    {{ $order->items_count }} {{ \Illuminate\Support\Str::plural('Product', $order->items_count) }}
                                </td>
                                <td class="py-3.5 px-3 text-[13px] font-medium text-[#1F2D2A]">
                                    {{ number_format($order->total_price, 0) }}EGP
                                </td>
                                <td class="py-3.5 px-3 text-center">
                                    <span class="inline-block px-3 py-1 rounded-md text-[11px] font-medium capitalize {{ $badgeClass }}">
                                        {{ $order->status }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-xs text-[#64736E]">No orders yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
