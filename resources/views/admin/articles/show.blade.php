@extends('layouts.admin')

@section('title', $article->title . ' — DALILA Scarves Admin')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <span class="px-3 py-0.5 rounded-full bg-[#DFEDE6] text-[11px] uppercase tracking-wider text-[#0F544D] font-semibold">{{ $article->category_tag }}</span>
            <h1 class="font-serif text-2xl font-bold tracking-wide text-[#1F2D2A] mt-2">{{ $article->title }}</h1>
            <p class="text-xs text-[#64736E] mt-0.5">By {{ $article->author?->name }} &bull; {{ $article->published_at?->format('M d, Y') ?? 'Draft' }}</p>
        </div>
        <div class="flex items-center gap-2.5">
            <a href="{{ route('admin.articles.edit', $article->id) }}" class="px-5 py-2 rounded-full bg-[#0F544D] hover:bg-[#0A3F39] text-white text-xs font-semibold shadow-sm transition">
                Edit Article
            </a>
            <form method="POST" action="{{ route('admin.articles.destroy', $article->id) }}" class="inline" data-confirm-delete data-item-type="article" data-item-name="{{ $article->title }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="px-4 py-2 rounded-full border border-[#FECACA] bg-[#FDECEC] hover:bg-[#FEE2E2] text-xs font-semibold text-[#B42318] transition">
                    Delete
                </button>
            </form>
            <a href="{{ route('admin.articles.index') }}" class="px-4 py-2 rounded-full border border-[#E3DFD7] bg-white hover:bg-[#F3EFE8] text-xs font-medium text-[#4A5A55] transition">
                &larr; Back
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-8 bg-white rounded-2xl border border-[#E3DFD7] shadow-[0_6px_24px_rgba(15,84,77,0.05)] p-6 space-y-4">
            <p class="text-sm font-semibold text-[#2C4A44] leading-relaxed">{{ $article->excerpt }}</p>
            <div class="prose prose-sm max-w-none text-[#4A5A55] border-t border-[#EFECE4] pt-4 space-y-3">{!! $article->safe_content !!}</div>
        </div>

        <div class="lg:col-span-4 space-y-5">
            @if ($article->cover_image && file_exists(public_path($article->cover_image)))
                <div class="bg-white rounded-2xl border border-[#E3DFD7] shadow-[0_6px_24px_rgba(15,84,77,0.05)] p-4">
                    <img src="{{ asset($article->cover_image) }}" alt="{{ $article->title }}" class="w-full h-56 object-cover rounded-xl border border-[#E3DFD7]">
                </div>
            @endif
            <div class="bg-white rounded-2xl border border-[#E3DFD7] shadow-[0_6px_24px_rgba(15,84,77,0.05)] p-6 space-y-3 text-xs">
                <h2 class="text-sm font-semibold text-[#1F2D2A] pb-3 border-b border-[#EFECE4]">Metadata</h2>
                <div class="flex justify-between"><span class="text-[#64736E]">Slug</span><span class="font-mono text-[#1F2D2A]">{{ $article->slug }}</span></div>
                <div class="flex justify-between"><span class="text-[#64736E]">Status</span><span class="px-2.5 py-0.5 rounded-full font-semibold {{ $article->is_published ? 'bg-[#E7F6EC] text-[#15803D]' : 'bg-[#EFECE4] text-[#4A5A55]' }}">{{ $article->is_published ? 'Published' : 'Draft' }}</span></div>
            </div>
        </div>
    </div>
@endsection
