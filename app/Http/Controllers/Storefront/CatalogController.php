<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->string('q'));
        $categorySlug = trim((string) $request->string('kategori'));
        $onlyFeatured = $request->boolean('unggulan');

        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $productsQuery = Product::query()
            ->with(['category', 'platformPrices'])
            ->where('is_active', true);

        if ($search !== '') {
            $productsQuery->where(function ($query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($categorySlug !== '') {
            $productsQuery->whereHas('category', fn ($q) => $q->where('slug', $categorySlug));
        }

        if ($onlyFeatured) {
            $productsQuery->where('is_featured', true);
        }

        $products = $productsQuery
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('storefront.catalog', [
            'categories' => $categories,
            'products' => $products,
            'search' => $search,
            'activeCategory' => $categorySlug,
            'onlyFeatured' => $onlyFeatured,
        ]);
    }

    public function show(Product $product): View
    {
        if (! $product->is_active) {
            abort(404);
        }

        $product->load(['category', 'platformPrices']);

        $relatedProducts = Product::query()
            ->with(['category', 'platformPrices'])
            ->where('is_active', true)
            ->where('id', '!=', $product->id)
            ->where('category_id', $product->category_id)
            ->orderBy('sort_order')
            ->limit(4)
            ->get();

        return view('storefront.product-detail', [
            'product' => $product,
            'relatedProducts' => $relatedProducts,
        ]);
    }
}
