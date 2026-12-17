<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $packs = [];
        $outOfStock = true;

        foreach ($this->variants->where('is_active', true) as $variant) {
            if ($variant->stock_qty > 0) {
                $outOfStock = false;
            }
            $packs[$variant->weight_label] = [
                'variantId' => $variant->id,
                'label' => $variant->title,
                'subtitle' => $variant->weight_label === '250g' ? 'Individual / Snack Size' : ($variant->subtitle ?: 'Save Value'),
                'price' => (int) $variant->price_bdt,
                'compareAtPrice' => $variant->compare_at_price_bdt ? (int) $variant->compare_at_price_bdt : null,
                'perGram' => number_format((float) $variant->per_gram, 2, '.', ''),
                'stockQty' => (int) $variant->stock_qty,
                'meta' => $variant->weight_label === '250g' ? '✓' : '',
            ];
        }

        $reviews = ($this->additional['reviews'] ?? $this->reviews)
            ->map(function ($rev) {
                $parts = preg_split('/\s+/', trim($rev->author_name));
                $initials = strtoupper(
                    substr($parts[0] ?? 'D', 0, 1) .
                    substr($parts[1] ?? '', 0, 1)
                );

                return [
                    'id' => 'rev-' . $rev->id,
                    'initials' => $initials ?: 'DM',
                    'avatarBg' => $rev->avatar_bg ?: '#1E3A23',
                    'author' => $rev->author_name,
                    'location' => $rev->location,
                    'verified' => (bool) $rev->is_verified_buyer,
                    'rating' => (int) $rev->rating,
                    'timeAgo' => $rev->created_at?->diffForHumans() ?? 'Recently',
                    'headline' => $rev->headline,
                    'body' => $rev->body,
                ];
            })
            ->values();

        $related = collect($this->additional['related'] ?? [])
            ->map(fn ($item) => (new ProductResource($item))->resolve($request))
            ->values();

        return [
            'id' => $this->slug,
            'dbId' => $this->id,
            'slug' => $this->slug,
            'batchCode' => $this->batch_code,
            'originPill' => strtoupper($this->location_pill ?: 'SINGLE-ORIGIN'),
            'galleryBadge' => $this->gallery_badge ?: 'Vacuum Microwave Crisp Tech',
            'title' => $this->title,
            'shortSubtitle' => $this->full_description,
            'rating' => number_format((float) $this->rating_avg, 1, '.', ''),
            'reviewCountText' => "{$this->review_count} Verified Bangladeshi Reviews",
            'stockText' => $outOfStock ? 'Out of Stock' : $this->stock_status,
            'vatNote' => 'VAT & Taxes Included',
            'packNote' => 'Air-tight Nitrogen Flushed',
            'packs' => $packs,
            'galleryItems' => $this->gallery_items ?? [],
            'guarantees' => $this->guarantees ?? [],
            'delivery' => $this->delivery_info ?? [],
            'nutritionEyebrow' => 'LABORATORY NUTRITIONAL PROFILE',
            'nutritionHeading' => 'Pure Orchard Bioactive Retention',
            'nutritionLead' => 'Unlike industrial sun drying which oxidizes nutrients or commercial heat dehydrators that scorch enzymes, Vacuum Microwave Drying (VMD) boils water out at human body temperatures inside a negative atmosphere chamber.',
            'retentionTitle' => 'Bioactive Vitamin & Enzyme Retention',
            'retentionSub' => "Independent laboratory chromatography test measuring preservation of heat-sensitive bio-nutrients in {$this->title} after drying.",
            'retentionBars' => $this->retention_bars ?? [],
            'retentionLabNote' => 'Tested in compliance with BSTI ISO-17025 Certified Agricultural Bio-assay, Dhaka.',
            'nutritionTitle' => 'Nutrition Facts',
            'nutritionMeta' => $this->nutrition_meta ?: 'Serving Size: 100g Pure Dried Fruit',
            'nutritionBadge' => '100% Pure Fruit',
            'nutritionRows' => $this->nutrition_rows ?? [],
            'relatedEyebrow' => 'HERITAGE HARVEST OF BANGLADESH',
            'relatedHeading' => 'Explore ' . $related->count() . ' Other Pure Dried Fruits',
            'relatedSub' => 'Every pack dried using identical low-temperature Vacuum Microwave technology without sugar or chemical glazes.',
            'relatedProducts' => $related,
            'reviewsEyebrow' => 'REAL BANGLADESHI HOUSEHOLDS',
            'reviewsHeading' => 'Customer Experiences & Taste Tests',
            'initialReviews' => $reviews,
            'category' => $this->category ? ['id' => $this->category->id, 'name' => $this->category->name, 'slug' => $this->category->slug] : null,
            'subcategory' => $this->subcategory ? ['id' => $this->subcategory->id, 'name' => $this->subcategory->name, 'slug' => $this->subcategory->slug] : null,
            'brand' => $this->brand ? ['id' => $this->brand->id, 'name' => $this->brand->name, 'slug' => $this->brand->slug] : null,
            'seo' => [
                'title' => $this->seo_title ?: "{$this->title} | Dry Munch Bangladesh",
                'description' => $this->seo_description ?: ($this->short_description ?: $this->full_description),
                'keywords' => $this->meta_keywords ?: '',
                'ogImage' => $this->og_image_url ?: $this->image_url,
            ],
        ];
    }
}
