<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Extensions\Exceptions\ExtensionInstallException;
use App\Extensions\Models\Extension;
use App\Extensions\RemotePackageInstaller;
use App\Licensing\Enums\LicenseState;
use App\Licensing\LicenseManager;
use App\Licensing\Models\LicenseCache;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Throwable;

class MarketplaceBrowser extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static ?string $navigationLabel = 'Marketplace';

    protected string $view = 'filament.pages.marketplace-browser';

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $catalog = [];

    public ?string $syncError = null;

    public ?string $purchasedSlug = null;

    public ?string $productSlug = null;

    public ?string $installStatus = null;

    public ?string $installError = null;

    public ?string $installingSlug = null;

    public static function canAccess(): bool
    {
        return Auth::user()?->isAdministrator() ?? false;
    }

    public function mount(): void
    {
        $purchased = request()->query('purchased');
        $this->purchasedSlug = is_string($purchased) && trim($purchased) !== ''
            ? trim($purchased)
            : null;

        $product = request()->query('product');
        $this->productSlug = is_string($product) && trim($product) !== ''
            ? trim($product)
            : null;

        $this->syncCatalog();

        if ($this->purchasedSlug !== null) {
            Notification::make()
                ->title('Welcome back')
                ->body("Checking your license for {$this->purchasedSlug}...")
                ->success()
                ->send();
        }
    }

    public function syncCatalog(): void
    {
        $this->syncError = null;
        $baseUrl = app(LicenseManager::class)->baseUrl();
        $target = $this->formatTarget($baseUrl);

        try {
            $response = Http::timeout(3)->acceptJson()->get($baseUrl.'/api/v1/catalog');

            if ($response->successful()) {
                $this->catalog = is_array($response->json('data')) ? $response->json('data') : [];
            } else {
                $this->syncError = "Marketplace catalog unavailable (HTTP {$response->status()} from {$target}). Installed extensions continue running normally.";
            }
        } catch (ConnectionException $exception) {
            $reason = str_contains(strtolower($exception->getMessage()), 'timed out')
                ? 'request timed out'
                : 'connection refused or host unreachable';
            $this->syncError = "Marketplace is unreachable ({$reason} at {$target}). Installed extensions continue running normally.";
        } catch (Throwable) {
            $this->syncError = "Marketplace is unreachable (unexpected client error at {$target}). Installed extensions continue running normally.";
        }
    }

    public function installProduct(string $slug): void
    {
        $license = LicenseCache::query()
            ->where('product_slug', $slug)
            ->first();

        if (
            $license === null
            || $license->ownership_status !== 'owned'
            || $license->resolveState() !== LicenseState::Active
            || ! $license->canDownloadUpdates()
        ) {
            Notification::make()
                ->title('License required')
                ->body('An active license with update entitlement is required before installing or updating this product.')
                ->warning()
                ->send();

            return;
        }

        $actor = Auth::user();
        if ($actor === null || $actor->isAdministrator() !== true) {
            $this->installError = 'Only Administrators may install extensions.';
            $this->installStatus = null;

            Notification::make()
                ->title('Installation blocked')
                ->body($this->installError)
                ->danger()
                ->send();

            return;
        }

        $this->installError = null;
        $this->installingSlug = $slug;
        $this->installStatus = "Downloading, verifying, and installing {$slug}...";

        try {
            $extension = app(RemotePackageInstaller::class)->install(
                $slug,
                $actor,
                (string) $license->license_key,
                (string) config('cms.marketplace_token', ''),
            );

            $this->installStatus = "Installed {$extension->name} v{$extension->version}.";
            $this->syncCatalog();

            Notification::make()
                ->title('Extension installed')
                ->body("{$extension->name} v{$extension->version} is active.")
                ->success()
                ->send();
        } catch (ExtensionInstallException $exception) {
            $this->installStatus = null;
            $this->installError = 'Install failed: '.$exception->getMessage();

            Notification::make()
                ->title('Installation failed')
                ->body($exception->getMessage())
                ->danger()
                ->send();
        } catch (Throwable $exception) {
            $this->installStatus = null;
            $this->installError = 'Install failed: '.$exception->getMessage();

            Notification::make()
                ->title('Installation failed')
                ->body($exception->getMessage())
                ->danger()
                ->send();
        } finally {
            $this->installingSlug = null;
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getFocusedProductProperty(): ?array
    {
        if ($this->productSlug === null) {
            return null;
        }

        foreach ($this->catalog as $item) {
            if ((string) ($item['slug'] ?? '') === $this->productSlug) {
                return $item;
            }
        }

        return null;
    }

    /**
     * @return array<string, LicenseCache>
     */
    public function getCachedLicensesProperty(): array
    {
        return LicenseCache::query()->get()->keyBy('product_slug')->all();
    }

    /**
     * @return array<string, Extension>
     */
    public function getInstalledExtensionsProperty(): array
    {
        return Extension::query()->where('status', 'active')->get()->keyBy('slug')->all();
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array{state: string, label: string, action: string, action_label: string, can_install: bool, installed_version: ?string, latest_version: ?string}
     */
    public function productState(array $item): array
    {
        $slug = trim((string) ($item['slug'] ?? ''));
        $license = $slug !== '' ? ($this->cachedLicenses[$slug] ?? null) : null;
        $extension = $slug !== '' ? ($this->installedExtensions[$slug] ?? null) : null;
        $installedVersion = $extension?->version;
        $latestVersion = is_string($item['latest_version'] ?? null) ? $item['latest_version'] : null;

        $state = [
            'state' => 'purchase',
            'label' => 'Purchase',
            'action' => 'purchase',
            'action_label' => 'Purchase',
            'can_install' => false,
            'installed_version' => $installedVersion,
            'latest_version' => $latestVersion,
        ];

        if ($license === null) {
            if ($slug !== '' && $this->purchasedSlug === $slug) {
                return [
                    ...$state,
                    'state' => 'confirming',
                    'label' => 'Confirming Payment (Refresh)',
                    'action' => 'refresh',
                    'action_label' => 'Confirming Payment (Refresh)',
                ];
            }

            return $state;
        }

        $resolved = $license->resolveState();

        if ($resolved === LicenseState::Revoked) {
            return [
                ...$state,
                'state' => 'revoked',
                'label' => 'Revoked',
                'action_label' => 'Repurchase',
            ];
        }

        if ($resolved === LicenseState::Grace) {
            return [
                ...$state,
                'state' => 'grace',
                'label' => 'Grace / Renewal Needed',
                'action_label' => 'Renew License',
            ];
        }

        if ($resolved === LicenseState::Expired || ! $license->canDownloadUpdates()) {
            $isGrace = $license->isWithinGracePeriod();

            return [
                ...$state,
                'state' => $isGrace ? 'grace' : 'expired',
                'label' => $isGrace ? 'Grace / Renewal Needed' : 'Expired',
                'action_label' => 'Renew License',
            ];
        }

        if ($installedVersion === null) {
            return [
                ...$state,
                'state' => 'install',
                'label' => 'Install',
                'action' => 'install',
                'action_label' => 'Install',
                'can_install' => true,
            ];
        }

        if ($latestVersion !== null && $latestVersion !== '' && version_compare($latestVersion, $installedVersion, '>')) {
            return [
                ...$state,
                'state' => 'update_available',
                'label' => 'Update Available',
                'action' => 'install',
                'action_label' => "Update to v{$latestVersion}",
                'can_install' => true,
            ];
        }

        return [
            ...$state,
            'state' => 'installed',
            'label' => 'Installed',
            'action' => 'none',
            'action_label' => 'Installed',
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     */
    public function purchaseUrl(array $item): ?string
    {
        $checkoutUrl = $item['checkout_url'] ?? $item['product_url'] ?? null;
        if (! is_string($checkoutUrl) || trim($checkoutUrl) === '') {
            return null;
        }

        $slug = (string) ($item['slug'] ?? '');
        $returnUrl = static::getUrl($slug !== '' ? ['purchased' => $slug, 'product' => $slug] : []);
        $separator = str_contains($checkoutUrl, '?') ? '&' : '?';

        return $checkoutUrl.$separator.'return_url='.urlencode($returnUrl);
    }

    private function formatTarget(string $baseUrl): string
    {
        $parts = parse_url($baseUrl);
        $host = is_array($parts) && isset($parts['host']) ? (string) $parts['host'] : 'marketplace';
        $port = is_array($parts) && isset($parts['port']) ? ':'.(string) $parts['port'] : '';

        return $host.$port;
    }
}
