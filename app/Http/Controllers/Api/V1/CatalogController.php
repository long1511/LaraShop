<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Cache;

class CatalogController extends Controller
{
    public function categories(): AnonymousResourceCollection
    {
        $categories = Cache::remember(Category::CACHE_KEY, now()->addHour(), fn () => Category::query()
            ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('name')
            ->get());

        return CategoryResource::collection($categories);
    }

    /**
     * GET /api/v1/products?q=&category=&min_price=&max_price=&in_stock=1&sort=price_asc&per_page=12
     */
    public function products(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:120'],
            'min_price' => ['nullable', 'integer', 'min:0'],
            'max_price' => ['nullable', 'integer', 'min:0'],
            'in_stock' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'in:newest,price_asc,price_desc,best_selling,name'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $products = Product::query()
            ->active()
            ->with('category')
            ->filter($validated)
            ->paginate($validated['per_page'] ?? 12)
            ->withQueryString();

        return ProductResource::collection($products);
    }

    public function product(string $slug): ProductResource
    {
        $product = Product::query()->active()->with('category')->where('slug', $slug)->firstOrFail();

        return ProductResource::make($product);
    }
}
