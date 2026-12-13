@extends('layouts.admin')

@section('title', 'Category — DALILA Scarves Admin')

@section('content')
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-semibold text-[#1F2D2A]">Categories & Collections</h1>
            <p class="text-xs text-[#64736E] mt-0.5">Manage scarf collections and store visibility.</p>
        </div>
        <a href="{{ route('admin.categories.create') }}" class="px-4 py-2.5 rounded-lg bg-[#0F544D] hover:bg-[#0A3F39] text-white text-xs font-medium shadow-sm transition">
            + Add Collection
        </a>
    </div>

    <div class="bg-white rounded-xl border border-[#E3DFD7] shadow-sm p-5">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="bg-[#F3EFE8] text-xs font-medium text-[#64736E]">
                        <th class="py-2.5 px-3 rounded-l-lg">Category</th>
                        <th class="py-2.5 px-3">Subtitle</th>
                        <th class="py-2.5 px-3">Products</th>
                        <th class="py-2.5 px-3">Status</th>
                        <th class="py-2.5 px-3 rounded-r-lg text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EFECE4]">
                    @forelse ($categories as $category)
                        <tr class="hover:bg-[#FAF7F2] transition">
                            <td class="py-3 px-3">
                                <div class="flex items-center gap-3">
                                    @include('admin.partials.thumb', [
                                        'path' => $category->image,
                                        'alt' => $category->name,
                                        'initial' => $category->name,
                                        'size' => 'w-10 h-10',
                                    ])
                                    <div>
                                        <a href="{{ route('admin.categories.show', $category->id) }}" class="text-[13px] font-medium text-[#1F2D2A] hover:text-[#0F544D]">
                                            {{ $category->name }}
                                        </a>
                                        <div class="text-[11px] text-[#87948F]">{{ $category->slug }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-3 text-[13px] text-[#4A5A55]">{{ $category->subtitle ?? '—' }}</td>
                            <td class="py-3 px-3 text-[13px] font-medium text-[#1F2D2A]">{{ $category->products_count }}</td>
                            <td class="py-3 px-3 space-x-1">
                                <span class="inline-block px-2.5 py-1 rounded-md text-[11px] font-medium {{ $category->is_visible ? 'bg-[#E7F6EC] text-[#15803D]' : 'bg-[#EFECE4] text-[#4A5A55]' }}">
                                    {{ $category->is_visible ? 'Visible' : 'Hidden' }}
                                </span>
                                @if ($category->is_best_seller)
                                    <span class="inline-block px-2.5 py-1 rounded-md text-[11px] font-medium bg-[#DFEDE6] text-[#0F544D]">Best Seller</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-right text-xs space-x-3">
                                <a href="{{ route('admin.categories.show', $category->id) }}" class="text-[#4A5A55] hover:text-[#0F544D]">View</a>
                                <a href="{{ route('admin.categories.edit', $category->id) }}" class="text-[#0F544D] font-medium hover:underline">Edit</a>
                                <form method="POST" action="{{ route('admin.categories.destroy', $category->id) }}" class="inline" data-confirm-delete data-item-type="category" data-item-name="{{ $category->name }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[#DC2626] hover:underline">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-xs text-[#64736E]">No categories found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
