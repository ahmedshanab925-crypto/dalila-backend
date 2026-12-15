<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ArticleController extends Controller
{
    public function index(): View
    {
        $articles = Article::with('author')->latest()->paginate(15);

        return view('admin.articles.index', compact('articles'));
    }

    public function create(): View
    {
        return view('admin.articles.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:articles,slug'],
            'category_tag' => ['required', 'string', 'max:100'],
            'cover_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'mimetypes:image/jpeg,image/png,image/gif,image/webp', 'max:2048'],
            'excerpt' => ['required', 'string'],
            'content' => ['required', 'string'],
            'is_published' => ['sometimes', 'boolean'],
        ]);

        $validated['content'] = Article::sanitizeHtml($validated['content']);

        $validated['author_id'] = $request->user()->id;
        $validated['slug'] = $this->resolveUniqueSlug(Article::class, $validated['title'], $validated['slug'] ?? null);
        $validated['is_published'] = $request->boolean('is_published');
        if ($validated['is_published']) {
            $validated['published_at'] = now();
        }

        if ($request->hasFile('cover_image')) {
            $validated['cover_image'] = $this->saveUploadedImage($request->file('cover_image'), 'articles');
        }

        Article::create($validated);
        $this->invalidateResourceCache('articles');

        return redirect()->route('admin.articles.index')->with('success', 'Article created successfully.');
    }

    public function show(int|string $id): View
    {
        $article = Article::with('author')->findOrFail($id);

        return view('admin.articles.show', compact('article'));
    }

    public function edit(int|string $id): View
    {
        $article = Article::findOrFail($id);

        return view('admin.articles.edit', compact('article'));
    }

    public function update(Request $request, int|string $id): RedirectResponse
    {
        $article = Article::findOrFail($id);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('articles', 'slug')->ignore($article->id)],
            'category_tag' => ['required', 'string', 'max:100'],
            'cover_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'mimetypes:image/jpeg,image/png,image/gif,image/webp', 'max:2048'],
            'excerpt' => ['required', 'string'],
            'content' => ['required', 'string'],
            'is_published' => ['sometimes', 'boolean'],
        ]);

        $validated['content'] = Article::sanitizeHtml($validated['content']);

        $validated['slug'] = $this->resolveUniqueSlug(Article::class, $validated['title'], $validated['slug'] ?? $article->slug, $article->id);
        $validated['is_published'] = $request->boolean('is_published');

        if ($request->hasFile('cover_image')) {
            $this->deletePublicFile($article->cover_image);
            $validated['cover_image'] = $this->saveUploadedImage($request->file('cover_image'), 'articles');
        }

        $article->update($validated);
        $this->invalidateResourceCache('articles');

        return redirect()->route('admin.articles.index')->with('success', 'Article updated successfully.');
    }

    public function destroy(int|string $id): RedirectResponse
    {
        $article = Article::findOrFail($id);
        $this->deletePublicFile($article->cover_image);
        $article->delete();
        $this->invalidateResourceCache('articles');

        return redirect()->route('admin.articles.index')->with('success', 'Article deleted successfully.');
    }
}
