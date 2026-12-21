<?php

namespace App\Filament\Pages;

use App\Core\Audit\AuditLogger;
use App\Extensions\Models\Extension;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class ExtensionsManager extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPuzzlePiece;

    protected static ?string $navigationLabel = 'Extensions';

    protected string $view = 'filament.pages.extensions-manager';

    public static function canAccess(): bool
    {
        return Auth::user()?->isAdministrator() ?? false;
    }

    /**
     * @return Collection<int, Extension>
     */
    public function getExtensionsProperty(): Collection
    {
        return Extension::query()->orderBy('name')->get();
    }

    public function deactivate(int $extensionId): void
    {
        $extension = Extension::query()->findOrFail($extensionId);
        $extension->update(['status' => 'inactive']);

        app(AuditLogger::class)->record('extension.deactivated', $extension, [
            'slug' => $extension->slug,
            'version' => $extension->version,
        ]);

        Notification::make()
            ->title("Deactivated {$extension->name}")
            ->success()
            ->send();
    }
}
