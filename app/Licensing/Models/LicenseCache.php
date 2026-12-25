<?php

declare(strict_types=1);

namespace App\Licensing\Models;

use App\Licensing\Enums\LicenseState;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

class LicenseCache extends Model
{
    protected $table = 'licenses';

    protected $fillable = [
        'product_slug',
        'license_key',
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
            'license_key' => 'encrypted',
            'update_expires_at' => 'datetime',
            'token_payload' => 'array',
            'verified_at' => 'datetime',
            'grace_until' => 'datetime',
        ];
    }

    /**
     * Monotonic clock-tamper guard: detects if the server clock was rolled back
     * before the last verified timestamp (allowing 5 minutes of NTP drift).
     */
    public function hasClockTampering(?CarbonInterface $now = null): bool
    {
        $clock = $now ?? now();

        return $this->verified_at !== null
            && $clock->lt($this->verified_at->copy()->subMinutes(5));
    }

    public function isWithinGracePeriod(?CarbonInterface $now = null): bool
    {
        $clock = $now ?? now();

        if ($this->hasClockTampering($clock)) {
            return false;
        }

        return $this->grace_until !== null && $clock->lt($this->grace_until);
    }

    public function resolveState(?CarbonInterface $now = null): LicenseState
    {
        $clock = $now ?? now();

        if (in_array($this->ownership_status, ['revoked', 'refunded'], true)) {
            return LicenseState::Revoked;
        }

        if ($this->hasClockTampering($clock)) {
            return LicenseState::Expired;
        }

        if (
            $this->ownership_status === 'owned'
            && $this->activation_status === 'active'
            && ($this->update_expires_at === null || $clock->lt($this->update_expires_at))
        ) {
            return LicenseState::Active;
        }

        if ($this->isWithinGracePeriod($clock)) {
            return LicenseState::Grace;
        }

        return LicenseState::Expired;
    }

    public function isEntitled(?CarbonInterface $now = null): bool
    {
        return in_array($this->resolveState($now), [LicenseState::Active, LicenseState::Grace], true);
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
