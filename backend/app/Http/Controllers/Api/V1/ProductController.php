<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductDetailResource;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Product::with([
            'variants' => fn ($q) => $q->where('is_active', true),
            'category:id,name,slug',
            'subcategory:id,name,slug',
            'brand:id,name,slug',
        ])
            ->where('is_active', true);

        if ($request->filled('q')) {
            $q = mb_strtolower(trim((string) $request->input('q')), 'UTF-8');
            $query->where(function ($sub) use ($q) {
                $sub->whereRaw('LOWER(title) LIKE ?', ["%{$q}%"])
                    ->orWhereRaw('LOWER(short_description) LIKE ?', ["%{$q}%"])
                    ->orWhereRaw('LOWER(full_description) LIKE ?', ["%{$q}%"])
                    ->orWhereRaw('LOWER(location_pill) LIKE ?', ["%{$q}%"])
                    ->orWhereRaw('LOWER(origin_tag) LIKE ?', ["%{$q}%"])
                    ->orWhereRaw('LOWER(sub_origin) LIKE ?', ["%{$q}%"]);
            });
        }

        if ($request->filled('category_id')) {
            $catId = (int) $request->input('category_id');
            $query->where(fn ($sub) => $sub->where('category_id', $catId)->orWhere('subcategory_id', $catId));
        }

        if ($request->filled('category_slug')) {
            $catSlug = (string) $request->input('category_slug');
            $query->where(function ($sub) use ($catSlug) {
                $sub->whereHas('category', fn ($c) => $c->where('slug', $catSlug))
                    ->orWhereHas('subcategory', fn ($c) => $c->where('slug', $catSlug));
            });
        }

        if ($request->filled('subcategory_slug')) {
            $subSlug = (string) $request->input('subcategory_slug');
            $query->whereHas('subcategory', fn ($c) => $c->where('slug', $subSlug));
        }

        if ($request->filled('brand_slug')) {
            $brandSlug = (string) $request->input('brand_slug');
            $query->whereHas('brand', fn ($b) => $b->where('slug', $brandSlug));
        }

        if ($request->filled('category') && $request->input('category') !== 'all') {
            $cat = strtolower((string) $request->input('category'));
            if ($cat === 'chips') {
                $query->where(function ($sub) {
                    $sub->where('category_type', 'chips')
                        ->orWhereRaw('LOWER(title) LIKE ?', ['%chip%'])
                        ->orWhereRaw('LOWER(title) LIKE ?', ['%crisp%']);
                });
            } else {
                $query->where(function ($sub) use ($cat) {
                    $sub->where('category_type', $cat)
                        ->orWhereRaw('LOWER(title) LIKE ?', ["%{$cat}%"]);
                });
            }
        }

        if ($request->filled('region')) {
            $regions = array_filter(explode(',', (string) $request->input('region')));
            if ($regions) {
                $query->whereIn('region_id', $regions);
            }
        }

        if ($request->boolean('no_sugar')) {
            $query->where('is_sugar_free', true);
        }

        if ($request->boolean('featured')) {
            $query->where('is_featured', true);
        }

        $products = $query->orderBy('popularity_index')->get();

        // Filter in collection for JSON fields (focus_ids) and weight-specific price/stock
        // so SQLite, MySQL, and PostgreSQL behave identically.
        $weight = $request->input('weight', '250g');
        $focusFilters = $request->filled('focus')
            ? array_filter(explode(',', (string) $request->input('focus')))
            : [];
        $maxPrice = $request->filled('max_price') ? (int) $request->input('max_price') : null;
        $inStockOnly = $request->boolean('in_stock');

        $filtered = $products->filter(function (Product $product) use ($focusFilters, $weight, $maxPrice, $inStockOnly) {
            if ($focusFilters) {
                $productFocus = $product->focus_ids ?? [];
                if (count(array_intersect($focusFilters, $productFocus)) === 0) {
                    return false;
                }
            }

            $activeVariants = $product->variants->where('is_active', true);
            if ($inStockOnly && $activeVariants->sum('stock_qty') <= 0) {
                return false;
            }

            if ($maxPrice !== null) {
                $variant = $activeVariants->firstWhere('weight_label', $weight)
                    ?? $activeVariants->firstWhere('weight_label', '250g')
                    ?? $activeVariants->first();

                if ($variant && (int) $variant->price_bdt > $maxPrice) {
                    return false;
                }
            }

            return true;
        });

        $sort = $request->input('sort', 'most-popular');
        $sorted = match ($sort) {
            'price-low-high' => $filtered->sortBy(fn (Product $p) => $this->variantPrice($p, $weight)),
            'price-high-low' => $filtered->sortByDesc(fn (Product $p) => $this->variantPrice($p, $weight)),
            'name-az' => $filtered->sortBy('title', SORT_NATURAL | SORT_FLAG_CASE),
            default => $filtered->sortBy('popularity_index'),
        };

        $limit = $request->filled('limit') ? max(1, min(100, (int) $request->input('limit'))) : null;
        if ($limit !== null) {
            $sorted = $sorted->take($limit);
        }

        $items = $sorted->values()->map(fn (Product $p) => (new ProductResource($p))->resolve($request));

        return response()->json([
            'products' => $items,
            'total' => $items->count(),
        ]);
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        $product = Product::with([
            'variants' => fn ($q) => $q->where('is_active', true),
            'category:id,name,slug',
            'subcategory:id,name,slug',
            'brand:id,name,slug',
        ])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $reviews = Review::where('product_id', $product->id)
            ->where('status', 'approved')
            ->latest('id')
            ->get();

        $related = Product::with(['variants' => fn ($q) => $q->where('is_active', true)])
            ->where('is_active', true)
            ->where('id', '!=', $product->id)
            ->orderBy('popularity_index')
            ->take(8)
            ->get();

        $resource = (new ProductDetailResource($product))->additional([
            'reviews' => $reviews,
            'related' => $related,
        ]);

        return response()->json([
            'product' => $resource->resolve($request),
        ]);
    }

    private function variantPrice(Product $product, string $weight): int
    {
        $v = $product->variants->firstWhere('weight_label', $weight)
            ?? $product->variants->firstWhere('weight_label', '250g')
            ?? $product->variants->first();

        return $v ? (int) $v->price_bdt : 0;
    }
}
