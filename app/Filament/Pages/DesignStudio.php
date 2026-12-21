<?php

namespace App\Filament\Pages;

use App\Core\Enums\Role;
use App\Preview\PreviewTokenService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class DesignStudio extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEye;

    protected static ?string $navigationLabel = 'Design Studio';

    protected string $view = 'filament.pages.design-studio';

    public string $mode = 'demo';

    public string $viewport = 'desktop';

    public string $primaryColor = '#1d4ed8';

    public ?string $previewUrl = null;

    public static function canAccess(): bool
    {
        return Auth::user()?->hasRole(Role::Administrator, Role::Editor) ?? false;
    }

    public function mount(): void
    {
        $this->refreshPreview();
    }

    public function refreshPreview(): void
    {
        $user = Auth::user();
        if ($user === null) {
            return;
        }

        $issued = app(PreviewTokenService::class)->issue(
            creator: $user,
            mode: $this->mode,
            viewport: $this->viewport,
            themeTokens: [
                '--cms-color-primary' => $this->primaryColor,
            ],
        );

        $configuredOrigin = env('CMS_PREVIEW_ORIGIN');
        $previewOrigin = is_string($configuredOrigin) && $configuredOrigin !== ''
            ? rtrim($configuredOrigin, '/')
            : rtrim(request()->getSchemeAndHttpHost() ?: (string) config('app.url'), '/');
        $this->previewUrl = $previewOrigin.'/preview/render?token='.urlencode($issued['token']);
    }

    public function viewportWidth(): string
    {
        return match ($this->viewport) {
            'mobile' => '390px',
            'tablet' => '768px',
            default => '1440px',
        };
    }
}
