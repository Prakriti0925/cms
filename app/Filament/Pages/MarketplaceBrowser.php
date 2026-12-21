<?php

namespace App\Filament\Pages;

use App\Licensing\LicenseManager;
use App\Licensing\Models\LicenseCache;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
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

    public static function canAccess(): bool
    {
        return Auth::user()?->isAdministrator() ?? false;
    }

    public function mount(): void
    {
        $this->syncCatalog();
    }

    public function syncCatalog(): void
    {
        $this->syncError = null;
        $baseUrl = app(LicenseManager::class)->baseUrl();

        try {
            $response = Http::timeout(3)->acceptJson()->get($baseUrl.'/api/v1/catalog');

            if ($response->successful()) {
                $this->catalog = is_array($response->json('data')) ? $response->json('data') : [];
            } else {
                $this->syncError = 'Marketplace catalog temporarily unavailable (HTTP '.$response->status().').';
            }
        } catch (Throwable) {
            $this->syncError = 'Marketplace is unreachable. Installed extensions continue running normally.';
        }
    }

    /**
     * @return array<string, LicenseCache>
     */
    public function getCachedLicensesProperty(): array
    {
        return LicenseCache::query()->get()->keyBy('product_slug')->all();
    }
}
