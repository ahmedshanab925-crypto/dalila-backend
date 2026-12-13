@extends('layouts.admin')

@section('title', 'Blog Articles — DALILA Scarves Admin')

@section('content')
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-semibold text-[#1F2D2A]">Blog Articles</h1>
            <p class="text-xs text-[#64736E] mt-0.5">Publish styling guides and scarf care articles.</p>
        </div>
        <a href="{{ route('admin.articles.create') }}" class="px-4 py-2.5 rounded-lg bg-[#0F544D] hover:bg-[#0A3F39] text-white text-xs font-medium shadow-sm transition">
            + New Article
        </a>
    </div>

    <div class="bg-white rounded-xl border border-[#E3DFD7] shadow-sm p-5">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="bg-[#F3EFE8] text-xs font-medium text-[#64736E]">
                        <th class="py-2.5 px-3 rounded-l-lg">Article</th>
                        <th class="py-2.5 px-3">Tag</th>
                        <th class="py-2.5 px-3">Author</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                        <th class="py-2.5 px-3 rounded-r-lg text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EFECE4]">
                    @forelse ($articles as $article)
                        <tr class="hover:bg-[#FAF7F2] transition">
                            <td class="py-3 px-3">
                                <div class="flex items-center gap-3">
                                    @include('admin.partials.thumb', [
                                        'path' => $article->cover_image,
                                        'alt' => $article->title,
                                        'size' => 'w-12 h-9',
                                    ])
                                    <div>
                                        <a href="{{ route('admin.articles.show', $article->id) }}" class="text-[13px] font-medium text-[#1F2D2A] hover:text-[#0F544D]">
                                            {{ $article->title }}
                                        </a>
                                        <div class="text-[11px] text-[#87948F]">{{ $article->slug }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-3 text-[13px] text-[#4A5A55]">{{ $article->category_tag }}</td>
                            <td class="py-3 px-3 text-[13px] text-[#4A5A55]">{{ $article->author?->name ?? '—' }}</td>
                            <td class="py-3 px-3 text-center">
                                <span class="inline-block px-3 py-1 rounded-md text-[11px] font-medium {{ $article->is_published ? 'bg-[#E7F6EC] text-[#15803D]' : 'bg-[#EFECE4] text-[#4A5A55]' }}">
                                    {{ $article->is_published ? 'Published' : 'Draft' }}
                                </span>
                            </td>
                            <td class="py-3 px-3 text-right text-xs space-x-3">
                                <a href="{{ route('admin.articles.show', $article->id) }}" class="text-[#4A5A55] hover:text-[#0F544D]">View</a>
                                <a href="{{ route('admin.articles.edit', $article->id) }}" class="text-[#0F544D] font-medium hover:underline">Edit</a>
                                <form method="POST" action="{{ route('admin.articles.destroy', $article->id) }}" class="inline" data-confirm-delete data-item-type="article" data-item-name="{{ $article->title }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[#DC2626] hover:underline">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-xs text-[#64736E]">No articles found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div>{{ $articles->links() }}</div>
@endsection
