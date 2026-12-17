<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'order_id',
        'gateway',
        'gateway_payment_id',
        'trx_id',
        'amount_bdt',
        'status',
        'raw_payload',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_bdt' => 'integer',
            'raw_payload' => 'array',
            'verified_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
