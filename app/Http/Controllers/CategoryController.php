<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = Category::withCount('products')->latest()->get();

        return view('admin.categories.index', compact('categories'));
    }

    public function create(): View
    {
        return view('admin.categories.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:categories,slug'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'mimetypes:image/jpeg,image/png,image/gif,image/webp', 'max:2048'],
            'is_visible' => ['sometimes', 'boolean'],
            'is_best_seller' => ['sometimes', 'boolean'],
            'is_draft' => ['sometimes', 'boolean'],
        ]);

        $validated['slug'] = $this->resolveUniqueSlug(Category::class, $validated['name'], $validated['slug'] ?? null);
        $validated['brand'] = $validated['brand'] ?? 'DALILA';
        $validated['is_visible'] = $request->boolean('is_visible');
        $validated['is_best_seller'] = $request->boolean('is_best_seller');
        $validated['is_draft'] = $request->boolean('is_draft');

        if ($request->hasFile('image')) {
            $validated['image'] = $this->saveUploadedImage($request->file('image'), 'categories');
        }

        Category::create($validated);
        $this->invalidateResourceCache('categories', 'products', 'dashboard');

        return redirect()->route('admin.categories.index')->with('success', 'Category created successfully.');
    }

    public function show(int|string $id): View
    {
        $category = Category::with(['products.primaryImage'])->withCount('products')->findOrFail($id);

        return view('admin.categories.show', compact('category'));
    }

    public function edit(int|string $id): View
    {
        $category = Category::findOrFail($id);

        return view('admin.categories.edit', compact('category'));
    }

    public function update(Request $request, int|string $id): RedirectResponse
    {
        $category = Category::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('categories', 'slug')->ignore($category->id)],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'mimetypes:image/jpeg,image/png,image/gif,image/webp', 'max:2048'],
            'is_visible' => ['sometimes', 'boolean'],
            'is_best_seller' => ['sometimes', 'boolean'],
            'is_draft' => ['sometimes', 'boolean'],
        ]);

        $validated['slug'] = $this->resolveUniqueSlug(Category::class, $validated['name'], $validated['slug'] ?? $category->slug, $category->id);
        $validated['is_visible'] = $request->boolean('is_visible');
        $validated['is_best_seller'] = $request->boolean('is_best_seller');
        $validated['is_draft'] = $request->boolean('is_draft');

        if ($request->hasFile('image')) {
            $this->deletePublicFile($category->image);
            $validated['image'] = $this->saveUploadedImage($request->file('image'), 'categories');
        }

        $category->update($validated);
        $this->invalidateResourceCache('categories', 'products', 'dashboard');

        return redirect()->route('admin.categories.index')->with('success', 'Category updated successfully.');
    }

    public function destroy(int|string $id): RedirectResponse
    {
        $category = Category::withCount('products')->findOrFail($id);

        if ($category->products_count > 0) {
            return redirect()
                ->route('admin.categories.index')
                ->with('error', "Cannot delete category \"{$category->name}\" because it still has {$category->products_count} linked products. Reassign or remove them first.");
        }

        $this->deletePublicFile($category->image);
        $category->delete();
        $this->invalidateResourceCache('categories', 'products', 'dashboard');

        return redirect()->route('admin.categories.index')->with('success', 'Category deleted successfully.');
    }
}
