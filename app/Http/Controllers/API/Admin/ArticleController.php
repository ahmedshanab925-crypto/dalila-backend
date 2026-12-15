<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\API\BaseApiController;
use App\Models\Article;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ArticleController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $suffix = 'admin_index:'.md5(json_encode($request->query()));

        $articles = $this->rememberResource('articles', $suffix, function () use ($request) {
            $query = Article::with('author:id,name,avatar,job_role');

            if ($request->filled('is_published')) {
                $query->where('is_published', filter_var($request->input('is_published'), FILTER_VALIDATE_BOOLEAN));
            }

            if ($request->filled('category_tag')) {
                $query->where('category_tag', $request->input('category_tag'));
            }

            if ($request->filled('search')) {
                $search = $request->input('search');
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('excerpt', 'like', "%{$search}%");
                });
            }

            return $query->latest('published_at')->latest()->get();
        }, 20);

        return $this->successResponse($articles, 'Articles retrieved successfully', 200);
    }

    public function show(int|string $id): JsonResponse
    {
        $article = $this->rememberResource('articles', "admin_show:{$id}", function () use ($id) {
            return Article::with('author:id,name,avatar,job_role')->find($id);
        }, 20);

        if (! $article) {
            return $this->errorResponse('Article not found.', 404);
        }

        return $this->successResponse($article, 'Article retrieved successfully', 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'author_id' => ['nullable', 'exists:users,id'],
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:articles,slug'],
            'category_tag' => ['required', 'string', 'max:100'],
            'cover_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'mimetypes:image/jpeg,image/png,image/gif,image/webp', 'max:2048'],
            'excerpt' => ['required', 'string'],
            'content' => ['required', 'string'],
            'is_published' => ['sometimes', 'boolean'],
            'published_at' => ['nullable', 'date'],
        ]);

        $validated['content'] = Article::sanitizeHtml($validated['content']);

        $validated['author_id'] = $validated['author_id'] ?? $request->user()->id;
        $validated['slug'] = $this->resolveUniqueSlug(Article::class, $validated['title'], $validated['slug'] ?? null);
        $validated['is_published'] = $validated['is_published'] ?? true;

        if ($validated['is_published'] && empty($validated['published_at'])) {
            $validated['published_at'] = now();
        }

        if ($request->hasFile('cover_image')) {
            $validated['cover_image'] = $this->saveUploadedImage($request->file('cover_image'), 'articles');
        }

        $article = Article::create($validated);
        $this->invalidateResourceCache('articles');

        return $this->successResponse(
            $article->fresh('author:id,name,avatar,job_role'),
            'Article created successfully',
            201
        );
    }

    public function update(Request $request, int|string $id): JsonResponse
    {
        $article = Article::find($id);

        if (! $article) {
            return $this->errorResponse('Article not found.', 404);
        }

        $validated = $request->validate([
            'author_id' => ['sometimes', 'exists:users,id'],
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('articles', 'slug')->ignore($article->id)],
            'category_tag' => ['sometimes', 'required', 'string', 'max:100'],
            'cover_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'mimetypes:image/jpeg,image/png,image/gif,image/webp', 'max:2048'],
            'excerpt' => ['sometimes', 'required', 'string'],
            'content' => ['sometimes', 'required', 'string'],
            'is_published' => ['sometimes', 'boolean'],
            'published_at' => ['nullable', 'date'],
        ]);

        if (array_key_exists('content', $validated)) {
            $validated['content'] = Article::sanitizeHtml($validated['content']);
        }

        if (array_key_exists('slug', $validated) || array_key_exists('title', $validated)) {
            $sourceTitle = $validated['title'] ?? $article->title;
            $explicitSlug = $validated['slug'] ?? $article->slug;
            $validated['slug'] = $this->resolveUniqueSlug(Article::class, $sourceTitle, $explicitSlug, $article->id);
        }

        if ($request->hasFile('cover_image')) {
            $this->deletePublicFile($article->cover_image);
            $validated['cover_image'] = $this->saveUploadedImage($request->file('cover_image'), 'articles');
        }

        $article->update($validated);
        $this->invalidateResourceCache('articles');

        return $this->successResponse(
            $article->fresh('author:id,name,avatar,job_role'),
            'Article updated successfully',
            200
        );
    }

    public function destroy(int|string $id): JsonResponse
    {
        $article = Article::find($id);

        if (! $article) {
            return $this->errorResponse('Article not found.', 404);
        }

        $this->deletePublicFile($article->cover_image);
        $article->delete();
        $this->invalidateResourceCache('articles');

        return $this->messageResponse('Article deleted successfully', 200);
    }
}
