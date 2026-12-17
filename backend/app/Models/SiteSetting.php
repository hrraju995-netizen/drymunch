<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    protected $fillable = [
        'group',
        'key',
        'value',
        'is_secret',
        'is_public',
    ];

    protected function casts(): array
    {
        return [
            'is_secret' => 'boolean',
            'is_public' => 'boolean',
        ];
    }
}
