<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $query = Product::with(['category:id,name', 'primaryImage:id,product_id,image_path,is_primary']);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if ($request->filled('best_seller')) {
            $query->orderByDesc('sales_count');
        }

        $products = $query->latest()->paginate(15)->withQueryString();

        return view('admin.products.index', compact('products'));
    }

    public function create(): View
    {
        $categories = Category::orderBy('name')->get();

        return view('admin.products.create', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->normalizeColorsInput($request);

        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'sku' => ['required', 'string', 'max:64', 'unique:products,sku'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:products,slug'],
            'brand' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'discount_percentage' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'stock_quantity' => ['sometimes', 'integer', 'min:0'],
            'stock_status' => ['sometimes', Rule::in(['available', 'sold_out'])],
            'colors' => ['nullable', 'array'],
            'colors.*' => ['string', 'max:20'],
            'is_visible' => ['sometimes', 'boolean'],
            'is_best_seller' => ['sometimes', 'boolean'],
            'is_draft' => ['sometimes', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'mimetypes:image/jpeg,image/png,image/gif,image/webp', 'max:2048'],
        ]);

        $validated['slug'] = $this->resolveUniqueSlug(Product::class, $validated['name'], $validated['slug'] ?? null);
        $validated['brand'] = $validated['brand'] ?? 'DALILA';
        $validated['is_visible'] = $request->boolean('is_visible');
        $validated['is_best_seller'] = $request->boolean('is_best_seller');
        $validated['is_draft'] = $request->boolean('is_draft');

        DB::transaction(function () use ($request, $validated) {
            unset($validated['image']);
            $product = Product::create($validated);

            if ($request->hasFile('image')) {
                ProductImage::create([
                    'product_id' => $product->id,
                    'image_path' => $this->saveUploadedImage($request->file('image'), 'products'),
                    'is_primary' => true,
                    'sort_order' => 0,
                ]);
            }
        });

        $this->invalidateResourceCache('products', 'categories', 'cart_items', 'wishlists', 'dashboard');

        return redirect()->route('admin.products.index')->with('success', 'Product created successfully.');
    }

    public function show(int|string $id): View
    {
        $product = Product::with(['category', 'images'])->findOrFail($id);

        return view('admin.products.show', compact('product'));
    }

    public function edit(int|string $id): View
    {
        $product = Product::with('images')->findOrFail($id);
        $categories = Category::orderBy('name')->get();

        return view('admin.products.edit', compact('product', 'categories'));
    }

    public function update(Request $request, int|string $id): RedirectResponse
    {
        $product = Product::with('images')->findOrFail($id);
        $this->normalizeColorsInput($request);

        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'sku' => ['required', 'string', 'max:64', Rule::unique('products', 'sku')->ignore($product->id)],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('products', 'slug')->ignore($product->id)],
            'brand' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'discount_percentage' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'stock_quantity' => ['sometimes', 'integer', 'min:0'],
            'stock_status' => ['sometimes', Rule::in(['available', 'sold_out'])],
            'colors' => ['nullable', 'array'],
            'colors.*' => ['string', 'max:20'],
            'is_visible' => ['sometimes', 'boolean'],
            'is_best_seller' => ['sometimes', 'boolean'],
            'is_draft' => ['sometimes', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'mimetypes:image/jpeg,image/png,image/gif,image/webp', 'max:2048'],
        ]);

        $validated['slug'] = $this->resolveUniqueSlug(Product::class, $validated['name'], $validated['slug'] ?? $product->slug, $product->id);
        $validated['is_visible'] = $request->boolean('is_visible');
        $validated['is_best_seller'] = $request->boolean('is_best_seller');
        $validated['is_draft'] = $request->boolean('is_draft');

        DB::transaction(function () use ($request, $product, $validated) {
            unset($validated['image']);
            $product->update($validated);

            if ($request->hasFile('image')) {
                foreach ($product->images()->where('is_primary', true)->get() as $oldImg) {
                    $this->deletePublicFile($oldImg->image_path);
                    $oldImg->delete();
                }

                ProductImage::create([
                    'product_id' => $product->id,
                    'image_path' => $this->saveUploadedImage($request->file('image'), 'products'),
                    'is_primary' => true,
                    'sort_order' => 0,
                ]);
            }
        });

        $this->invalidateResourceCache('products', 'categories', 'cart_items', 'wishlists', 'dashboard');

        return redirect()->route('admin.products.index')->with('success', 'Product updated successfully.');
    }

    public function destroy(int|string $id): RedirectResponse
    {
        $product = Product::with('images')->findOrFail($id);

        foreach ($product->images as $image) {
            $this->deletePublicFile($image->image_path);
        }

        $product->delete();
        $this->invalidateResourceCache('products', 'categories', 'cart_items', 'wishlists', 'dashboard');

        return redirect()->route('admin.products.index')->with('success', 'Product deleted successfully.');
    }

    private function normalizeColorsInput(Request $request): void
    {
        if (is_string($request->input('colors'))) {
            $decoded = json_decode($request->input('colors'), true);
            if (is_array($decoded)) {
                $request->merge(['colors' => $decoded]);
            }
        }
    }
}
