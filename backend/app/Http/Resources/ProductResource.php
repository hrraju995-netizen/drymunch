<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $variantsMap = [];
        $outOfStock = true;

        foreach ($this->variants->where('is_active', true) as $variant) {
            if ($variant->stock_qty > 0) {
                $outOfStock = false;
            }
            $variantsMap[$variant->weight_label] = [
                'variantId' => $variant->id,
                'sku' => $variant->sku,
                'title' => $variant->title,
                'subtitle' => $variant->subtitle,
                'price' => (int) $variant->price_bdt,
                'compareAtPrice' => $variant->compare_at_price_bdt ? (int) $variant->compare_at_price_bdt : null,
                'perGram' => number_format((float) $variant->per_gram, 2, '.', ''),
                'stockQty' => (int) $variant->stock_qty,
            ];
        }

        return [
            'id' => $this->slug,
            'dbId' => $this->id,
            'slug' => $this->slug,
            'title' => $this->title,
            'originTag' => $this->origin_tag,
            'subOrigin' => $this->sub_origin,
            'topPill' => $this->top_pill,
            'topBadge' => $this->top_badge ?? '',
            'locationPill' => $this->location_pill,
            'regionId' => $this->region_id,
            'categoryType' => $this->category_type,
            'category' => $this->whenLoaded('category', fn () => $this->category ? [
                'id' => $this->category->id,
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ] : null),
            'subcategory' => $this->whenLoaded('subcategory', fn () => $this->subcategory ? [
                'id' => $this->subcategory->id,
                'name' => $this->subcategory->name,
                'slug' => $this->subcategory->slug,
            ] : null),
            'brand' => $this->whenLoaded('brand', fn () => $this->brand ? [
                'id' => $this->brand->id,
                'name' => $this->brand->name,
                'slug' => $this->brand->slug,
            ] : null),
            'seo' => [
                'title' => $this->seo_title ?: $this->title,
                'description' => $this->seo_description ?: $this->short_description,
                'keywords' => $this->meta_keywords ?: '',
                'ogImage' => $this->og_image_url ?: $this->image_url,
            ],
            'focusIds' => $this->focus_ids ?? [],
            'description' => $this->short_description,
            'fullDescription' => $this->full_description,
            'tags' => $this->tags ?? [],
            'metrics' => $this->metrics ?? [],
            'image' => $this->image_url,
            'galleryItems' => $this->storefrontGalleryItems(),
            'stockStatus' => $outOfStock ? 'Out of Stock' : $this->stock_status,
            'outOfStock' => $outOfStock,
            'hasAddedSugar' => !$this->is_sugar_free,
            'isFeatured' => (bool) $this->is_featured,
            'popularityIndex' => (int) $this->popularity_index,
            'rating' => number_format((float) $this->rating_avg, 1, '.', ''),
            'reviewCount' => (int) $this->review_count,
            'variants' => $variantsMap,
        ];
    }
}
