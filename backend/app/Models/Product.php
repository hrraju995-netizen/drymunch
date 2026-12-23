<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'slug',
        'title',
        'origin_tag',
        'sub_origin',
        'top_pill',
        'top_badge',
        'location_pill',
        'region_id',
        'category_type',
        'category_id',
        'subcategory_id',
        'brand_id',
        'batch_code',
        'gallery_badge',
        'short_description',
        'full_description',
        'tags',
        'metrics',
        'focus_ids',
        'stock_status',
        'is_sugar_free',
        'is_featured',
        'is_active',
        'popularity_index',
        'rating_avg',
        'review_count',
        'image_url',
        'gallery_items',
        'retention_bars',
        'nutrition_meta',
        'nutrition_rows',
        'guarantees',
        'delivery_info',
        'seo_title',
        'seo_description',
        'meta_keywords',
        'og_image_url',
    ];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'metrics' => 'array',
            'focus_ids' => 'array',
            'is_sugar_free' => 'boolean',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'rating_avg' => 'float',
            'gallery_items' => 'array',
            'retention_bars' => 'array',
            'nutrition_rows' => 'array',
            'guarantees' => 'array',
            'delivery_info' => 'array',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'subcategory_id');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function resolvedImageUrl(): string
    {
        $img = trim((string) ($this->image_url ?: '/images/products/product-1.png'));
        if (str_starts_with($img, 'http://') || str_starts_with($img, 'https://')) {
            return $img;
        }

        return rtrim((string) config('drymunch.frontend_url', 'http://localhost:3000'), '/') . '/' . ltrim($img, '/');
    }

    public static function resolveAdminPreviewUrl(?string $path): string
    {
        $val = trim((string) $path);
        if ($val === '') {
            return '';
        }
        if (
            str_starts_with($val, 'http://') ||
            str_starts_with($val, 'https://') ||
            str_starts_with($val, '/storage/')
        ) {
            return $val;
        }

        return rtrim((string) config('drymunch.frontend_url', 'http://localhost:3000'), '/') . '/' . ltrim($val, '/');
    }

    public function storefrontGalleryItems(): array
    {
        $rawItems = is_array($this->gallery_items) ? $this->gallery_items : [];
        $normalized = [];
        $usedIds = [];
        $mainImage = trim((string) ($this->image_url ?? ''));
        $hasMainImage = false;

        foreach ($rawItems as $item) {
            if (!is_array($item)) {
                continue;
            }
            $image = trim((string) ($item['image'] ?? ''));
            if ($image === '') {
                continue;
            }

            if ($mainImage !== '' && $image === $mainImage) {
                $hasMainImage = true;
            }

            $n = count($normalized) + 1;
            $tabLabel = trim((string) ($item['tabLabel'] ?? ''));
            if ($tabLabel === '') {
                $tabLabel = 'View ' . $n;
            }
            $caption = trim((string) ($item['caption'] ?? ''));

            $baseId = trim((string) ($item['id'] ?? ''));
            $slugId = $baseId !== ''
                ? \Illuminate\Support\Str::slug($baseId)
                : \Illuminate\Support\Str::slug($tabLabel);
            if ($slugId === '') {
                $slugId = 'view-' . $n;
            }

            $uniqueId = $slugId;
            $suffix = 2;
            while (isset($usedIds[$uniqueId])) {
                $uniqueId = $slugId . '-' . $suffix;
                $suffix++;
            }
            $usedIds[$uniqueId] = true;

            $normalized[] = [
                'id' => $uniqueId,
                'tabLabel' => $tabLabel,
                'caption' => $caption,
                'image' => $image,
            ];
        }

        if ($mainImage !== '' && !$hasMainImage) {
            $mainId = 'main';
            $suffix = 2;
            while (isset($usedIds[$mainId])) {
                $mainId = 'main-' . $suffix;
                $suffix++;
            }
            array_unshift($normalized, [
                'id' => $mainId,
                'tabLabel' => 'Main View',
                'caption' => (string) $this->title,
                'image' => $mainImage,
            ]);
        }

        return $normalized;
    }
}
