@extends('layouts.admin')

@section('title', 'Collections — DALILA Scarves Admin')

@section('content')
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-semibold text-[#1F2D2A]">Scarves Collection</h1>
            <p class="text-xs text-[#64736E] mt-0.5">Manage scarf SKUs, pricing, stock, and gallery images.</p>
        </div>
        <a href="{{ route('admin.products.create') }}" class="px-4 py-2.5 rounded-lg bg-[#0F544D] hover:bg-[#0A3F39] text-white text-xs font-medium shadow-sm transition">
            + Add New Scarves
        </a>
    </div>

    <div class="bg-white rounded-xl border border-[#E3DFD7] shadow-sm p-5">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="bg-[#F3EFE8] text-xs font-medium text-[#64736E]">
                        <th class="py-2.5 px-3 rounded-l-lg">Product</th>
                        <th class="py-2.5 px-3">Category</th>
                        <th class="py-2.5 px-3">Price</th>
                        <th class="py-2.5 px-3">Sales</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                        <th class="py-2.5 px-3 rounded-r-lg text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EFECE4]">
                    @forelse ($products as $product)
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
                            <td class="py-3 px-3 text-[13px] text-[#4A5A55]">{{ $product->category?->name ?? '—' }}</td>
                            <td class="py-3 px-3 text-[13px] font-medium text-[#1F2D2A]">
                                {{ number_format($product->price, 0) }}EGP
                                @if ($product->discount_percentage > 0)
                                    <span class="text-[11px] text-[#15803D]">(-{{ $product->discount_percentage }}%)</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-[13px] font-semibold text-[#1F2D2A]">{{ $product->sales_count }}</td>
                            <td class="py-3 px-3 text-center">
                                @if ($product->stock_status === 'sold_out' || $product->stock_quantity <= 0)
                                    <span class="inline-block px-3 py-1 rounded-md text-[11px] font-medium bg-[#FDECEC] text-[#DC2626]">Sold out</span>
                                @else
                                    <span class="inline-block px-3 py-1 rounded-md text-[11px] font-medium bg-[#E7F6EC] text-[#15803D]">Available</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-right text-xs space-x-3">
                                <a href="{{ route('admin.products.show', $product->id) }}" class="text-[#4A5A55] hover:text-[#0F544D]">View</a>
                                <a href="{{ route('admin.products.edit', $product->id) }}" class="text-[#0F544D] font-medium hover:underline">Edit</a>
                                <form method="POST" action="{{ route('admin.products.destroy', $product->id) }}" class="inline" data-confirm-delete data-item-type="product" data-item-name="{{ $product->name }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[#DC2626] hover:underline">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-xs text-[#64736E]">No products found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div>{{ $products->links() }}</div>
@endsection
