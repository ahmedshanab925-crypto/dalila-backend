@extends('layouts.admin')

@section('title', ($query ? "Search: {$query}" : 'Search') . ' — DALILA Scarves Admin')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="font-serif text-2xl font-bold tracking-wide text-[#1F2D2A]">
                @if ($query !== '')
                    Search Results for &ldquo;{{ $query }}&rdquo;
                @else
                    Global Store Search
                @endif
            </h1>
            <p class="text-xs text-[#64736E] mt-0.5">
                @if ($query !== '')
                    Found {{ $total }} {{ \Illuminate\Support\Str::plural('match', $total) }} across products, orders, users, and categories.
                @else
                    Type a keyword in the top search bar to explore products, orders, users, and categories.
                @endif
            </p>
        </div>
        <a href="{{ route('admin.dashboard') }}" class="px-4 py-2 rounded-xl border border-[#E3DFD7] bg-white hover:border-[#0F544D] text-xs font-medium text-[#4A5A55] hover:text-[#0F544D] transition">
            &larr; Back to Dashboard
        </a>
    </div>

    @if ($query !== '' && $total === 0)
        <div class="bg-white rounded-2xl border border-[#E3DFD7] shadow-sm p-12 text-center">
            <div class="w-12 h-12 mx-auto rounded-2xl bg-[#DFEDE6] text-[#0F544D] flex items-center justify-center mb-3">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </div>
            <h2 class="text-base font-semibold text-[#1F2D2A]">No matching records found</h2>
            <p class="text-xs text-[#64736E] mt-1">Try searching by product name, SKU, order number, customer email, or category name.</p>
        </div>
    @elseif ($query !== '')
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <!-- Products -->
            <section class="bg-white rounded-2xl border border-[#E3DFD7] shadow-sm p-5">
                <div class="flex items-center justify-between mb-3 pb-3 border-b border-[#EFECE4]">
                    <h2 class="text-sm font-semibold text-[#1F2D2A]">Products ({{ $products->count() }})</h2>
                    <a href="{{ route('admin.products.index', ['search' => $query]) }}" class="text-xs font-medium text-[#0F544D] hover:underline">Open Catalog &rarr;</a>
                </div>
                <div class="divide-y divide-[#EFECE4]">
                    @forelse ($products as $product)
                        <a href="{{ route('admin.products.show', $product->id) }}" class="flex items-center justify-between gap-3 py-3 hover:bg-[#FAF7F2] px-2 -mx-2 rounded-xl transition">
                            <div class="flex items-center gap-3 min-w-0">
                                @include('admin.partials.thumb', [
                                    'path' => $product->primaryImage?->image_path,
                                    'alt' => $product->name,
                                    'size' => 'w-10 h-10',
                                ])
                                <div class="min-w-0">
                                    <div class="text-[13px] font-semibold text-[#1F2D2A] truncate">{{ $product->name }}</div>
                                    <div class="text-[11px] text-[#64736E]">{{ $product->category?->name ?? 'Scarf' }} &bull; SKU {{ $product->sku }}</div>
                                </div>
                            </div>
                            <span class="text-xs font-semibold text-[#0F544D] shrink-0">{{ number_format($product->price, 0) }} EGP</span>
                        </a>
                    @empty
                        <p class="text-xs text-[#64736E] py-4">No matching products.</p>
                    @endforelse
                </div>
            </section>

            <!-- Orders -->
            <section class="bg-white rounded-2xl border border-[#E3DFD7] shadow-sm p-5">
                <div class="flex items-center justify-between mb-3 pb-3 border-b border-[#EFECE4]">
                    <h2 class="text-sm font-semibold text-[#1F2D2A]">Orders ({{ $orders->count() }})</h2>
                    <a href="{{ route('admin.orders.index') }}" class="text-xs font-medium text-[#0F544D] hover:underline">All Orders &rarr;</a>
                </div>
                <div class="divide-y divide-[#EFECE4]">
                    @forelse ($orders as $order)
                        <a href="{{ route('admin.orders.show', $order->id) }}" class="flex items-center justify-between gap-3 py-3 hover:bg-[#FAF7F2] px-2 -mx-2 rounded-xl transition">
                            <div>
                                <div class="text-[13px] font-semibold text-[#1F2D2A]">Order #{{ $order->order_number }}</div>
                                <div class="text-[11px] text-[#64736E]">{{ $order->user?->name ?? 'Guest' }} &bull; {{ ucfirst($order->status) }}</div>
                            </div>
                            <span class="text-xs font-semibold text-[#0F544D]">{{ number_format($order->total_price, 0) }} EGP</span>
                        </a>
                    @empty
                        <p class="text-xs text-[#64736E] py-4">No matching orders.</p>
                    @endforelse
                </div>
            </section>

            <!-- Customers / Users -->
            <section class="bg-white rounded-2xl border border-[#E3DFD7] shadow-sm p-5">
                <div class="flex items-center justify-between mb-3 pb-3 border-b border-[#EFECE4]">
                    <h2 class="text-sm font-semibold text-[#1F2D2A]">Users &amp; Customers ({{ $customers->count() }})</h2>
                    <a href="{{ route('admin.customers.index', ['search' => $query]) }}" class="text-xs font-medium text-[#0F544D] hover:underline">All Users &rarr;</a>
                </div>
                <div class="divide-y divide-[#EFECE4]">
                    @forelse ($customers as $user)
                        <a href="{{ route('admin.customers.show', $user->id) }}" class="flex items-center justify-between gap-3 py-3 hover:bg-[#FAF7F2] px-2 -mx-2 rounded-xl transition">
                            <div class="flex items-center gap-3 min-w-0">
                                @include('admin.partials.thumb', [
                                    'path' => $user->avatar,
                                    'alt' => $user->name,
                                    'initial' => $user->name,
                                    'size' => 'w-9 h-9',
                                    'round' => true,
                                ])
                                <div class="min-w-0">
                                    <div class="text-[13px] font-semibold text-[#1F2D2A] truncate">{{ $user->name }}</div>
                                    <div class="text-[11px] text-[#64736E] truncate">{{ $user->email }}</div>
                                </div>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold capitalize {{ $user->role === 'admin' ? 'bg-[#0F544D] text-white' : 'bg-[#DFEDE6] text-[#0F544D]' }}">
                                {{ $user->role }}
                            </span>
                        </a>
                    @empty
                        <p class="text-xs text-[#64736E] py-4">No matching users.</p>
                    @endforelse
                </div>
            </section>

            <!-- Categories -->
            <section class="bg-white rounded-2xl border border-[#E3DFD7] shadow-sm p-5">
                <div class="flex items-center justify-between mb-3 pb-3 border-b border-[#EFECE4]">
                    <h2 class="text-sm font-semibold text-[#1F2D2A]">Categories ({{ $categories->count() }})</h2>
                    <a href="{{ route('admin.categories.index') }}" class="text-xs font-medium text-[#0F544D] hover:underline">All Categories &rarr;</a>
                </div>
                <div class="divide-y divide-[#EFECE4]">
                    @forelse ($categories as $category)
                        <a href="{{ route('admin.categories.show', $category->id) }}" class="flex items-center justify-between gap-3 py-3 hover:bg-[#FAF7F2] px-2 -mx-2 rounded-xl transition">
                            <div class="flex items-center gap-3 min-w-0">
                                @include('admin.partials.thumb', [
                                    'path' => $category->image,
                                    'alt' => $category->name,
                                    'initial' => $category->name,
                                    'size' => 'w-10 h-10',
                                ])
                                <div class="min-w-0">
                                    <div class="text-[13px] font-semibold text-[#1F2D2A] truncate">{{ $category->name }}</div>
                                    <div class="text-[11px] text-[#64736E] truncate">{{ $category->subtitle ?? $category->slug }}</div>
                                </div>
                            </div>
                            <span class="text-xs font-medium text-[#64736E]">{{ $category->products_count }} items</span>
                        </a>
                    @empty
                        <p class="text-xs text-[#64736E] py-4">No matching categories.</p>
                    @endforelse
                </div>
            </section>
        </div>
    @endif
@endsection
