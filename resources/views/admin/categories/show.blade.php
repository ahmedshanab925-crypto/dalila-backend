@extends('layouts.admin')

@section('title', $category->name . ' — DALILA Scarves Admin')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            @include('admin.partials.thumb', [
                'path' => $category->image,
                'alt' => $category->name,
                'initial' => $category->name,
                'size' => 'w-16 h-16',
            ])
            <div>
                <h1 class="font-serif text-2xl font-bold tracking-wide text-[#1F2D2A]">{{ $category->name }}</h1>
                <p class="text-xs text-[#64736E] mt-0.5">{{ $category->subtitle ?? 'Curated Collection' }} &bull; {{ $category->brand }} &bull; Slug: {{ $category->slug }}</p>
            </div>
        </div>
        <div class="flex items-center gap-2.5">
            <a href="{{ route('admin.categories.edit', $category->id) }}" class="px-5 py-2 rounded-full bg-[#0F544D] hover:bg-[#0A3F39] text-white text-xs font-semibold shadow-sm transition">
                Edit Category
            </a>
            <form method="POST" action="{{ route('admin.categories.destroy', $category->id) }}" class="inline" data-confirm-delete data-item-type="category" data-item-name="{{ $category->name }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="px-4 py-2 rounded-full border border-[#FECACA] bg-[#FDECEC] hover:bg-[#FEE2E2] text-xs font-semibold text-[#B42318] transition">
                    Delete
                </button>
            </form>
            <a href="{{ route('admin.categories.index') }}" class="px-4 py-2 rounded-full border border-[#E3DFD7] bg-white hover:bg-[#F3EFE8] text-xs font-medium text-[#4A5A55] transition">
                &larr; Back
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-8 space-y-5">
            <div class="bg-white rounded-2xl border border-[#E3DFD7] shadow-[0_6px_24px_rgba(15,84,77,0.05)] p-6 space-y-4">
                <h2 class="text-sm font-semibold text-[#1F2D2A] pb-3 border-b border-[#EFECE4]">Collection Description</h2>
                <p class="text-sm text-[#4A5A55] leading-relaxed">{{ $category->description ?? 'No description provided.' }}</p>
            </div>

            <div class="bg-white rounded-2xl border border-[#E3DFD7] shadow-[0_6px_24px_rgba(15,84,77,0.05)] p-6">
                <h2 class="text-sm font-semibold text-[#1F2D2A] mb-4">Linked Scarves ({{ $category->products_count }})</h2>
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
                            @forelse ($category->products as $prod)
                                <tr class="hover:bg-[#FAF7F2] transition">
                                    <td class="py-3 px-3">
                                        <div class="flex items-center gap-3">
                                            @include('admin.partials.thumb', [
                                                'path' => $prod->primaryImage?->image_path,
                                                'alt' => $prod->name,
                                                'size' => 'w-10 h-10',
                                            ])
                                            <div>
                                                <a href="{{ route('admin.products.show', $prod->id) }}" class="text-[13px] font-semibold text-[#1F2D2A] hover:text-[#0F544D]">
                                                    {{ $prod->name }}
                                                </a>
                                                <div class="text-[11px] text-[#87948F]">SKU {{ $prod->sku }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3 px-3 text-[13px] font-medium text-[#1F2D2A]">{{ number_format($prod->price, 0) }} EGP</td>
                                    <td class="py-3 px-3 text-center">
                                        <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $prod->stock_status === 'sold_out' || $prod->stock_quantity <= 0 ? 'bg-[#FDECEC] text-[#DC2626]' : 'bg-[#E7F6EC] text-[#15803D]' }}">
                                            {{ $prod->stock_status === 'sold_out' || $prod->stock_quantity <= 0 ? 'Sold out' : 'Available' }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="py-6 text-center text-xs text-[#64736E]">No scarves linked to this category yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="lg:col-span-4 bg-white rounded-2xl border border-[#E3DFD7] shadow-[0_6px_24px_rgba(15,84,77,0.05)] p-6 space-y-4">
            <h2 class="text-sm font-semibold text-[#1F2D2A] pb-3 border-b border-[#EFECE4]">Summary</h2>
            <div class="space-y-3 text-xs">
                <div class="flex justify-between">
                    <span class="text-[#64736E]">Visibility</span>
                    <span class="px-2.5 py-0.5 rounded-full font-semibold {{ $category->is_visible ? 'bg-[#E7F6EC] text-[#15803D]' : 'bg-[#EFECE4] text-[#4A5A55]' }}">
                        {{ $category->is_visible ? 'Visible' : 'Hidden' }}
                    </span>
                </div>
                <div class="flex justify-between">
                    <span class="text-[#64736E]">Linked Scarves</span>
                    <span class="font-semibold text-[#0F544D]">{{ $category->products_count }} products</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-[#64736E]">Best Seller Flag</span>
                    <span class="font-semibold text-[#1F2D2A]">{{ $category->is_best_seller ? 'Yes' : 'No' }}</span>
                </div>
            </div>
        </div>
    </div>
@endsection
