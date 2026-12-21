<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class License extends Model
{
    public const OWNERSHIP_OWNED = 'owned';

    public const OWNERSHIP_REFUNDED = 'refunded';

    public const OWNERSHIP_REVOKED = 'revoked';

    protected $fillable = [
        'license_id',
        'license_key',
        'order_id',
        'product_id',
        'ownership_status',
        'update_entitlement_status',
        'update_expires_at',
        'seat_limit',
        'grace_days',
    ];

    protected function casts(): array
    {
        return [
            'update_expires_at' => 'datetime',
            'seat_limit' => 'integer',
            'grace_days' => 'integer',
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

    public function activations(): HasMany
    {
        return $this->hasMany(LicenseActivation::class);
    }

    public function hasActiveUpdateEntitlement(): bool
    {
        if ($this->ownership_status !== self::OWNERSHIP_OWNED) {
            return false;
        }

        if ($this->update_entitlement_status !== 'active') {
            return false;
        }

        return $this->update_expires_at === null || $this->update_expires_at->isFuture();
    }
}
