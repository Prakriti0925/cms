<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductVersion extends Model
{
    protected $fillable = [
        'product_id',
        'version',
        'changelog',
        'compatibility',
        'is_active',
        'released_at',
    ];

    protected function casts(): array
    {
        return [
            'compatibility' => 'array',
            'is_active' => 'boolean',
            'released_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function assets(): HasMany
    {
        return $this->hasMany(ProductAsset::class);
    }
}
