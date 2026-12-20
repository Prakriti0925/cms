<?php

namespace App\Filament\Pages;

use App\Content\Models\Category;
use App\Content\Models\Media;
use App\Content\Models\Menu;
use App\Content\Models\Page as CmsPage;
use App\Content\Models\Post;
use App\Content\Models\Tag;
use App\Core\Audit\AuditLogger;
use App\Core\Models\SiteSetting;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ExportBackup extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowDownTray;

    protected static ?string $navigationLabel = 'Export & Backup';

    protected string $view = 'filament.pages.export-backup';

    public ?string $lastExportPath = null;

    public static function canAccess(): bool
    {
        return Auth::user()?->isAdministrator() ?? false;
    }

    public function exportJson(): string
    {
        $filename = 'cms-export-'.now()->format('Ymd-His').'.json';

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'pages' => CmsPage::withTrashed()->with('revisions')->get()->toArray(),
            'posts' => Post::withTrashed()->with(['category', 'tags'])->get()->toArray(),
            'categories' => Category::query()->get()->toArray(),
            'tags' => Tag::query()->get()->toArray(),
            'menus' => Menu::query()->get()->toArray(),
            'media' => Media::withTrashed()->get()->toArray(),
            'site_settings' => SiteSetting::query()->get()->toArray(),
        ];

        Storage::disk('exports')->put($filename, json_encode($payload, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

        $this->lastExportPath = $filename;

        app(AuditLogger::class)->record('backup.exported', null, [
            'disk' => 'exports',
            'filename' => $filename,
        ]);

        Notification::make()
            ->title("Export saved to private exports disk: {$filename}")
            ->success()
            ->send();

        return $filename;
    }
}
