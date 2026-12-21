<?php

namespace App\Filament\Pages;

use App\Licensing\Models\LicenseCache;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class LicensesManager extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?string $navigationLabel = 'Licenses';

    protected string $view = 'filament.pages.licenses-manager';

    public static function canAccess(): bool
    {
        return Auth::user()?->isAdministrator() ?? false;
    }

    /**
     * @return Collection<int, LicenseCache>
     */
    public function getLicensesProperty(): Collection
    {
        return LicenseCache::query()->orderBy('product_slug')->get();
    }
}
