<?php

namespace App\Http\Controllers\API;

use App\Models\Article;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ArticleController extends BaseApiController
{
    /**
     * List published storefront blog articles with author details (cached).
     */
    public function index(Request $request): JsonResponse
    {
        $suffix = 'store_index:'.md5(json_encode($request->query()));

        $articles = $this->rememberResource('articles', $suffix, function () use ($request) {
            $query = Article::select([
                'id',
                'author_id',
                'title',
                'slug',
                'category_tag',
                'cover_image',
                'excerpt',
                'content',
                'is_published',
                'published_at',
                'created_at',
                'updated_at',
            ])
                ->with('author:id,name,avatar,job_role')
                ->where('is_published', true);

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

    /**
     * Show a single published storefront article (cached).
     */
    public function show(int|string $id): JsonResponse
    {
        $article = $this->rememberResource('articles', "store_show:{$id}", function () use ($id) {
            return Article::select([
                'id',
                'author_id',
                'title',
                'slug',
                'category_tag',
                'cover_image',
                'excerpt',
                'content',
                'is_published',
                'published_at',
                'created_at',
                'updated_at',
            ])
                ->with('author:id,name,avatar,job_role')
                ->where('is_published', true)
                ->find($id);
        }, 20);

        if (! $article) {
            return $this->errorResponse('Article not found.', 404);
        }

        return $this->successResponse($article, 'Article retrieved successfully', 200);
    }
}
