@extends('layouts.admin')

@section('title', 'Add Collection — DALILA Scarves Admin')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="font-serif text-2xl font-bold tracking-wide text-[#1F2D2A]">Add Collection</h1>
            <p class="text-xs text-[#64736E] mt-0.5">Create a new scarf category or curated collection.</p>
        </div>
        <a href="{{ route('admin.categories.index') }}" class="px-4 py-2 rounded-xl border border-[#E3DFD7] bg-white hover:border-[#0F544D] text-xs font-medium text-[#4A5A55] hover:text-[#0F544D] transition">
            &larr; Back to Categories
        </a>
    </div>

    <form method="POST" action="{{ route('admin.categories.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        @csrf

        <div class="lg:col-span-8 bg-white rounded-2xl border border-[#E3DFD7] shadow-[0_6px_24px_rgba(15,84,77,0.05)] p-6 space-y-4">
            <h2 class="text-sm font-semibold text-[#1F2D2A] pb-3 border-b border-[#EFECE4]">Collection Details</h2>

            <div>
                <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Name *</label>
                <input type="text" name="name" value="{{ old('name') }}" required class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Slug (optional)</label>
                    <input type="text" name="slug" value="{{ old('slug') }}" class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Subtitle</label>
                    <input type="text" name="subtitle" value="{{ old('subtitle') }}" placeholder="e.g. Light & Flowy" class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Brand</label>
                <input type="text" name="brand" value="{{ old('brand', 'DALILA') }}" class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Description</label>
                <textarea name="description" rows="4" class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">{{ old('description') }}</textarea>
            </div>
        </div>

        <div class="lg:col-span-4 space-y-5">
            <div class="bg-white rounded-2xl border border-[#E3DFD7] shadow-[0_6px_24px_rgba(15,84,77,0.05)] p-6 space-y-4">
                <h2 class="text-sm font-semibold text-[#1F2D2A] pb-3 border-b border-[#EFECE4]">Category Cover</h2>
                <input type="file" name="image" accept="image/*" data-preview="catCreatePreview" class="block w-full text-xs text-[#4A5A55]">
                <img id="catCreatePreview" alt="Preview" class="hidden w-full h-40 rounded-xl object-cover border border-[#E3DFD7]">
            </div>

            <div class="bg-white rounded-2xl border border-[#E3DFD7] shadow-[0_6px_24px_rgba(15,84,77,0.05)] p-6 space-y-3">
                <h2 class="text-sm font-semibold text-[#1F2D2A] pb-3 border-b border-[#EFECE4]">Publishing Options</h2>
                <label class="flex items-center justify-between p-3 rounded-xl bg-[#FAF7F2] border border-[#E3DFD7] cursor-pointer">
                    <span class="text-xs font-semibold text-[#2C4A44]">Show in store</span>
                    <input type="checkbox" name="is_visible" value="1" {{ old('is_visible', true) ? 'checked' : '' }} class="rounded border-[#D2CBC0] text-[#0F544D]">
                </label>
                <label class="flex items-center justify-between p-3 rounded-xl bg-[#FAF7F2] border border-[#E3DFD7] cursor-pointer">
                    <span class="text-xs font-semibold text-[#2C4A44]">Best seller</span>
                    <input type="checkbox" name="is_best_seller" value="1" {{ old('is_best_seller') ? 'checked' : '' }} class="rounded border-[#D2CBC0] text-[#0F544D]">
                </label>
                <label class="flex items-center justify-between p-3 rounded-xl bg-[#FAF7F2] border border-[#E3DFD7] cursor-pointer">
                    <span class="text-xs font-semibold text-[#2C4A44]">Save as draft</span>
                    <input type="checkbox" name="is_draft" value="1" {{ old('is_draft') ? 'checked' : '' }} class="rounded border-[#D2CBC0] text-[#0F544D]">
                </label>
            </div>

            <div class="flex items-center gap-3">
                <button type="submit" class="flex-1 px-5 py-3 rounded-full bg-[#0F544D] hover:bg-[#0A3F39] text-white text-xs font-semibold shadow-[0_8px_18px_-4px_rgba(15,84,77,0.3)] transition">
                    Create Category
                </button>
                <a href="{{ route('admin.categories.index') }}" class="px-5 py-3 rounded-full border border-[#E3DFD7] bg-white hover:bg-[#F3EFE8] text-xs font-semibold text-[#4A5A55] transition">
                    Cancel
                </a>
            </div>
        </div>
    </form>
@endsection
