<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVariant extends Model
{
    protected $fillable = [
        'product_id',
        'weight_label',
        'title',
        'subtitle',
        'sku',
        'price_bdt',
        'compare_at_price_bdt',
        'per_gram',
        'stock_qty',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price_bdt' => 'integer',
            'compare_at_price_bdt' => 'integer',
            'per_gram' => 'float',
            'stock_qty' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
