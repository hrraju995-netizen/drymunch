<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'order_ref',
        'user_id',
        'customer_first_name',
        'customer_last_name',
        'customer_phone',
        'customer_email',
        'phone_verified_at',
        'shipping_street',
        'shipping_district',
        'shipping_thana',
        'shipping_post_office',
        'shipping_post_code',
        'delivery_zone',
        'subtotal_bdt',
        'discount_bdt',
        'voucher_code',
        'shipping_fee_bdt',
        'tax_bdt',
        'vat_percent',
        'total_payable_bdt',
        'payment_method',
        'payment_status',
        'order_status',
        'courier_provider',
        'tracking_code',
        'rider_note',
        'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'phone_verified_at' => 'datetime',
            'subtotal_bdt' => 'integer',
            'discount_bdt' => 'integer',
            'shipping_fee_bdt' => 'integer',
            'tax_bdt' => 'integer',
            'vat_percent' => 'float',
            'total_payable_bdt' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function restoreStock(): void
    {
        $this->loadMissing('items');
        foreach ($this->items as $item) {
            if (!$item->product_variant_id || $item->quantity <= 0) {
                continue;
            }
            $variant = ProductVariant::with('product')->lockForUpdate()->find($item->product_variant_id);
            if (!$variant) {
                continue;
            }
            $variant->increment('stock_qty', (int) $item->quantity);
            if ($variant->product) {
                $total = $variant->product->variants()->where('is_active', true)->sum('stock_qty');
                $variant->product->update([
                    'stock_status' => $total > 25 ? 'In Stock' : ($total > 0 ? 'Limited Harvest' : 'Out of Stock'),
                ]);
            }
        }
    }
}
