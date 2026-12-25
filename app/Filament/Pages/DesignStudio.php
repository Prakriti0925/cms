<?php

namespace App\Filament\Pages;

use App\Content\Models\Page as CmsPage;
use App\Core\Audit\AuditLogger;
use App\Core\Enums\Role;
use App\PageBuilder\PageDraftService;
use App\Preview\PreviewTokenService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class DesignStudio extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEye;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $navigationLabel = 'Design Studio';

    protected string $view = 'filament.pages.design-studio';

    public string $mode = 'demo';

    public string $viewport = 'desktop';

    public string $templateRegion = 'single_page';

    public string $menuVariant = 'inline';

    public string $primaryColor = '#1d4ed8';

    public string $borderRadius = '0.375rem';

    public string $containerWidth = '72rem';

    public ?int $selectedPageId = null;

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $draftBlocks = [];

    public int $selectedBlockIndex = 0;

    public ?string $previewUrl = null;

    public static function canAccess(): bool
    {
        return Auth::user()?->hasRole(Role::Administrator, Role::Editor) ?? false;
    }

    public function mount(): void
    {
        $firstPage = CmsPage::query()->orderBy('id')->first();
        if ($firstPage !== null) {
            $this->selectedPageId = $firstPage->id;
            $this->loadPageBlocks();
        } else {
            $this->draftBlocks = [
                [
                    'type' => 'hero',
                    'schema_version' => 1,
                    'data' => [
                        'eyebrow' => 'Visual Studio',
                        'heading' => 'Edit Live in Real Time',
                        'subheading' => 'Adjust block content, styles, and global tokens in the right inspector.',
                        'cta_label' => 'Get Started',
                        'cta_url' => '#main-content',
                        'motion' => 'none',
                        'style' => ['padding' => '2rem', 'alignment' => 'left'],
                    ],
                ],
            ];
        }

        $this->refreshPreview();
    }

    public function loadPageBlocks(): void
    {
        if ($this->selectedPageId === null) {
            return;
        }

        $page = CmsPage::query()->find($this->selectedPageId);
        $this->draftBlocks = $page?->draftDocument()['blocks'] ?? [];
        $this->selectedBlockIndex = 0;
        $this->refreshPreview();
    }

    public function selectBlock(int $index): void
    {
        if (isset($this->draftBlocks[$index])) {
            $this->selectedBlockIndex = $index;
        }
    }

    public function addBlock(string $type): void
    {
        $defaults = match ($type) {
            'text' => ['heading' => 'New Text Section', 'body' => 'Write your content here.', 'motion' => 'none', 'style' => ['padding' => '1rem', 'alignment' => 'left']],
            'cta' => ['heading' => 'Ready to act?', 'description' => '', 'button_label' => 'Learn More', 'button_url' => '/', 'motion' => 'none', 'style' => ['padding' => '2rem', 'alignment' => 'center']],
            'form' => ['form_key' => 'contact', 'heading' => 'Contact Us', 'submit_label' => 'Send', 'motion' => 'none', 'style' => ['padding' => '2rem', 'alignment' => 'left']],
            default => ['eyebrow' => 'New Section', 'heading' => 'Hero Headline', 'subheading' => '', 'cta_label' => 'Explore', 'cta_url' => '/', 'motion' => 'none', 'style' => ['padding' => '2rem', 'alignment' => 'left']],
        };

        $this->draftBlocks[] = [
            'type' => $type,
            'schema_version' => 1,
            'data' => $defaults,
        ];

        $this->selectedBlockIndex = count($this->draftBlocks) - 1;
        $this->refreshPreview();
    }

    public function saveDraftRevision(): void
    {
        if ($this->selectedPageId === null) {
            return;
        }

        $page = CmsPage::query()->findOrFail($this->selectedPageId);
        $payload = $page->draftPayload();
        $payload['document'] = [
            'schema_version' => $payload['document']['schema_version'] ?? 1,
            'blocks' => $this->draftBlocks,
        ];

        $result = app(PageDraftService::class)->save(
            $page,
            $payload,
            Auth::user(),
            (int) $page->draft_version,
            null,
            true,
            'Saved from Visual Design Studio',
            $page->status,
        );

        if (! $result['ok']) {
            Notification::make()
                ->title('Could not save the Design Studio draft')
                ->body($result['message'])
                ->danger()
                ->send();

            return;
        }

        $revision = $result['revision'];

        app(AuditLogger::class)->record('design_studio.draft_saved', $page, [
            'revision_id' => $revision?->id,
            'version' => $revision?->version,
        ]);

        Notification::make()
            ->title("Draft revision v{$revision?->version} saved (live page unchanged)")
            ->success()
            ->send();
    }

    public function refreshPreview(): void
    {
        $user = Auth::user();
        if ($user === null) {
            return;
        }

        $fixturePayload = $this->draftBlocks !== []
            ? ['title' => 'Visual Studio Preview', 'blocks' => $this->draftBlocks]
            : [];

        $issued = app(PreviewTokenService::class)->issue(
            creator: $user,
            mode: $this->mode,
            viewport: $this->viewport,
            themeTokens: [
                '--cms-color-primary' => $this->primaryColor,
                '--cms-radius' => $this->borderRadius,
                '--cms-container-width' => $this->containerWidth,
            ],
            fixturePayload: $fixturePayload,
            overrides: [
                'primary_menu_variant' => $this->menuVariant,
                'template_region' => $this->templateRegion,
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

    /**
     * @return array<int, string>
     */
    public function getPageOptionsProperty(): array
    {
        return CmsPage::query()->orderBy('title')->pluck('title', 'id')->all();
    }
}
