<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\HtmlSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $products = Product::with('variants')->orderBy('popularity_index')->get();

        return response()->json([
            'products' => $products->map(fn (Product $p) => (new ProductResource($p))->resolve($request)),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:120', 'unique:products,slug'],
            'origin_tag' => ['required', 'string', 'max:100'],
            'sub_origin' => ['nullable', 'string', 'max:100'],
            'location_pill' => ['nullable', 'string', 'max:140'],
            'region_id' => ['required', 'string', 'max:60'],
            'category_type' => ['nullable', 'string', 'max:60'],
            'short_description' => ['required', 'string'],
            'full_description' => ['required', 'string'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'gallery_items' => ['nullable', 'array', 'max:20'],
            'gallery_items.*.id' => ['nullable', 'string', 'max:60'],
            'gallery_items.*.tabLabel' => ['nullable', 'string', 'max:60'],
            'gallery_items.*.caption' => ['nullable', 'string', 'max:180'],
            'gallery_items.*.image' => ['required_with:gallery_items', 'string', 'max:500'],
            'is_sugar_free' => ['sometimes', 'boolean'],
            'variants' => ['required', 'array', 'min:1'],
            'variants.*.weight_label' => ['required', 'string', 'max:30'],
            'variants.*.price_bdt' => ['required', 'integer', 'min:1'],
            'variants.*.stock_qty' => ['required', 'integer', 'min:0'],
        ]);

        $baseSlug = ($validated['slug'] ?? '') ?: Str::slug($validated['title']) ?: 'product';
        $slug = $baseSlug;
        $counter = 2;
        while (Product::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        $seenWeights = [];
        foreach ($validated['variants'] as $v) {
            $wk = strtolower(trim($v['weight_label']));
            if (isset($seenWeights[$wk])) {
                return response()->json(['message' => "Duplicate variant weight: {$v['weight_label']}."], 422);
            }
            $seenWeights[$wk] = true;
        }

        $product = DB::transaction(function () use ($validated, $slug) {
            $p = Product::create([
                'slug' => $slug,
                'title' => $validated['title'],
                'origin_tag' => $validated['origin_tag'],
                'sub_origin' => $validated['sub_origin'] ?? null,
                'top_pill' => strtoupper($validated['origin_tag']),
                'location_pill' => $validated['location_pill'] ?? $validated['origin_tag'],
                'region_id' => $validated['region_id'],
                'category_type' => $validated['category_type'] ?? 'fruit',
                'short_description' => $validated['short_description'],
                'full_description' => HtmlSanitizer::sanitize($validated['full_description']),
                'image_url' => HtmlSanitizer::sanitizeImageSrc($validated['image_url'] ?? '') ?: '/images/products/product-1.png',
                'gallery_items' => $this->sanitizeGalleryItems($validated['gallery_items'] ?? []),
                'is_sugar_free' => $validated['is_sugar_free'] ?? true,
                'stock_status' => 'In Stock',
                'is_active' => true,
            ]);

            foreach ($validated['variants'] as $v) {
                $grams = max(1, (int) preg_replace('/\D+/', '', $v['weight_label']) ?: 250);
                if (str_contains(strtolower($v['weight_label']), 'kg') && $grams <= 10) {
                    $grams *= 1000;
                }
                $p->variants()->create([
                    'weight_label' => $v['weight_label'],
                    'title' => "{$v['weight_label']} Pouch",
                    'subtitle' => $v['weight_label'] === '250g' ? 'Personal Snacking' : 'Family Pantry',
                    'sku' => strtoupper(Str::random(6)) . '-' . strtoupper($v['weight_label']),
                    'price_bdt' => $v['price_bdt'],
                    'per_gram' => round($v['price_bdt'] / $grams, 2),
                    'stock_qty' => $v['stock_qty'],
                    'is_active' => true,
                ]);
            }

            return $p->load('variants');
        });

        return response()->json([
            'message' => 'Product created.',
            'product' => (new ProductResource($product))->resolve($request),
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:160'],
            'stock_status' => ['sometimes', 'string', 'max:40'],
            'is_active' => ['sometimes', 'boolean'],
            'is_featured' => ['sometimes', 'boolean'],
            'batch_code' => ['sometimes', 'string', 'max:100'],
            'gallery_items' => ['sometimes', 'nullable', 'array', 'max:20'],
            'gallery_items.*.id' => ['nullable', 'string', 'max:60'],
            'gallery_items.*.tabLabel' => ['nullable', 'string', 'max:60'],
            'gallery_items.*.caption' => ['nullable', 'string', 'max:180'],
            'gallery_items.*.image' => ['required_with:gallery_items', 'string', 'max:500'],
        ]);

        if (array_key_exists('gallery_items', $validated)) {
            $validated['gallery_items'] = $this->sanitizeGalleryItems($validated['gallery_items'] ?? []);
        }

        $product->update($validated);

        return response()->json([
            'message' => 'Product updated.',
            'product' => (new ProductResource($product->fresh('variants')))->resolve($request),
        ]);
    }

    public function updateVariantStock(Request $request, int $variantId): JsonResponse
    {
        $variant = ProductVariant::with('product')->findOrFail($variantId);

        $validated = $request->validate([
            'stock_qty' => ['required', 'integer', 'min:0'],
            'price_bdt' => ['sometimes', 'integer', 'min:1'],
        ]);

        $updatePayload = $validated;
        if (array_key_exists('price_bdt', $validated)) {
            $grams = max(1, (int) preg_replace('/\D+/', '', $variant->weight_label) ?: 250);
            if (str_contains(strtolower($variant->weight_label), 'kg') && $grams <= 10) {
                $grams *= 1000;
            }
            $updatePayload['per_gram'] = round(((int) $validated['price_bdt']) / $grams, 2);
        }

        $variant->update($updatePayload);

        $totalStock = $variant->product->variants()->where('is_active', true)->sum('stock_qty');
        $variant->product->update([
            'stock_status' => $totalStock <= 0 ? 'Out of Stock' : ($totalStock <= 25 ? 'Limited Harvest' : 'In Stock'),
        ]);

        return response()->json([
            'message' => 'Variant stock updated.',
            'variant' => $variant->fresh(),
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $product = Product::findOrFail($id);
        $product->update(['is_active' => false]);

        return response()->json(['message' => 'Product deactivated.']);
    }

    private function sanitizeGalleryItems(array $items): array
    {
        $out = [];
        $usedIds = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $image = HtmlSanitizer::sanitizeImageSrc(trim((string) ($item['image'] ?? '')));
            if ($image === '') {
                continue;
            }
            $n = count($out) + 1;
            $label = trim((string) ($item['tabLabel'] ?? '')) ?: 'View ' . $n;
            $baseId = trim((string) ($item['id'] ?? '')) !== '' ? Str::slug((string) $item['id']) : Str::slug($label);
            if ($baseId === '') {
                $baseId = 'view-' . $n;
            }
            $id = $baseId;
            $suffix = 2;
            while (isset($usedIds[$id])) {
                $id = "{$baseId}-{$suffix}";
                $suffix++;
            }
            $usedIds[$id] = true;
            $out[] = [
                'id' => $id,
                'tabLabel' => $label,
                'caption' => trim((string) ($item['caption'] ?? '')),
                'image' => $image,
            ];
            if (count($out) >= 20) {
                break;
            }
        }
        return $out;
    }
}
