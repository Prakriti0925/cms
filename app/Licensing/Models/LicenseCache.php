<?php

namespace App\Licensing\Models;

use Illuminate\Database\Eloquent\Model;

class LicenseCache extends Model
{
    protected $table = 'licenses';

    protected $fillable = [
        'product_slug',
        'license_key_fingerprint',
        'ownership_status',
        'update_entitlement_status',
        'update_expires_at',
        'activation_status',
        'token_payload',
        'verified_at',
        'grace_until',
    ];

    protected function casts(): array
    {
        return [
            'update_expires_at' => 'datetime',
            'token_payload' => 'array',
            'verified_at' => 'datetime',
            'grace_until' => 'datetime',
        ];
    }

    public function isWithinGracePeriod(): bool
    {
        return $this->grace_until !== null && $this->grace_until->isFuture();
    }

    public function canDownloadUpdates(): bool
    {
        if ($this->ownership_status !== 'owned') {
            return false;
        }

        if ($this->activation_status !== 'active') {
            return false;
        }

        if ($this->update_entitlement_status !== 'active') {
            return false;
        }

        return $this->update_expires_at === null || $this->update_expires_at->isFuture();
    }
}
