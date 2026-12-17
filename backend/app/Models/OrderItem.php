<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'product_id',
        'product_variant_id',
        'product_slug',
        'title_snapshot',
        'weight_snapshot',
        'image_snapshot',
        'unit_price_bdt',
        'quantity',
        'line_total_bdt',
    ];

    protected function casts(): array
    {
        return [
            'unit_price_bdt' => 'integer',
            'quantity' => 'integer',
            'line_total_bdt' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function resolvedImageUrl(): string
    {
        $raw = trim((string) ($this->image_snapshot
            ?: ($this->relationLoaded('product') ? $this->product?->image_url : $this->product()->value('image_url'))
            ?: '/images/products/product-1.png'));

        if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://')) {
            return $raw;
        }

        return rtrim((string) config('drymunch.frontend_url', 'http://localhost:3000'), '/') . '/' . ltrim($raw, '/');
    }
}
