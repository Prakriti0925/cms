<?php

namespace App\Filament\Pages;

use App\Licensing\LicenseManager;
use App\Licensing\Models\LicenseCache;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class LicensesManager extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?string $navigationLabel = 'Licenses';

    protected string $view = 'filament.pages.licenses-manager';

    public string $licenseKey = '';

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

    public function activateLicense(): void
    {
        $this->validate([
            'licenseKey' => ['required', 'string', 'max:255'],
        ], [
            'licenseKey.required' => 'Enter the license key supplied by the Marketplace.',
        ]);

        $manager = app(LicenseManager::class);
        $result = $manager->activate(
            $this->licenseKey,
            request()->getHost(),
            $manager->instanceUuid(),
        );

        if ($result['status'] === 'activated') {
            $this->licenseKey = '';

            Notification::make()
                ->title('License activated')
                ->body('Pro features for '.$result['license']->product_slug.' are now available.')
                ->success()
                ->send();

            return;
        }

        Notification::make()
            ->title($result['status'] === 'unavailable' ? 'Marketplace unavailable' : 'License not activated')
            ->body($result['message'] ?? 'The license could not be activated.')
            ->danger()
            ->send();
    }

    public function verifyLicense(int $licenseId): void
    {
        $license = LicenseCache::query()->findOrFail($licenseId);
        $manager = app(LicenseManager::class);

        if (! is_string($license->license_key) || $license->license_key === '') {
            Notification::make()
                ->title('License key unavailable')
                ->body('Re-activate this license so the CMS can store an encrypted key for verification.')
                ->warning()
                ->send();

            return;
        }

        $result = $manager->verify(
            $license,
            $license->license_key,
            $manager->domain(),
            $manager->instanceUuid(),
        );

        $titles = [
            'verified' => 'License verified',
            'offline_grace' => 'Using offline grace period',
            'rejected' => 'License verification failed',
        ];

        $bodies = [
            'verified' => 'The cached entitlement has been refreshed.',
            'offline_grace' => 'The Marketplace is unavailable. The cached entitlement remains usable during its grace period.',
            'rejected' => 'The Marketplace rejected this license. Check the license status and try again.',
        ];

        $notification = Notification::make()
            ->title($titles[$result['status']] ?? 'License verification complete')
            ->body($bodies[$result['status']] ?? 'License verification completed.')
            ->{$result['status'] === 'verified' ? 'success' : ($result['status'] === 'offline_grace' ? 'warning' : 'danger')}();

        $notification->send();
    }
}
