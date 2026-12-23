<?php

declare(strict_types=1);

namespace App\Licensing;

use App\Core\Audit\AuditLogger;
use App\Licensing\Enums\LicenseState;
use App\Licensing\Models\LicenseCache;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class LicenseManager
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly string $marketplaceBaseUrl = '',
    ) {}

    public function baseUrl(): string
    {
        return rtrim($this->marketplaceBaseUrl !== '' ? $this->marketplaceBaseUrl : (string) env('MARKETPLACE_PUBLIC_URL', 'http://127.0.0.1:8001'), '/');
    }

    /**
     * Re-verify a cached license with Marketplace. On 5xx/timeout, keep running within grace_until.
     *
     * @return array{status: string, within_grace: bool, license: LicenseCache}
     */
    public function verify(LicenseCache $license, string $rawLicenseKey, string $domain, string $instanceUuid): array
    {
        try {
            $response = Http::timeout(5)
                ->acceptJson()
                ->post($this->baseUrl().'/api/v1/licenses/verify', [
                    'license_key' => $rawLicenseKey,
                    'domain' => $domain,
                    'instance_uuid' => $instanceUuid,
                ]);
        } catch (ConnectionException) {
            return [
                'status' => 'offline_grace',
                'within_grace' => $license->isWithinGracePeriod(),
                'license' => $license,
            ];
        }

        if ($response->serverError()) {
            return [
                'status' => 'offline_grace',
                'within_grace' => $license->isWithinGracePeriod(),
                'license' => $license,
            ];
        }

        if ($response->successful()) {
            $entitlement = $response->json('entitlement', []);
            $ownership = (string) ($entitlement['ownership_status'] ?? $license->ownership_status);
            $updateStatus = (string) ($entitlement['update_entitlement']['status'] ?? $license->update_entitlement_status);
            $updateExpires = $entitlement['update_entitlement']['expires_at'] ?? null;
            $activationStatus = (string) ($entitlement['activation_status'] ?? $license->activation_status);
            $graceUntil = $response->json('grace_until');

            $license->update([
                'ownership_status' => $ownership,
                'update_entitlement_status' => $updateStatus,
                'update_expires_at' => $updateExpires,
                'activation_status' => $activationStatus,
                'token_payload' => $entitlement,
                'verified_at' => now(),
                'grace_until' => $graceUntil ?? now()->addDays(21),
            ]);

            if (in_array($ownership, ['refunded', 'revoked'], true)) {
                $this->auditLogger->record('license.entitlement_blocked', $license, [
                    'product_slug' => $license->product_slug,
                    'ownership_status' => $ownership,
                ]);
            }

            return [
                'status' => 'verified',
                'within_grace' => true,
                'license' => $license->fresh(),
            ];
        }

        return [
            'status' => 'rejected',
            'within_grace' => false,
            'license' => $license,
        ];
    }

    public function stateForProduct(string $productSlug): LicenseState
    {
        if (! Schema::hasTable('licenses')) {
            return LicenseState::Expired;
        }

        $license = LicenseCache::query()->where('product_slug', $productSlug)->first();
        if ($license === null) {
            return LicenseState::Expired;
        }

        return $license->resolveState();
    }

    public function isProductEntitled(string $productSlug): bool
    {
        return in_array($this->stateForProduct($productSlug), [LicenseState::Active, LicenseState::Grace], true);
    }
}
