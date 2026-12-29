<?php

declare(strict_types=1);

namespace App\Licensing;

use App\Core\Audit\AuditLogger;
use App\Core\Models\SiteSetting;
use App\Licensing\Enums\LicenseState;
use App\Licensing\Models\LicenseCache;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class LicenseManager
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly string $marketplaceBaseUrl = '',
    ) {}

    public function baseUrl(): string
    {
        $raw = rtrim($this->marketplaceBaseUrl !== '' ? $this->marketplaceBaseUrl : (string) config('cms.marketplace_url', 'http://127.0.0.1:8001'), '/');

        return self::validateMarketplaceUrl($raw, app()->environment('production'));
    }

    public static function validateMarketplaceUrl(string $url, bool $requireHttps = false): string
    {
        $trimmed = rtrim(trim($url), '/');
        $parts = parse_url($trimmed);

        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            throw new \InvalidArgumentException('Invalid Marketplace URL configured.');
        }

        $scheme = strtolower($parts['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new \InvalidArgumentException("Unsupported Marketplace URL scheme \"{$scheme}\".");
        }

        if ($requireHttps && $scheme !== 'https') {
            throw new \InvalidArgumentException('Marketplace URL must use HTTPS in production.');
        }

        return $trimmed;
    }

    /**
     * A stable identifier for this installation, used when activating and verifying licenses.
     */
    public function instanceUuid(): string
    {
        $uuid = SiteSetting::getValue('license.instance_uuid');

        if (is_string($uuid) && $uuid !== '') {
            return $uuid;
        }

        $uuid = (string) Str::uuid();
        SiteSetting::setValue('license.instance_uuid', $uuid);

        return $uuid;
    }

    /**
     * The domain stored with the license. Console commands fall back to the configured app host.
     */
    public function domain(): string
    {
        $domain = SiteSetting::getValue('license.domain');

        if (is_string($domain) && $domain !== '') {
            return $domain;
        }

        $host = parse_url((string) config('app.url', ''), PHP_URL_HOST);

        return is_string($host) && $host !== '' ? $host : 'localhost';
    }

    /**
     * Activate a license key with the Marketplace and cache the resulting entitlement.
     *
     * @return array{status: string, message?: string, license?: LicenseCache}
     */
    public function activate(string $rawLicenseKey, string $domain, string $instanceUuid): array
    {
        try {
            $response = Http::timeout(5)
                ->acceptJson()
                ->post($this->baseUrl().'/api/v1/licenses/activate', [
                    'license_key' => $rawLicenseKey,
                    'domain' => $domain,
                    'instance_uuid' => $instanceUuid,
                ]);
        } catch (ConnectionException) {
            return [
                'status' => 'unavailable',
                'message' => 'The Marketplace could not be reached. Try again shortly.',
            ];
        }

        if ($response->serverError()) {
            return [
                'status' => 'unavailable',
                'message' => 'The Marketplace is temporarily unavailable. Try again shortly.',
            ];
        }

        if (! $response->successful()) {
            $error = $response->json('error');

            return [
                'status' => 'rejected',
                'message' => is_string($error) && $error !== ''
                    ? $error
                    : 'The license could not be activated. Confirm that the key is correct.',
            ];
        }

        $entitlement = $response->json('entitlement');

        if (! is_array($entitlement) || ! is_string($entitlement['product_slug'] ?? null) || $entitlement['product_slug'] === '') {
            return [
                'status' => 'rejected',
                'message' => 'The Marketplace response did not include a product entitlement.',
            ];
        }

        $license = $this->cacheEntitlement(
            entitlement: $entitlement,
            rawLicenseKey: $rawLicenseKey,
            productSlug: $entitlement['product_slug'],
            graceUntil: $response->json('grace_until'),
        );

        SiteSetting::setValue('license.domain', $domain);
        $this->auditLogger->record('license.activated', $license, [
            'product_slug' => $license->product_slug,
            'domain' => $domain,
        ]);

        return [
            'status' => 'activated',
            'license' => $license,
        ];
    }

    /**
     * Product slugs currently usable on this installation.
     *
     * @return array<int, string>
     */
    public function entitledProductSlugs(): array
    {
        if (! Schema::hasTable('licenses')) {
            return [];
        }

        return LicenseCache::query()
            ->get()
            ->filter(fn (LicenseCache $license): bool => in_array($license->resolveState(), [LicenseState::Active, LicenseState::Grace], true))
            ->pluck('product_slug')
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $entitlement
     */
    private function cacheEntitlement(
        array $entitlement,
        string $rawLicenseKey,
        string $productSlug,
        mixed $graceUntil,
    ): LicenseCache {
        $update = is_array($entitlement['update_entitlement'] ?? null) ? $entitlement['update_entitlement'] : [];
        $existing = LicenseCache::query()->where('product_slug', $productSlug)->first();

        return LicenseCache::query()->updateOrCreate(
            ['product_slug' => $productSlug],
            [
                'license_key' => $rawLicenseKey,
                'license_key_fingerprint' => hash('sha256', $rawLicenseKey),
                'ownership_status' => (string) ($entitlement['ownership_status'] ?? $existing?->ownership_status ?? 'owned'),
                'update_entitlement_status' => (string) ($update['status'] ?? $existing?->update_entitlement_status ?? 'active'),
                'update_expires_at' => isset($update['expires_at']) && is_string($update['expires_at'])
                    ? Carbon::parse($update['expires_at'])
                    : $existing?->update_expires_at,
                'activation_status' => (string) ($entitlement['activation_status'] ?? $existing?->activation_status ?? 'active'),
                'token_payload' => $entitlement,
                'verified_at' => now(),
                'grace_until' => is_string($graceUntil) && $graceUntil !== ''
                    ? Carbon::parse($graceUntil)
                    : ($existing?->grace_until ?? now()->addDays(21)),
            ],
        );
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
            $entitlement = is_array($response->json('entitlement')) ? $response->json('entitlement') : [];
            $ownership = (string) ($entitlement['ownership_status'] ?? $license->ownership_status);

            $license = $this->cacheEntitlement(
                entitlement: $entitlement,
                rawLicenseKey: $rawLicenseKey,
                productSlug: (string) ($entitlement['product_slug'] ?? $license->product_slug),
                graceUntil: $response->json('grace_until'),
            );

            if (in_array($ownership, ['refunded', 'revoked'], true)) {
                $this->auditLogger->record('license.entitlement_blocked', $license, [
                    'product_slug' => $license->product_slug,
                    'ownership_status' => $ownership,
                ]);
            }

            return [
                'status' => 'verified',
                'within_grace' => true,
                'license' => $license,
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
