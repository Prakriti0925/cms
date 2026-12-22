<?php

namespace App\Filament\Pages;

use App\Core\Audit\AuditLogger;
use App\Core\Models\SiteSetting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class SiteSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Site & SEO Settings';

    protected string $view = 'filament.pages.site-settings';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return Auth::user()?->isAdministrator() ?? false;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('openDesignStudio')
                ->label('Open Design Studio Preview')
                ->url(url('/admin/design-studio'))
                ->color('gray'),
        ];
    }

    public function mount(): void
    {
        $tokens = SiteSetting::getValue('theme.tokens', []);

        $this->form->fill([
            'site_name' => SiteSetting::getValue('site.name', config('app.name')),
            'seo_default_title' => SiteSetting::getValue('seo.default_title', config('app.name')),
            'seo_default_description' => SiteSetting::getValue('seo.default_description', ''),
            'primary_color' => is_array($tokens) ? ($tokens['--cms-color-primary'] ?? '#1d4ed8') : '#1d4ed8',
            'font_sans' => is_array($tokens) ? ($tokens['--cms-font-sans'] ?? 'system-ui, -apple-system, sans-serif') : 'system-ui, -apple-system, sans-serif',
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('General & SEO')
                    ->columns(2)
                    ->schema([
                        TextInput::make('site_name')->required()->maxLength(120),
                        TextInput::make('seo_default_title')->maxLength(255),
                        Textarea::make('seo_default_description')->rows(3)->columnSpanFull(),
                    ]),
                Section::make('Theme Tokens')
                    ->columns(2)
                    ->schema([
                        ColorPicker::make('primary_color')->label('Primary Color (--cms-color-primary)'),
                        TextInput::make('font_sans')->label('Sans Font Stack (--cms-font-sans)'),
                    ]),
            ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();

        SiteSetting::setValue('site.name', $state['site_name'] ?? config('app.name'));
        SiteSetting::setValue('seo.default_title', $state['seo_default_title'] ?? '');
        SiteSetting::setValue('seo.default_description', $state['seo_default_description'] ?? '');
        SiteSetting::setValue('theme.tokens', array_filter([
            '--cms-color-primary' => $state['primary_color'] ?? null,
            '--cms-font-sans' => $state['font_sans'] ?? null,
        ]));

        app(AuditLogger::class)->record('settings.updated', null, [
            'keys' => ['site.name', 'seo.default_title', 'seo.default_description', 'theme.tokens'],
        ]);

        Notification::make()
            ->title('Settings saved')
            ->success()
            ->send();
    }
}
