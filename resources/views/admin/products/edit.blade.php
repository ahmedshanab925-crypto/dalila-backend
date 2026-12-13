@extends('layouts.admin')

@section('title', 'Edit ' . $product->name . ' — DALILA Scarves Admin')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="font-serif text-2xl font-bold tracking-wide text-[#1F2D2A]">Edit Scarf: {{ $product->name }}</h1>
            <p class="text-xs text-[#64736E] mt-0.5">SKU {{ $product->sku }} &bull; {{ $product->category?->name ?? 'Uncategorized' }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.products.show', $product->id) }}" class="px-4 py-2 rounded-xl border border-[#E3DFD7] bg-white hover:border-[#0F544D] text-xs font-medium text-[#4A5A55] hover:text-[#0F544D] transition">
                View Scarf
            </a>
            <a href="{{ route('admin.products.index') }}" class="px-4 py-2 rounded-xl border border-[#E3DFD7] bg-white hover:border-[#0F544D] text-xs font-medium text-[#4A5A55] hover:text-[#0F544D] transition">
                &larr; Back to Collections
            </a>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.products.update', $product->id) }}" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        @csrf
        @method('PUT')

        <!-- Left Column: Product Information & Pricing -->
        <div class="lg:col-span-8 space-y-5">
            <div class="bg-white rounded-2xl border border-[#E3DFD7] shadow-[0_6px_24px_rgba(15,84,77,0.05)] p-6 space-y-4">
                <h2 class="text-sm font-semibold text-[#1F2D2A] pb-3 border-b border-[#EFECE4]">Scarf Identity &amp; Description</h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Category *</label>
                        <select name="category_id" required class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" {{ old('category_id', $product->category_id) == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">SKU *</label>
                        <input type="text" name="sku" value="{{ old('sku', $product->sku) }}" required class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Product Name *</label>
                        <input type="text" name="name" value="{{ old('name', $product->name) }}" required class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Slug</label>
                        <input type="text" name="slug" value="{{ old('slug', $product->slug) }}" class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Description</label>
                    <textarea name="description" rows="4" class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">{{ old('description', $product->description) }}</textarea>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-[#E3DFD7] shadow-[0_6px_24px_rgba(15,84,77,0.05)] p-6 space-y-4">
                <h2 class="text-sm font-semibold text-[#1F2D2A] pb-3 border-b border-[#EFECE4]">Pricing, Stock &amp; Swatches</h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Price (EGP) *</label>
                        <input type="number" step="0.01" name="price" value="{{ old('price', $product->price) }}" required class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Discount (%)</label>
                        <input type="number" min="0" max="100" name="discount_percentage" value="{{ old('discount_percentage', $product->discount_percentage) }}" class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Stock Quantity</label>
                        <input type="number" min="0" name="stock_quantity" value="{{ old('stock_quantity', $product->stock_quantity) }}" class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Stock Status</label>
                        <select name="stock_status" class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                            <option value="available" {{ old('stock_status', $product->stock_status) === 'available' ? 'selected' : '' }}>Available</option>
                            <option value="sold_out" {{ old('stock_status', $product->stock_status) === 'sold_out' ? 'selected' : '' }}>Sold Out</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Colors (JSON hex array)</label>
                    <input type="text" name="colors" value="{{ old('colors', json_encode($product->colors ?? [])) }}" class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm font-mono text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                </div>
            </div>
        </div>

        <!-- Right Column: Media & Visibility -->
        <div class="lg:col-span-4 space-y-5">
            <div class="bg-white rounded-2xl border border-[#E3DFD7] shadow-[0_6px_24px_rgba(15,84,77,0.05)] p-6 space-y-4">
                <h2 class="text-sm font-semibold text-[#1F2D2A] pb-3 border-b border-[#EFECE4]">Primary Image</h2>
                @php
                    $prim = $product->images->firstWhere('is_primary', true) ?? $product->images->first();
                    $hasProdImg = $prim && file_exists(public_path($prim->image_path));
                @endphp
                <img id="prodEditPreview" src="{{ $hasProdImg ? asset($prim->image_path) : '' }}" alt="{{ $product->name }}" class="w-full h-44 rounded-xl object-cover border border-[#E3DFD7] {{ $hasProdImg ? '' : 'hidden' }}">
                <input type="file" name="image" accept="image/*" data-preview="prodEditPreview" class="block w-full text-xs text-[#4A5A55]">
            </div>

            <div class="bg-white rounded-2xl border border-[#E3DFD7] shadow-[0_6px_24px_rgba(15,84,77,0.05)] p-6 space-y-3">
                <h2 class="text-sm font-semibold text-[#1F2D2A] pb-3 border-b border-[#EFECE4]">Storefront Visibility</h2>
                <label class="flex items-center justify-between p-3 rounded-xl bg-[#FAF7F2] border border-[#E3DFD7] cursor-pointer">
                    <span class="text-xs font-semibold text-[#2C4A44]">Show product in store</span>
                    <input type="checkbox" name="is_visible" value="1" {{ old('is_visible', $product->is_visible) ? 'checked' : '' }} class="rounded border-[#D2CBC0] text-[#0F544D]">
                </label>
                <label class="flex items-center justify-between p-3 rounded-xl bg-[#FAF7F2] border border-[#E3DFD7] cursor-pointer">
                    <span class="text-xs font-semibold text-[#2C4A44]">Best seller highlight</span>
                    <input type="checkbox" name="is_best_seller" value="1" {{ old('is_best_seller', $product->is_best_seller) ? 'checked' : '' }} class="rounded border-[#D2CBC0] text-[#0F544D]">
                </label>
                <label class="flex items-center justify-between p-3 rounded-xl bg-[#FAF7F2] border border-[#E3DFD7] cursor-pointer">
                    <span class="text-xs font-semibold text-[#2C4A44]">Save as draft</span>
                    <input type="checkbox" name="is_draft" value="1" {{ old('is_draft', $product->is_draft) ? 'checked' : '' }} class="rounded border-[#D2CBC0] text-[#0F544D]">
                </label>
            </div>

            <div class="flex items-center gap-3">
                <button type="submit" class="flex-1 px-5 py-3 rounded-full bg-[#0F544D] hover:bg-[#0A3F39] text-white text-xs font-semibold shadow-[0_8px_18px_-4px_rgba(15,84,77,0.3)] transition">
                    Update Product
                </button>
                <a href="{{ route('admin.products.index') }}" class="px-5 py-3 rounded-full border border-[#E3DFD7] bg-white hover:bg-[#F3EFE8] text-xs font-semibold text-[#4A5A55] transition">
                    Back
                </a>
            </div>
        </div>
    </form>
@endsection
