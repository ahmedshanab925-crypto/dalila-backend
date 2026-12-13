@extends('layouts.admin')

@section('title', $product->name . ' — DALILA Scarves Admin')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="font-serif text-2xl font-bold tracking-wide text-[#1F2D2A]">{{ $product->name }}</h1>
            <p class="text-xs text-[#64736E] mt-0.5">{{ $product->category?->name ?? 'Scarf' }} &bull; SKU {{ $product->sku }} &bull; {{ $product->brand }}</p>
        </div>
        <div class="flex items-center gap-2.5">
            <a href="{{ route('admin.products.edit', $product->id) }}" class="px-5 py-2 rounded-full bg-[#0F544D] hover:bg-[#0A3F39] text-white text-xs font-semibold shadow-sm transition">
                Edit Scarf
            </a>
            <form method="POST" action="{{ route('admin.products.destroy', $product->id) }}" class="inline" data-confirm-delete data-item-type="product" data-item-name="{{ $product->name }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="px-4 py-2 rounded-full border border-[#FECACA] bg-[#FDECEC] hover:bg-[#FEE2E2] text-xs font-semibold text-[#B42318] transition">
                    Delete
                </button>
            </form>
            <a href="{{ route('admin.products.index') }}" class="px-4 py-2 rounded-full border border-[#E3DFD7] bg-white hover:bg-[#F3EFE8] text-xs font-medium text-[#4A5A55] transition">
                &larr; Back
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left: Details & Description -->
        <div class="lg:col-span-7 bg-white rounded-2xl border border-[#E3DFD7] shadow-[0_6px_24px_rgba(15,84,77,0.05)] p-6 space-y-5">
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 pb-5 border-b border-[#EFECE4]">
                <div class="p-3 rounded-xl bg-[#FAF7F2] border border-[#EFECE4]">
                    <span class="text-[11px] text-[#64736E] block">Base Price</span>
                    <strong class="text-base font-bold text-[#1F2D2A]">{{ number_format($product->price, 0) }} EGP</strong>
                </div>
                <div class="p-3 rounded-xl bg-[#FAF7F2] border border-[#EFECE4]">
                    <span class="text-[11px] text-[#64736E] block">Discount</span>
                    <strong class="text-base font-bold text-[#0F544D]">{{ $product->discount_percentage }}%</strong>
                </div>
                <div class="p-3 rounded-xl bg-[#FAF7F2] border border-[#EFECE4]">
                    <span class="text-[11px] text-[#64736E] block">Stock</span>
                    <strong class="text-base font-bold text-[#1F2D2A]">{{ $product->stock_quantity }}</strong>
                </div>
                <div class="p-3 rounded-xl bg-[#FAF7F2] border border-[#EFECE4]">
                    <span class="text-[11px] text-[#64736E] block">Total Sales</span>
                    <strong class="text-base font-bold text-[#0F544D]">{{ $product->sales_count }}</strong>
                </div>
            </div>

            <div>
                <h2 class="text-xs font-semibold uppercase tracking-wider text-[#64736E] mb-2">Editorial Description</h2>
                <p class="text-sm text-[#4A5A55] leading-relaxed">{{ $product->description ?? 'No description provided.' }}</p>
            </div>

            @if (! empty($product->colors))
                <div class="pt-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-[#64736E] block mb-2">Available Shades</span>
                    <div class="flex flex-wrap items-center gap-2.5">
                        @foreach ($product->colors as $hex)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#FAF7F2] border border-[#E3DFD7] text-[11px] font-mono text-[#4A5A55]">
                                <span class="w-4 h-4 rounded-full border border-[#E3DFD7]" style="background-color: {{ $hex }}"></span>
                                {{ $hex }}
                            </span>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <!-- Right: Gallery Showcase -->
        <div class="lg:col-span-5 bg-white rounded-2xl border border-[#E3DFD7] shadow-[0_6px_24px_rgba(15,84,77,0.05)] p-6 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-[#EFECE4]">
                <h2 class="text-sm font-semibold text-[#1F2D2A]">Product Gallery</h2>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $product->stock_status === 'sold_out' || $product->stock_quantity <= 0 ? 'bg-[#FDECEC] text-[#DC2626]' : 'bg-[#E7F6EC] text-[#15803D]' }}">
                    {{ $product->stock_status === 'sold_out' || $product->stock_quantity <= 0 ? 'Sold Out' : 'Available' }}
                </span>
            </div>

            @if ($product->images->isNotEmpty())
                <div class="grid grid-cols-2 gap-3">
                    @foreach ($product->images as $img)
                        <div class="relative rounded-xl overflow-hidden border border-[#E3DFD7] bg-[#FAF7F2]">
                            @include('admin.partials.thumb', [
                                'path' => $img->image_path,
                                'alt' => $product->name,
                                'size' => 'w-full h-36',
                            ])
                            @if ($img->is_primary)
                                <span class="absolute top-2 left-2 px-2 py-0.5 rounded-md bg-[#0F544D] text-white text-[10px] font-semibold">Primary</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-xs text-[#64736E] py-6 text-center">No images uploaded for this scarf.</p>
            @endif
        </div>
    </div>
@endsection
