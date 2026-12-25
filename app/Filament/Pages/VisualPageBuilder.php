<?php

namespace App\Filament\Pages;

use App\Content\Models\Media;
use App\Content\Models\Page as CmsPage;
use App\Core\Audit\AuditLogger;
use App\Licensing\LicenseManager;
use App\PageBuilder\BlockActionRegistry;
use App\PageBuilder\BlockRegistry;
use App\PageBuilder\BrandKit;
use App\PageBuilder\BuilderPortabilityService;
use App\PageBuilder\DocumentSchema;
use App\PageBuilder\Exceptions\InvalidDocumentSchemaException;
use App\PageBuilder\HtmlSanitizer;
use App\PageBuilder\Models\BlockPreset;
use App\PageBuilder\Models\GlobalClass;
use App\PageBuilder\Models\PageTemplate;
use App\PageBuilder\PageAssetCollector;
use App\PageBuilder\PageDraftService;
use App\PageBuilder\PageEditLockService;
use App\PageBuilder\PageHealthChecker;
use App\PageBuilder\PageRenderer;
use App\PageBuilder\PatternRegistry;
use App\PageBuilder\ProTemplateLibrary;
use App\PageBuilder\PresetSnapshotter;
use App\PageBuilder\RevisionDiff;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\WithFileUploads;

class VisualPageBuilder extends Page
{
    use WithFileUploads;
    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'pages/{record}/builder';

    protected string $view = 'filament.pages.visual-page-builder';

    protected Width|string|null $maxContentWidth = Width::Full;

    public ?CmsPage $record = null;

    #[Locked]
    public bool $embedded = false;

    public string $viewport = 'desktop';

    public string $mode = 'edit';

    public string $sidebarTab = 'block';

    public string $sidebarMode = 'elements';

    public string $elementsTab = 'widgets';

    public string $leftTab = 'widgets';

    public string $inspectorTab = 'general';

    public string $activeStyleState = 'normal';

    public string $newClassName = '';

    public string $widgetSearch = '';

    public string $templateName = '';

    public string $templateDescription = '';

    public string $templateCategory = PageTemplate::CATEGORY_SECTION;

    public string $templateImportJson = '';

    public string $templateStatus = '';

    public mixed $templateUpload = null;

    public string $pageTitle = '';

    public string $pageSlug = '';

    public string $pageStatus = CmsPage::STATUS_DRAFT;

    public ?string $pagePublishedAt = null;

    public string $metaTitle = '';

    public string $metaDescription = '';

    public bool $hideHeader = false;

    public bool $hideFooter = false;

    public bool $hideAnnouncementBar = false;

    public bool $mediaModalOpen = false;

    public string $mediaSearch = '';

    public string $mediaTargetField = 'media_url';

    public int $activeColumnIndex = 0;

    public string $autosaveStatus = '';

    public mixed $inlineUpload = null;

    public bool $healthDrawerOpen = false;

    /**
     * @var array<int, array{severity: string, rule: string, message: string, block_index: int|null}>
     */
    public array $healthIssues = [];

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $blocks = [];

    #[Locked]
    public int $schemaVersion = DocumentSchema::CURRENT_VERSION;

    public int $selectedIndex = 0;

    /**
     * Undo history is persisted in the Laravel session by the hydrate/dehydrate
     * hooks below. Keeping these properties protected ensures the snapshots are
     * never shipped inside the Livewire payload or exposed to the client.
     *
     * @var array<int, array<int, array<string, mixed>>>
     */
    protected array $history = [];

    protected int $historyIndex = -1;

    /**
     * Hashes of the top-level blocks last sent to the canvas iframe, used to
     * send only the blocks that changed on each edit.
     *
     * @var array<string, string>
     */
    #[Locked]
    public array $renderedBlockHashes = [];

    public bool $isSavedPage = false;

    /**
     * Optimistic concurrency token for the persisted working draft.
     */
    #[Locked]
    public int $draftVersion = 0;

    #[Locked]
    public bool $hasDraft = false;

    /**
     * Edit lease. Only the Livewire component may write these values, and the
     * server still verifies the token against the database before every save.
     */
    #[Locked]
    public string $editLockToken = '';

    #[Locked]
    public bool $readOnly = false;

    #[Locked]
    public string $lockOwnerName = '';

    #[Locked]
    public bool $saveConflict = false;

    #[Locked]
    public ?int $compareRevisionId = null;

    #[Locked]
    public ?int $compareRevisionVersion = null;

    /**
     * @var array<string, mixed>
     */
    #[Locked]
    public array $revisionDiff = [];

    /**
     * @param  array<int, array<string, mixed>>|null  $blocks
     */
    public function mount(?CmsPage $record = null, ?array $blocks = null, ?int $schemaVersion = null, bool $embedded = false): void
    {
        $this->embedded = $embedded;

        if ($record !== null && $record->exists) {
            Gate::authorize('update', $record);
            $this->record = $record;
            $this->draftVersion = (int) $record->draft_version;
            $this->hasDraft = $record->hasDraft();

            $metadata = $embedded ? $record->liveMetadata() : $record->draftMetadata();
            $this->pageTitle = $embedded ? (string) $record->title : $record->draftTitle();
            $this->pageSlug = (string) ($metadata['slug'] ?? $record->slug);
            $this->pageStatus = (string) ($record->status ?? CmsPage::STATUS_DRAFT);
            $this->pagePublishedAt = $this->formatPublishedAt($metadata['published_at'] ?? $record->published_at?->toIso8601String());
            $this->metaTitle = (string) ($metadata['meta_title'] ?? '');
            $this->metaDescription = (string) ($metadata['meta_description'] ?? '');
            $this->hideHeader = (bool) ($metadata['hide_header'] ?? false);
            $this->hideFooter = (bool) ($metadata['hide_footer'] ?? false);
            $this->hideAnnouncementBar = (bool) ($metadata['hide_announcement_bar'] ?? false);

            $document = $embedded ? $record->liveDocument() : $record->draftDocument();
            $this->schemaVersion = $schemaVersion
                ?? (isset($document['schema_version']) && is_int($document['schema_version'])
                    ? $document['schema_version']
                    : ($record->schema_version ?? DocumentSchema::CURRENT_VERSION));
            $this->blocks = $this->normalizeBlocks($blocks ?? (is_array($document['blocks'] ?? null) ? $document['blocks'] : []));

            if (! $embedded) {
                $this->acquireEditLock();
            }
        } else {
            $this->record = new CmsPage(['title' => 'Untitled Page', 'status' => CmsPage::STATUS_DRAFT]);
            $this->pageTitle = 'Untitled Page';
            $this->pageSlug = '';
            $this->pageStatus = CmsPage::STATUS_DRAFT;
            $this->schemaVersion = $schemaVersion ?? DocumentSchema::CURRENT_VERSION;
            $this->blocks = $this->normalizeBlocks($blocks ?? []);
        }

        $this->clampSelection();
        $this->pushHistory(dispatch: false);
        $this->isSavedPage = $record !== null && $record->exists;
    }

    private function acquireEditLock(): void
    {
        if ($this->record === null || ! $this->record->exists) {
            return;
        }

        $result = app(PageEditLockService::class)->acquire($this->record, Auth::user());

        if ($result['acquired'] && $result['lock'] !== null) {
            $this->editLockToken = $result['lock']->token;
            $this->readOnly = false;
            $this->lockOwnerName = '';

            return;
        }

        $this->editLockToken = '';
        $this->readOnly = true;
        $this->lockOwnerName = $result['lock']?->user?->name ?? 'another editor';
    }

    private function formatPublishedAt(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Carbon::parse((string) $value)->format('Y-m-d\TH:i');
        } catch (\Throwable) {
            return null;
        }
    }

    public function hydrate(): void
    {
        $state = session($this->historySessionKey());

        if (is_array($state) && is_array($state['history'] ?? null)) {
            $this->history = $state['history'];
            $this->historyIndex = (int) ($state['index'] ?? (count($this->history) - 1));
        }
    }

    public function dehydrate(): void
    {
        session([$this->historySessionKey() => [
            'history' => $this->history,
            'index' => $this->historyIndex,
        ]]);
    }

    protected function historySessionKey(): string
    {
        return 'visual-builder.history.'.$this->getId();
    }

    public function canUndo(): bool
    {
        return $this->historyIndex > 0;
    }

    public function canRedo(): bool
    {
        return $this->historyIndex < count($this->history) - 1;
    }

    public function getTitle(): string
    {
        return 'Visual Builder — '.($this->record?->title ?? 'Untitled');
    }

    public function render(): View
    {
        if ($this->embedded) {
            return view($this->view);
        }

        return parent::render();
    }

    /**
     * @param  array<int, mixed>  $blocks
     * @return array<int, array<string, mixed>>
     */
    public function normalizeBlocks(array $blocks): array
    {
        $normalized = [];

        foreach ($blocks as $block) {
            if (! is_array($block) || empty($block['type']) || ! is_string($block['type'])) {
                continue;
            }

            $normalized[] = [
                'id' => is_string($block['id'] ?? null) && $block['id'] !== '' ? $block['id'] : Str::uuid()->toString(),
                'type' => $block['type'],
                'schema_version' => isset($block['schema_version']) && is_int($block['schema_version']) ? $block['schema_version'] : 1,
                'data' => is_array($block['data'] ?? null) ? $block['data'] : [],
                ...isset($block['preset_id']) ? ['preset_id' => $block['preset_id']] : [],
                ...isset($block['sync_mode']) ? ['sync_mode' => $block['sync_mode']] : [],
                ...isset($block['locks']) && is_array($block['locks']) ? ['locks' => $block['locks']] : [],
                ...isset($block['anchor']) && is_string($block['anchor']) ? ['anchor' => $block['anchor']] : [],
            ];
        }

        return array_values($normalized);
    }

    public function clampSelection(): void
    {
        $count = count($this->blocks);
        if ($count === 0) {
            $this->selectedIndex = 0;

            return;
        }

        $this->selectedIndex = max(0, min($this->selectedIndex, $count - 1));
    }

    public function pushHistory(bool $dispatch = true): void
    {
        if (
            $this->history !== []
            && $this->historyIndex >= 0
            && ($this->history[$this->historyIndex] ?? null) === $this->blocks
        ) {
            if ($dispatch) {
                $this->dispatchBlocksUpdated();
            }

            return;
        }

        $this->history = array_slice($this->history, 0, max(0, $this->historyIndex + 1));
        $this->history[] = $this->blocks;

        if (count($this->history) > 30) {
            array_shift($this->history);
        }

        $this->historyIndex = count($this->history) - 1;

        if ($dispatch) {
            $this->dispatchBlocksUpdated();
        }
    }

    public function commitInspectorChange(): void
    {
        $this->pushHistory(dispatch: true);
    }

    public function dispatchBlocksUpdated(): void
    {
        $this->dispatch(
            'builder-blocks-updated',
            blocks: $this->blocks,
            schemaVersion: $this->schemaVersion,
        );

        $this->dispatchCanvasSync();
    }

    public function dispatchCanvasSync(bool $force = false): void
    {
        $collector = app(PageAssetCollector::class);
        $collector->reset();

        $rendered = app(PageRenderer::class)->renderBlockHtml($this->sanitizedDocument(), [
            'page' => $this->record,
            'editor_mode' => true,
        ]);

        $order = [];
        $hashes = [];
        $changedBlocks = [];

        foreach ($rendered as $index => $html) {
            $blockId = $this->blocks[$index]['id'] ?? ('block-'.$index);

            if (! is_string($blockId) || $blockId === '') {
                $blockId = 'block-'.$index;
            }

            $hash = md5($html);
            $order[] = $blockId;
            $hashes[$blockId] = $hash;

            if ($force || ($this->renderedBlockHashes[$blockId] ?? null) !== $hash) {
                $changedBlocks[$blockId] = $html;
            }
        }

        $this->renderedBlockHashes = $hashes;

        $this->dispatch(
            'builder-canvas-sync',
            blocks: $changedBlocks,
            order: $order,
            full: $force,
            html: $force ? implode("\n", $rendered) : '',
            css: $collector->compiledCss(),
            selectedBlockId: $this->blocks[$this->selectedIndex]['id'] ?? null,
            mode: $this->mode,
        );
    }

    public function canManageCustomCode(): bool
    {
        return Auth::check() && Gate::allows('manageCustomCode', CmsPage::class);
    }

    public function saveCustomCss(int $blockIndex, string $css): void
    {
        Gate::authorize('manageCustomCode', CmsPage::class);

        if (! isset($this->blocks[$blockIndex])) {
            return;
        }

        $this->blocks[$blockIndex]['data']['custom_css'] = $css;
        $this->pushHistory();
    }

    public function attachGlobalClass(int $blockIndex, string $slug): void
    {
        if (! isset($this->blocks[$blockIndex]) || ! preg_match('/^[a-z][a-z0-9-]*$/i', $slug)) {
            return;
        }

        $current = is_array($this->blocks[$blockIndex]['global_classes'] ?? null)
            ? $this->blocks[$blockIndex]['global_classes']
            : [];

        if (! in_array($slug, $current, true)) {
            $current[] = $slug;
            $this->blocks[$blockIndex]['global_classes'] = array_values($current);
            $this->pushHistory();
        }
    }

    public function detachGlobalClass(int $blockIndex, string $slug): void
    {
        if (! isset($this->blocks[$blockIndex])) {
            return;
        }

        $current = is_array($this->blocks[$blockIndex]['global_classes'] ?? null)
            ? $this->blocks[$blockIndex]['global_classes']
            : [];

        $this->blocks[$blockIndex]['global_classes'] = array_values(array_filter(
            $current,
            static fn (string $s): bool => $s !== $slug
        ));
        $this->pushHistory();
    }

    public function createAndAttachGlobalClass(int $blockIndex): void
    {
        $slug = Str::slug(trim($this->newClassName));
        if ($slug === '' || ! isset($this->blocks[$blockIndex])) {
            return;
        }

        GlobalClass::query()->firstOrCreate(
            ['slug' => $slug],
            ['name' => trim($this->newClassName), 'styles' => [], 'created_by' => Auth::id()]
        );

        $this->newClassName = '';
        $this->attachGlobalClass($blockIndex, $slug);
    }

    /**
     * @return array<int, array{id: int, name: string, slug: string}>
     */
    public function getGlobalClassesProperty(): array
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('global_classes')) {
            return [];
        }

        return GlobalClass::query()
            ->orderBy('name')
            ->limit(50)
            ->get()
            ->map(fn (GlobalClass $gc): array => [
                'id' => $gc->id,
                'name' => $gc->name,
                'slug' => $gc->slug,
            ])
            ->all();
    }

    public function renderEditorCanvasHtml(): string
    {
        return app(PageRenderer::class)->render($this->sanitizedDocument(), [
            'page' => $this->record,
            'editor_mode' => true,
        ]);
    }

    public function setMode(string $mode): void
    {
        $this->mode = $mode === 'preview' ? 'preview' : 'edit';
        $this->dispatchCanvasSync();
    }

    public function getCanvasUrlProperty(): string
    {
        if ($this->record !== null && $this->record->exists) {
            return route('builder.canvas', ['page' => $this->record->getKey()]);
        }

        return route('builder.canvas.blank');
    }

    public function selectBlockById(string $blockId): void
    {
        foreach ($this->blocks as $idx => $block) {
            if (($block['id'] ?? null) === $blockId) {
                $this->selectedIndex = $idx;
                $this->sidebarTab = 'block';
                $this->dispatchCanvasSync();

                return;
            }
        }
    }

    public function deleteBlockById(string $blockId): void
    {
        foreach ($this->blocks as $idx => $block) {
            if (($block['id'] ?? null) === $blockId) {
                $this->deleteBlockInTree($idx);

                return;
            }
        }
    }

    public function duplicateBlockById(string $blockId): void
    {
        foreach ($this->blocks as $idx => $block) {
            if (($block['id'] ?? null) === $blockId) {
                $this->duplicateBlockInTree($idx);

                return;
            }
        }
    }

    public function moveBlockById(string $blockId, int $delta): void
    {
        foreach ($this->blocks as $idx => $block) {
            if (($block['id'] ?? null) === $blockId) {
                $this->moveBlockInTree($idx, $idx + $delta);

                return;
            }
        }
    }

    public function updateBlockFieldById(string $blockId, string $field, string $value): void
    {
        foreach ($this->blocks as $idx => $block) {
            if (($block['id'] ?? null) === $blockId) {
                if (! empty($block['preset_id']) && ($block['sync_mode'] ?? null) === BlockPreset::SYNC_LINKED) {
                    return;
                }

                $this->updateBlockField($idx, $field, $value);

                return;
            }
        }
    }

    public function undo(): void
    {
        if ($this->history === [] || $this->historyIndex <= 0) {
            $this->historyIndex = max(0, min($this->historyIndex, count($this->history) - 1));

            return;
        }

        $this->historyIndex--;
        $this->blocks = $this->history[$this->historyIndex] ?? [];
        $this->clampSelection();
        $this->dispatchBlocksUpdated();
    }

    public function redo(): void
    {
        $maxIndex = count($this->history) - 1;
        if ($maxIndex < 0 || $this->historyIndex >= $maxIndex) {
            $this->historyIndex = max(0, $maxIndex);

            return;
        }

        $this->historyIndex++;
        $this->blocks = $this->history[$this->historyIndex] ?? [];
        $this->clampSelection();
        $this->dispatchBlocksUpdated();
    }

    public function addBlock(string $type): void
    {
        $this->insertBlockAt($type, count($this->blocks));
    }

    public function insertBlockAt(string $type, int $position): void
    {
        $definition = app(BlockRegistry::class)->get($type);
        $requiredProduct = $definition?->requiresProduct();

        if ($requiredProduct !== null && ! app(LicenseManager::class)->isProductEntitled($requiredProduct)) {
            Notification::make()
                ->title('Pro license required')
                ->body('Activate the '.$requiredProduct.' license from Licenses before adding this block.')
                ->warning()
                ->send();

            return;
        }

        $defaults = $definition?->defaultData() ?? [];
        $data = array_merge([
            'motion' => 'none',
            'style' => ['padding' => '1rem', 'alignment' => 'left'],
        ], $defaults);

        $newBlock = [
            'id' => Str::uuid()->toString(),
            'type' => $type,
            'schema_version' => $definition?->schemaVersion() ?? 1,
            'data' => $data,
        ];

        $clamped = max(0, min($position, count($this->blocks)));
        array_splice($this->blocks, $clamped, 0, [$newBlock]);

        $this->selectedIndex = $clamped;
        $this->sidebarTab = 'block';
        $this->clampSelection();
        $this->pushHistory();
    }

    public function selectBlock(int $index): void
    {
        if (isset($this->blocks[$index])) {
            $this->selectedIndex = $index;
            $this->sidebarTab = 'block';
        }
    }

    public function duplicateBlockInTree(int $index): void
    {
        if ($index < 0 || ! isset($this->blocks[$index])) {
            return;
        }

        $copy = $this->blocks[$index];
        $copy['id'] = Str::uuid()->toString();

        array_splice($this->blocks, $index + 1, 0, [$copy]);
        $this->selectedIndex = $index + 1;
        $this->clampSelection();
        $this->pushHistory();
    }

    public function duplicateBlock(int $index): void
    {
        $this->duplicateBlockInTree($index);
    }

    public function moveBlockInTree(int $from, int $to): void
    {
        $count = count($this->blocks);
        if ($from < 0 || $from >= $count || $to < 0 || $to >= $count || $from === $to) {
            return;
        }

        if ($this->isBlockLocked($this->blocks[$from], 'move')) {
            Notification::make()->title('This block is locked against moving.')->warning()->send();

            return;
        }

        $item = $this->blocks[$from];
        array_splice($this->blocks, $from, 1);
        array_splice($this->blocks, $to, 0, [$item]);
        $this->selectedIndex = $to;
        $this->clampSelection();
        $this->pushHistory();
    }

    public function moveBlock(int $from, int $to): void
    {
        $this->moveBlockInTree($from, $to);
    }

    public function sortBlock(mixed $item, int $position): void
    {
        $from = -1;

        if (is_string($item) && $item !== '') {
            foreach ($this->blocks as $idx => $block) {
                if (($block['id'] ?? null) === $item) {
                    $from = $idx;
                    break;
                }
            }
        }

        if ($from === -1 && is_numeric($item)) {
            $from = (int) $item;
        }

        $to = max(0, min($position, count($this->blocks) - 1));

        $this->moveBlockInTree($from, $to);
    }

    /**
     * @param  array<int, int>  $orderedIndices
     */
    public function reorderBlocks(array $orderedIndices): void
    {
        $reordered = [];
        $validIndices = [];
        $seen = [];
        foreach ($orderedIndices as $idx) {
            if (is_int($idx) && ! isset($seen[$idx]) && isset($this->blocks[$idx])) {
                $seen[$idx] = true;
                $validIndices[] = $idx;
                $reordered[] = $this->blocks[$idx];
            }
        }

        if (count($reordered) === count($this->blocks) && $reordered !== []) {
            $newSelected = array_search($this->selectedIndex, $validIndices, true);
            $this->blocks = $reordered;
            $this->selectedIndex = is_int($newSelected) ? $newSelected : 0;
            $this->clampSelection();
            $this->pushHistory();
        }
    }

    public function selectMedia(string $field, int $mediaId): void
    {
        if (! isset($this->blocks[$this->selectedIndex])) {
            return;
        }

        $media = Media::query()->find($mediaId);
        if ($media === null) {
            return;
        }

        $this->blocks[$this->selectedIndex]['data'][$field] = '/storage/'.ltrim($media->path, '/');
        $this->pushHistory();
    }

    public function deleteBlockInTree(int $index): void
    {
        if ($index < 0 || ! isset($this->blocks[$index])) {
            return;
        }

        if ($this->isBlockLocked($this->blocks[$index], 'delete')) {
            Notification::make()->title('This block is locked against deletion.')->warning()->send();

            return;
        }

        array_splice($this->blocks, $index, 1);
        $this->clampSelection();
        $this->pushHistory();
    }

    public function canBypassLocks(): bool
    {
        return Auth::check() && Gate::allows('lockBlocks', CmsPage::class);
    }

    /**
     * @param  array<string, mixed>  $block
     */
    public function isBlockLocked(array $block, string $lockKey): bool
    {
        if ($this->canBypassLocks()) {
            return false;
        }

        return (bool) ($block['locks'][$lockKey] ?? false);
    }

    public function toggleBlockLock(int $index, string $lockKey): void
    {
        Gate::authorize('lockBlocks', CmsPage::class);

        if (! isset($this->blocks[$index]) || ! in_array($lockKey, ['move', 'delete', 'content_only'], true)) {
            return;
        }

        $current = (bool) ($this->blocks[$index]['locks'][$lockKey] ?? false);
        $this->blocks[$index]['locks'][$lockKey] = ! $current;
        $this->pushHistory();
    }

    public function moveBlockToContainer(
        string $blockId,
        ?string $targetColumnBlockId,
        ?int $targetColIndex,
        int $position = 0,
    ): void {
        if ($blockId === '') {
            return;
        }

        $found = $this->extractBlockById($this->blocks, $blockId);
        if ($found === null) {
            return;
        }

        if ($this->isBlockLocked($found, 'move')) {
            Notification::make()->title('This block is locked against moving.')->warning()->send();

            return;
        }

        // Prevent moving a columns block into itself or any of its descendants
        if ($targetColumnBlockId !== null) {
            if ($targetColumnBlockId === $blockId || $this->blockContainsId($found, $targetColumnBlockId)) {
                Notification::make()->title('Cannot nest a Columns block inside itself.')->warning()->send();

                return;
            }
        }

        // Remove from original location
        $this->removeBlockById($this->blocks, $blockId);

        if ($targetColumnBlockId === null) {
            $clamped = max(0, min($position, count($this->blocks)));
            array_splice($this->blocks, $clamped, 0, [$found]);
            $this->selectedIndex = $clamped;
        } else {
            $this->insertBlockIntoColumn($this->blocks, $targetColumnBlockId, max(0, (int) $targetColIndex), $position, $found);
        }

        $this->clampSelection();
        $this->pushHistory();
    }

    /**
     * @param  array<int, array<string, mixed>>  $blocks
     * @return array<string, mixed>|null
     */
    private function extractBlockById(array $blocks, string $blockId): ?array
    {
        foreach ($blocks as $block) {
            if (($block['id'] ?? null) === $blockId) {
                return $block;
            }

            if (($block['type'] ?? '') === 'columns' && is_array($block['data']['columns'] ?? null)) {
                foreach ($block['data']['columns'] as $col) {
                    if (is_array($col['blocks'] ?? null)) {
                        $nested = $this->extractBlockById($col['blocks'], $blockId);
                        if ($nested !== null) {
                            return $nested;
                        }
                    }
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $block
     */
    private function blockContainsId(array $block, string $needleId): bool
    {
        if (($block['type'] ?? '') !== 'columns' || ! is_array($block['data']['columns'] ?? null)) {
            return false;
        }

        foreach ($block['data']['columns'] as $col) {
            foreach (($col['blocks'] ?? []) as $child) {
                if (($child['id'] ?? null) === $needleId) {
                    return true;
                }
                if ($this->blockContainsId($child, $needleId)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param  array<int, array<string, mixed>>  $blocks
     */
    private function removeBlockById(array &$blocks, string $blockId): bool
    {
        foreach ($blocks as $i => &$block) {
            if (($block['id'] ?? null) === $blockId) {
                array_splice($blocks, $i, 1);

                return true;
            }

            if (($block['type'] ?? '') === 'columns' && is_array($block['data']['columns'] ?? null)) {
                foreach ($block['data']['columns'] as &$col) {
                    if (is_array($col['blocks'] ?? null) && $this->removeBlockById($col['blocks'], $blockId)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * @param  array<int, array<string, mixed>>  $blocks
     * @param  array<string, mixed>  $newBlock
     */
    private function insertBlockIntoColumn(array &$blocks, string $targetColumnBlockId, int $colIndex, int $position, array $newBlock): bool
    {
        foreach ($blocks as &$block) {
            if (($block['id'] ?? null) === $targetColumnBlockId && ($block['type'] ?? '') === 'columns') {
                if (! isset($block['data']['columns'][$colIndex]['blocks']) || ! is_array($block['data']['columns'][$colIndex]['blocks'])) {
                    $block['data']['columns'][$colIndex]['blocks'] = [];
                }
                $colBlocks = &$block['data']['columns'][$colIndex]['blocks'];
                $clamped = max(0, min($position, count($colBlocks)));
                array_splice($colBlocks, $clamped, 0, [$newBlock]);

                return true;
            }

            if (($block['type'] ?? '') === 'columns' && is_array($block['data']['columns'] ?? null)) {
                foreach ($block['data']['columns'] as &$col) {
                    if (is_array($col['blocks'] ?? null) && $this->insertBlockIntoColumn($col['blocks'], $targetColumnBlockId, $colIndex, $position, $newBlock)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    public function updatedInlineUpload(): void
    {
        if ($this->inlineUpload === null) {
            return;
        }

        $this->uploadInlineImage($this->selectedIndex, $this->mediaTargetField ?: 'media_url');
        $this->mediaModalOpen = false;
    }

    public function uploadInlineImage(int $blockIndex, string $field = 'media_url'): void
    {
        if (! isset($this->blocks[$blockIndex]) || $this->inlineUpload === null) {
            return;
        }

        $this->validate([
            'inlineUpload' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ]);

        $file = $this->inlineUpload;
        $storedPath = $file->store('media', 'public');

        $media = Media::query()->create([
            'disk' => 'public',
            'path' => $storedPath,
            'filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?? 'image/jpeg',
            'size_bytes' => $file->getSize() ?? 0,
            'alt_text' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'uploaded_by' => Auth::id(),
        ]);

        app(AuditLogger::class)->record('media.uploaded', $media, [
            'source' => 'visual_page_builder',
            'page_id' => $this->record?->id,
        ]);

        $this->blocks[$blockIndex]['data'][$field] = '/storage/'.ltrim($storedPath, '/');
        if (empty($this->blocks[$blockIndex]['data']['alt'])) {
            $this->blocks[$blockIndex]['data']['alt'] = $media->alt_text ?? '';
        }

        $this->inlineUpload = null;
        $this->pushHistory();

        Notification::make()->title("Uploaded {$media->filename}")->success()->send();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function pasteBlock(array $payload, ?int $position = null): void
    {
        $type = is_string($payload['type'] ?? null) ? $payload['type'] : '';
        if ($type === '' || app(BlockRegistry::class)->get($type) === null) {
            Notification::make()->title('Cannot paste unknown block type.')->warning()->send();

            return;
        }

        $cloned = $this->assignFreshUuids($payload);
        unset($cloned['locks']);

        $clamped = $position === null ? count($this->blocks) : max(0, min($position, count($this->blocks)));
        array_splice($this->blocks, $clamped, 0, [$cloned]);

        $this->selectedIndex = $clamped;
        $this->sidebarTab = 'block';
        $this->clampSelection();
        $this->pushHistory();

        Notification::make()->title('Block pasted onto canvas')->success()->send();
    }

    /**
     * @param  array<string, mixed>  $style
     */
    public function pasteStyle(int $index, array $style): void
    {
        if (! isset($this->blocks[$index])) {
            return;
        }

        if ($this->isBlockLocked($this->blocks[$index], 'content_only')) {
            Notification::make()->title('Style changes are locked on this block.')->warning()->send();

            return;
        }

        $allowed = ['padding', 'margin_y', 'alignment', 'bg_color', 'text_color', 'border_radius', 'max_width', 'custom_class', 'responsive'];
        $clean = array_intersect_key($style, array_flip($allowed));

        $this->blocks[$index]['data']['style'] = array_merge(
            is_array($this->blocks[$index]['data']['style'] ?? null) ? $this->blocks[$index]['data']['style'] : [],
            $clean
        );
        $this->pushHistory();

        Notification::make()->title('Style pasted')->success()->send();
    }

    /**
     * @param  array<string, mixed>  $block
     * @return array<string, mixed>
     */
    private function assignFreshUuids(array $block): array
    {
        $block['id'] = Str::uuid()->toString();

        if (($block['type'] ?? '') === 'columns' && is_array($block['data']['columns'] ?? null)) {
            foreach ($block['data']['columns'] as $cIdx => $col) {
                if (is_array($col['blocks'] ?? null)) {
                    foreach ($col['blocks'] as $bIdx => $child) {
                        if (is_array($child)) {
                            $block['data']['columns'][$cIdx]['blocks'][$bIdx] = $this->assignFreshUuids($child);
                        }
                    }
                }
            }
        }

        return $block;
    }

    public function openPublishChecklist(): void
    {
        $this->healthIssues = app(PageHealthChecker::class)->check($this->blocks, $this->metaDescription);
        $this->healthDrawerOpen = true;
    }

    public function closePublishChecklist(): void
    {
        $this->healthDrawerOpen = false;
    }

    public function confirmPublish(): void
    {
        $this->healthDrawerOpen = false;
        $this->publish();
    }

    public function getDraftPreviewUrlProperty(): ?string
    {
        if ($this->record === null || ! $this->record->exists) {
            return null;
        }

        $params = ['page' => $this->record->getKey()];
        if ($this->record->current_revision_id) {
            $params['revision'] = $this->record->current_revision_id;
        }

        return URL::temporarySignedRoute('pages.draft-preview', now()->addHours(24), $params);
    }

    /**
     * @return array<int, array{name: string, label: string, hex: string}>
     */
    public function getBrandSwatchesProperty(): array
    {
        return app(BrandKit::class)->swatches();
    }

    /**
     * @return array<int, array{key: string, label: string, icon: string, action: string, types: array<int, string>}>
     */
    public function blockActionsFor(string $type): array
    {
        return app(BlockActionRegistry::class)->forBlockType($type);
    }

    public function deleteBlock(int $index): void
    {
        $this->deleteBlockInTree($index);
    }

    public function saveBlockAsPreset(int $index, string $syncMode = BlockPreset::SYNC_DETACHED, ?string $name = null): ?BlockPreset
    {
        if (! isset($this->blocks[$index])) {
            return null;
        }

        $block = $this->blocks[$index];
        $resolvedSyncMode = in_array($syncMode, [BlockPreset::SYNC_LINKED, BlockPreset::SYNC_DETACHED], true)
            ? $syncMode
            : BlockPreset::SYNC_DETACHED;

        $preset = BlockPreset::query()->create([
            'name' => filled($name) ? trim($name) : ucfirst((string) ($block['type'] ?? 'Block')).' Preset #'.now()->format('His'),
            'block_type' => (string) ($block['type'] ?? 'text'),
            'schema_version' => (int) ($block['schema_version'] ?? 1),
            'data' => is_array($block['data'] ?? null) ? $block['data'] : [],
            'sync_mode' => $resolvedSyncMode,
            'created_by' => Auth::id(),
        ]);

        if ($resolvedSyncMode === BlockPreset::SYNC_LINKED) {
            $this->blocks[$index]['preset_id'] = $preset->id;
            $this->blocks[$index]['sync_mode'] = BlockPreset::SYNC_LINKED;
            $this->pushHistory();
        }

        app(AuditLogger::class)->record('block_preset.created_from_builder', $preset, [
            'page_id' => $this->record?->id,
            'block_type' => $preset->block_type,
            'sync_mode' => $resolvedSyncMode,
        ]);

        Notification::make()->title("Saved preset: {$preset->name}")->success()->send();

        return $preset;
    }

    public function detachPreset(int $index): void
    {
        if (! isset($this->blocks[$index])) {
            return;
        }

        $presetId = $this->blocks[$index]['preset_id'] ?? null;
        if ($presetId !== null) {
            $preset = BlockPreset::query()->find($presetId);
            if ($preset !== null) {
                $this->blocks[$index]['type'] = $preset->block_type;
                $this->blocks[$index]['schema_version'] = $preset->schema_version;
                $this->blocks[$index]['data'] = is_array($preset->data) ? $preset->data : [];
            }
        }

        $this->blocks[$index]['sync_mode'] = BlockPreset::SYNC_DETACHED;
        $this->pushHistory();

        Notification::make()->title('Preset detached into an independent snapshot')->success()->send();
    }

    public function addColumnBlock(int $blockIndex, int $colIndex, string $type): void
    {
        if (! isset($this->blocks[$blockIndex]) || ($this->blocks[$blockIndex]['type'] ?? '') !== 'columns') {
            return;
        }

        $definition = app(BlockRegistry::class)->get($type);
        $this->blocks[$blockIndex]['data']['columns'][$colIndex]['blocks'][] = [
            'id' => Str::uuid()->toString(),
            'type' => $type,
            'schema_version' => $definition?->schemaVersion() ?? 1,
            'data' => $definition?->defaultData() ?? [],
        ];

        $this->pushHistory();
    }

    public function deleteColumnBlock(int $blockIndex, int $colIndex, int $childIndex): void
    {
        if (! isset($this->blocks[$blockIndex]['data']['columns'][$colIndex]['blocks'][$childIndex])) {
            return;
        }

        array_splice($this->blocks[$blockIndex]['data']['columns'][$colIndex]['blocks'], $childIndex, 1);
        $this->pushHistory();
    }

    public function insertDynamicTag(string $field, string $tag): void
    {
        if (! isset($this->blocks[$this->selectedIndex])) {
            return;
        }

        $current = (string) ($this->blocks[$this->selectedIndex]['data'][$field] ?? '');
        $this->blocks[$this->selectedIndex]['data'][$field] = trim($current.' '.$tag);
        $this->pushHistory();
    }

    public function updateBlockField(int $index, string $field, string $value): void
    {
        if (! isset($this->blocks[$index])) {
            return;
        }

        $allowed = ['heading', 'eyebrow', 'subheading', 'body', 'description', 'quote', 'citation', 'cta_label', 'button_label'];
        if (! in_array($field, $allowed, true)) {
            return;
        }

        $this->blocks[$index]['data'][$field] = in_array($field, ['body', 'description', 'subheading'], true)
            ? self::sanitizeRichText($value)
            : trim($value);

        $this->pushHistory();
    }

    public function updatedBlocks(): void
    {
        $this->dispatchBlocksUpdated();
    }

    /**
     * Snapshot detached BlockPreset data into block payloads so later preset edits/deletions do not mutate detached pages.
     *
     * @param  array<int, array<string, mixed>>  $blocks
     * @return array<int, array<string, mixed>>
     */
    public static function snapshotDetachedPresets(array $blocks): array
    {
        return app(PresetSnapshotter::class)->snapshotDocument([
            'schema_version' => DocumentSchema::CURRENT_VERSION,
            'blocks' => $blocks,
        ])['blocks'];
    }

    public function saveDraft(bool $silent = false, ?int $clientSeq = null): bool
    {
        if ($this->record === null || ! $this->record->exists) {
            return false;
        }

        Gate::authorize('update', $this->record);

        if ($this->readOnly) {
            $this->autosaveStatus = 'Read only — '.($this->lockOwnerName ?: 'another editor').' is editing this page';

            if (! $silent) {
                Notification::make()
                    ->title('This page is locked by another editor')
                    ->body($this->autosaveStatus)
                    ->warning()
                    ->send();
            }

            return false;
        }

        $result = app(PageDraftService::class)->save(
            $this->record,
            $this->currentDraftPayload(),
            Auth::user(),
            $this->draftVersion,
            $this->editLockToken !== '' ? $this->editLockToken : null,
            true,
            'Saved draft from Visual Page Builder',
            $this->pageStatus,
        );

        if (! $result['ok']) {
            return $this->handleDraftFailure($result, $silent);
        }

        $this->applySavedPage($result['page']);
        $this->autosaveStatus = 'Saved at '.now()->format('H:i:s');

        app(AuditLogger::class)->record('page.builder_draft_saved', $this->record, [
            'revision_id' => $result['revision']?->id,
            'version' => $result['revision']?->version,
        ]);

        $this->dispatch('builder-draft-saved', clientSeq: $clientSeq);

        if (! $silent) {
            Notification::make()
                ->title('Draft revision v'.$result['revision']?->version.' saved')
                ->success()
                ->send();
        }

        return true;
    }

    public function publish(): void
    {
        if ($this->record === null || ! $this->record->exists) {
            return;
        }

        Gate::authorize('publish', $this->record);

        if ($this->readOnly) {
            Notification::make()
                ->title('This page is locked by another editor')
                ->warning()
                ->send();

            return;
        }

        $result = app(PageDraftService::class)->publish(
            $this->record,
            $this->currentDraftPayload(),
            Auth::user(),
            $this->draftVersion,
            $this->editLockToken !== '' ? $this->editLockToken : null,
            'Published from Visual Page Builder',
        );

        if (! $result['ok']) {
            $this->handleDraftFailure($result, false);

            return;
        }

        $this->applySavedPage($result['page']);
        $this->pageStatus = CmsPage::STATUS_PUBLISHED;
        $this->autosaveStatus = 'Published at '.now()->format('H:i:s');

        app(AuditLogger::class)->record('page.published', $this->record, [
            'revision_id' => $result['revision']?->id,
            'version' => $result['revision']?->version,
        ]);

        $this->dispatch('builder-draft-saved', clientSeq: null, version: $this->draftVersion);

        Notification::make()
            ->title('Published revision v'.$result['revision']?->version)
            ->success()
            ->send();
    }

    public function restoreRevision(int $revisionId): void
    {
        if ($this->record === null || ! $this->record->exists) {
            return;
        }

        Gate::authorize('update', $this->record);

        if ($this->readOnly) {
            Notification::make()->title('This page is locked by another editor')->warning()->send();

            return;
        }

        $revision = $this->record->revisions()->findOrFail($revisionId);

        $result = app(PageDraftService::class)->save(
            $this->record,
            [
                'title' => $revision->title,
                'metadata' => is_array($revision->metadata) ? $revision->metadata : $this->record->liveMetadata(),
                'document' => is_array($revision->document)
                    ? $revision->document
                    : ['schema_version' => DocumentSchema::CURRENT_VERSION, 'blocks' => []],
            ],
            Auth::user(),
            $this->draftVersion,
            $this->editLockToken !== '' ? $this->editLockToken : null,
            true,
            "Loaded revision v{$revision->version} into draft",
            $this->pageStatus,
        );

        if (! $result['ok']) {
            $this->handleDraftFailure($result, false);

            return;
        }

        $this->applySavedPage($result['page'], loadDocument: true);
        $this->closeRevisionCompare();
        $this->clampSelection();
        $this->pushHistory();
        $this->dispatchCanvasSync();
        $this->dispatch('builder-draft-saved', clientSeq: null);

        Notification::make()
            ->title("Loaded revision v{$revision->version} into the working draft")
            ->success()
            ->send();
    }

    /**
     * @return array{title: string, metadata: array<string, mixed>, document: array<string, mixed>}
     */
    private function currentDraftPayload(): array
    {
        return [
            'title' => $this->pageTitle,
            'metadata' => [
                'slug' => $this->pageSlug,
                'meta_title' => $this->metaTitle,
                'meta_description' => $this->metaDescription,
                'hide_header' => $this->hideHeader,
                'hide_footer' => $this->hideFooter,
                'hide_announcement_bar' => $this->hideAnnouncementBar,
                'published_at' => $this->pagePublishedAt,
            ],
            'document' => $this->sanitizedDocument(),
        ];
    }

    /**
     * @param  array{ok: bool, reason: string, message: string, page: CmsPage|null, revision: mixed}  $result
     */
    private function handleDraftFailure(array $result, bool $silent): bool
    {
        $this->autosaveStatus = match ($result['reason']) {
            'locked' => 'Locked by another editor',
            'conflict' => 'Conflict — reload required',
            'invalid' => 'Validation failed',
            default => 'Save failed',
        };

        if ($result['reason'] === 'locked') {
            $lock = $this->record !== null
                ? app(PageEditLockService::class)->current($this->record)
                : null;

            $this->readOnly = true;
            $this->lockOwnerName = $lock?->user?->name ?? 'another editor';
        }

        if ($result['reason'] === 'conflict') {
            $this->saveConflict = true;
        }

        if (! $silent) {
            Notification::make()
                ->title('Could not save the draft')
                ->body($result['message'])
                ->danger()
                ->send();
        }

        $this->dispatch('builder-save-failed', reason: $result['reason'], message: $result['message']);

        return false;
    }

    private function applySavedPage(?CmsPage $page, bool $loadDocument = false): void
    {
        if ($page === null) {
            return;
        }

        $this->record = $page;
        $this->draftVersion = (int) $page->draft_version;
        $this->hasDraft = $page->hasDraft();
        $this->saveConflict = false;
        $this->pageStatus = (string) $page->status;

        $metadata = $page->draftMetadata();
        $this->pageTitle = $page->draftTitle();
        $this->pageSlug = (string) ($metadata['slug'] ?? $page->slug);
        $this->metaTitle = (string) ($metadata['meta_title'] ?? '');
        $this->metaDescription = (string) ($metadata['meta_description'] ?? '');
        $this->hideHeader = (bool) ($metadata['hide_header'] ?? false);
        $this->hideFooter = (bool) ($metadata['hide_footer'] ?? false);
        $this->hideAnnouncementBar = (bool) ($metadata['hide_announcement_bar'] ?? false);
        $this->pagePublishedAt = $this->formatPublishedAt($metadata['published_at'] ?? null);

        if ($loadDocument) {
            $document = $page->draftDocument();
            $this->schemaVersion = (int) $document['schema_version'];
            $this->blocks = $this->normalizeBlocks($document['blocks'] ?? []);
        }
    }

    /**
     * Renew (or attempt to acquire) the page edit lease. Called periodically by
     * the builder UI while the tab is open.
     */
    public function heartbeat(): void
    {
        if ($this->record === null || ! $this->record->exists || $this->embedded) {
            return;
        }

        $result = app(PageEditLockService::class)->heartbeat(
            $this->record,
            Auth::user(),
            $this->editLockToken !== '' ? $this->editLockToken : null,
        );

        if ($result['acquired'] && $result['lock'] !== null && $result['token'] !== null) {
            $wasReadOnly = $this->readOnly;

            $this->editLockToken = $result['token'];
            $this->readOnly = false;
            $this->lockOwnerName = '';

            if ($wasReadOnly) {
                $this->dispatch('builder-lock-acquired');
            }

            return;
        }

        $wasReadOnly = $this->readOnly;

        $this->readOnly = true;
        $this->lockOwnerName = $result['lock']?->user?->name ?? 'another editor';

        if (! $wasReadOnly) {
            $this->dispatch('builder-lock-lost');
        }
    }

    public function reloadDraft(): void
    {
        if ($this->record === null || ! $this->record->exists) {
            return;
        }

        Gate::authorize('update', $this->record);

        $page = CmsPage::query()->findOrFail($this->record->getKey());

        $this->applySavedPage($page, loadDocument: true);
        $this->clampSelection();
        $this->pushHistory(dispatch: false);
        $this->dispatchCanvasSync();
        $this->dispatch('builder-draft-saved', clientSeq: null);
        $this->autosaveStatus = 'Reloaded latest draft at '.now()->format('H:i:s');

        Notification::make()->title('Reloaded the latest saved draft')->success()->send();
    }

    public function compareRevision(int $revisionId): void
    {
        if ($this->record === null || ! $this->record->exists) {
            return;
        }

        Gate::authorize('update', $this->record);

        $revision = $this->record->revisions()->findOrFail($revisionId);
        $currentPayload = $this->currentDraftPayload();

        $this->revisionDiff = app(RevisionDiff::class)->compare(
            [
                'title' => (string) $revision->title,
                // Legacy revisions did not snapshot metadata. Avoid reporting
                // every metadata field as changed for those old rows.
                'metadata' => is_array($revision->metadata) ? $revision->metadata : $currentPayload['metadata'],
                'document' => is_array($revision->document)
                    ? $revision->document
                    : ['schema_version' => DocumentSchema::CURRENT_VERSION, 'blocks' => []],
            ],
            $currentPayload,
        );

        $this->compareRevisionId = $revision->id;
        $this->compareRevisionVersion = $revision->version;
    }

    public function closeRevisionCompare(): void
    {
        $this->compareRevisionId = null;
        $this->compareRevisionVersion = null;
        $this->revisionDiff = [];
    }

    public function insertPattern(string $patternKey): void
    {
        $this->insertPatternAt($patternKey, count($this->blocks));
    }

    public function insertPatternAt(string $patternKey, int $position): void
    {
        $pattern = app(PatternRegistry::class)->get($patternKey);
        if ($pattern === null) {
            return;
        }

        $newBlocks = [];
        foreach ($pattern['blocks'] as $block) {
            $block['id'] = Str::uuid()->toString();
            $newBlocks[] = $block;
        }

        if ($newBlocks === []) {
            return;
        }

        $clamped = max(0, min($position, count($this->blocks)));
        array_splice($this->blocks, $clamped, 0, $newBlocks);

        $this->selectedIndex = $clamped;
        $this->sidebarTab = 'block';
        $this->clampSelection();
        $this->pushHistory();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getProTemplatesProperty(): array
    {
        return app(ProTemplateLibrary::class)->all();
    }

    public function insertProTemplate(string $slug): void
    {
        $template = collect(app(ProTemplateLibrary::class)->all())->firstWhere('slug', $slug);
        if (! is_array($template) || empty($template['blocks'])) {
            return;
        }

        if (empty($template['licensed'])) {
            Notification::make()
                ->title('Pro license required')
                ->body('Unlock this template in the Marketplace to insert it.')
                ->warning()
                ->send();

            return;
        }

        $newBlocks = [];
        foreach ($template['blocks'] as $block) {
            if (! is_array($block)) {
                continue;
            }
            $block['id'] = Str::uuid()->toString();
            $newBlocks[] = $block;
        }

        if ($newBlocks === []) {
            return;
        }

        $position = $this->selectedIndex >= 0 ? $this->selectedIndex + 1 : count($this->blocks);
        $position = max(0, min($position, count($this->blocks)));
        array_splice($this->blocks, $position, 0, $newBlocks);

        $this->selectedIndex = $position;
        $this->sidebarTab = 'block';
        $this->clampSelection();
        $this->pushHistory();
    }

    public function insertPreset(int $presetId): void
    {
        $this->insertPresetAt($presetId, count($this->blocks));
    }

    public function insertPresetAt(int $presetId, int $position): void
    {
        $preset = BlockPreset::query()->find($presetId);
        if ($preset === null) {
            return;
        }

        $newBlock = [
            'id' => Str::uuid()->toString(),
            'type' => $preset->block_type,
            'schema_version' => $preset->schema_version,
            'preset_id' => $preset->id,
            'sync_mode' => $preset->sync_mode,
            'data' => is_array($preset->data) ? $preset->data : [],
        ];

        $clamped = max(0, min($position, count($this->blocks)));
        array_splice($this->blocks, $clamped, 0, [$newBlock]);

        $this->selectedIndex = $clamped;
        $this->sidebarTab = 'block';
        $this->clampSelection();
        $this->pushHistory();
    }

    public function saveSelectedAsTemplate(): void
    {
        if (! isset($this->blocks[$this->selectedIndex])) {
            Notification::make()->title('Select a block to save as a template')->warning()->send();

            return;
        }

        try {
            $block = $this->sanitizedDocument()['blocks'][$this->selectedIndex] ?? null;
        } catch (\Throwable $exception) {
            Notification::make()
                ->title('Template could not be saved')
                ->body($exception->getMessage())
                ->danger()
                ->send();
            $this->templateStatus = 'Template save failed: '.$exception->getMessage();

            return;
        }

        if (! is_array($block)) {
            Notification::make()->title('The selected block could not be prepared for a template')->danger()->send();

            return;
        }

        $this->storeTemplate([$block], 'Selected section');
    }

    public function savePageAsTemplate(): void
    {
        $blocks = $this->sanitizedDocument()['blocks'] ?? [];
        if ($blocks === []) {
            Notification::make()->title('Add at least one block before saving a page template')->warning()->send();

            return;
        }

        $this->storeTemplate($blocks, 'Page');
    }

    /**
     * @param  array<int, array<string, mixed>>  $blocks
     */
    private function storeTemplate(array $blocks, string $fallbackName): void
    {
        Gate::authorize('update', $this->record);

        $name = trim($this->templateName);
        if ($name === '') {
            $name = $fallbackName.' '.now()->format('Y-m-d H:i');
        }

        $category = in_array($this->templateCategory, PageTemplate::CATEGORIES, true)
            ? $this->templateCategory
            : PageTemplate::CATEGORY_SECTION;

        try {
            $document = app(DocumentSchema::class)->validate([
                'schema_version' => $this->schemaVersion,
                'blocks' => $blocks,
            ]);
        } catch (\Throwable $exception) {
            Notification::make()
                ->title('Template validation failed')
                ->body($exception->getMessage())
                ->danger()
                ->send();
            $this->templateStatus = 'Template validation failed: '.$exception->getMessage();

            return;
        }

        $template = PageTemplate::query()->create([
            'name' => mb_substr($name, 0, 120),
            'description' => $this->templateDescription !== '' ? mb_substr(trim($this->templateDescription), 0, 500) : null,
            'category' => $category,
            'schema_version' => $document['schema_version'],
            'document' => $document,
            'created_by' => Auth::id(),
        ]);

        app(AuditLogger::class)->record('page_template.created_from_builder', $template, [
            'page_id' => $this->record?->id,
            'block_count' => count($document['blocks']),
            'category' => $category,
        ]);

        $this->templateName = '';
        $this->templateDescription = '';
        $this->templateCategory = PageTemplate::CATEGORY_SECTION;
        $this->templateStatus = "Saved template: {$template->name}";

        Notification::make()->title("Saved template: {$template->name}")->success()->send();
    }

    public function insertTemplate(int $templateId): void
    {
        $this->insertTemplateAt($templateId, count($this->blocks));
    }

    public function insertTemplateAt(int $templateId, int $position): void
    {
        $template = PageTemplate::query()->find($templateId);
        if ($template === null) {
            return;
        }

        $newBlocks = [];
        foreach ($template->blocks() as $block) {
            if (is_array($block)) {
                $newBlocks[] = $this->freshBlockTree($block);
            }
        }

        if ($newBlocks === []) {
            return;
        }

        $clamped = max(0, min($position, count($this->blocks)));
        array_splice($this->blocks, $clamped, 0, $newBlocks);

        $this->selectedIndex = $clamped;
        $this->sidebarTab = 'block';
        $this->clampSelection();
        $this->pushHistory();

        Notification::make()->title("Inserted template: {$template->name}")->success()->send();
    }

    /**
     * @param  array<string, mixed>  $block
     * @return array<string, mixed>
     */
    private function freshBlockTree(array $block): array
    {
        $block['id'] = Str::uuid()->toString();
        unset($block['locks'], $block['preset_id'], $block['sync_mode']);

        if (is_array($block['data']['blocks'] ?? null)) {
            $block['data']['blocks'] = array_values(array_map(
                fn (mixed $child): array => is_array($child) ? $this->freshBlockTree($child) : [],
                array_filter($block['data']['blocks'], static fn (mixed $child): bool => is_array($child))
            ));
        }

        foreach (['columns', 'tabs', 'items', 'slides'] as $collectionKey) {
            if (! is_array($block['data'][$collectionKey] ?? null)) {
                continue;
            }

            foreach ($block['data'][$collectionKey] as $containerIndex => $container) {
                if (! is_array($container) || ! is_array($container['blocks'] ?? null)) {
                    continue;
                }

                $block['data'][$collectionKey][$containerIndex]['blocks'] = array_values(array_map(
                    fn (mixed $child): array => is_array($child) ? $this->freshBlockTree($child) : [],
                    array_filter($container['blocks'], static fn (mixed $child): bool => is_array($child))
                ));
            }
        }

        return $block;
    }

    public function deleteTemplate(int $templateId): void
    {
        $template = PageTemplate::query()->find($templateId);
        if ($template === null) {
            return;
        }

        $user = Auth::user();
        if ($user === null || (! $user->isAdministrator() && $template->created_by !== $user->getKey())) {
            Notification::make()->title('You cannot delete this template')->warning()->send();

            return;
        }

        $name = $template->name;
        $template->delete();
        $this->templateStatus = "Deleted template: {$name}";
        Notification::make()->title("Deleted template: {$name}")->success()->send();
    }

    public function exportTemplate(int $templateId): void
    {
        $template = PageTemplate::query()->find($templateId);
        if ($template === null) {
            return;
        }

        try {
            $json = app(BuilderPortabilityService::class)->exportTemplate(
                $template->blocks(),
                $template->name,
                $template->description,
                $template->category,
                $template->schema_version,
            );
        } catch (\Throwable $exception) {
            Notification::make()
                ->title('Template export failed')
                ->body($exception->getMessage())
                ->danger()
                ->send();

            return;
        }

        $this->dispatch(
            'builder-template-export',
            json: $json,
            filename: ($template->slug ?: 'template').'.json',
        );

        Notification::make()->title("Exported template: {$template->name}")->success()->send();
    }

    public function importTemplate(): void
    {
        Gate::authorize('update', $this->record);

        $json = trim($this->templateImportJson);

        if ($this->templateUpload !== null) {
            if (! method_exists($this->templateUpload, 'get')) {
                Notification::make()->title('The uploaded file could not be read')->danger()->send();

                return;
            }

            $json = (string) $this->templateUpload->get();
        }

        if ($json === '') {
            Notification::make()->title('Choose a template JSON file or paste a template payload first')->warning()->send();

            return;
        }

        try {
            $parsed = app(BuilderPortabilityService::class)->importTemplate($json);
        } catch (\Throwable $exception) {
            $this->templateStatus = 'Template import failed: '.$exception->getMessage();

            Notification::make()
                ->title('Template import failed')
                ->body($exception->getMessage())
                ->danger()
                ->send();

            return;
        }

        $template = PageTemplate::query()->create([
            'name' => $parsed['name'],
            'description' => $parsed['description'],
            'category' => $parsed['category'],
            'schema_version' => $parsed['schema_version'],
            'document' => [
                'schema_version' => $parsed['schema_version'],
                'blocks' => $parsed['blocks'],
            ],
            'created_by' => Auth::id(),
        ]);

        app(AuditLogger::class)->record('page_template.imported', $template, [
            'page_id' => $this->record?->id,
            'block_count' => count($parsed['blocks']),
            'global_classes_imported' => $parsed['global_classes_imported'],
        ]);

        $this->templateImportJson = '';
        $this->templateUpload = null;
        $this->templateStatus = "Imported template: {$template->name}";

        Notification::make()
            ->title("Imported template: {$template->name}")
            ->body($parsed['global_classes_imported'] > 0
                ? "{$parsed['global_classes_imported']} global style(s) imported."
                : null)
            ->success()
            ->send();
    }

    public function openMediaModal(string $targetField = 'media_url'): void
    {
        $this->mediaTargetField = $targetField;
        $this->mediaModalOpen = true;
    }

    public function closeMediaModal(): void
    {
        $this->mediaModalOpen = false;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAvailablePatternsProperty(): array
    {
        return array_values(app(PatternRegistry::class)->all());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getSelectedInspectorFieldsProperty(): array
    {
        if (! isset($this->blocks[$this->selectedIndex])) {
            return [];
        }

        $type = (string) ($this->blocks[$this->selectedIndex]['type'] ?? '');

        return app(BlockRegistry::class)->get($type)?->inspectorFields() ?? [];
    }

    /**
     * @return array<int, array{id: int, version: int, title: string, created_at: ?string, is_autosave: bool, is_published: bool, notes: ?string}>
     */
    public function getRevisionsProperty(): array
    {
        if ($this->record === null || ! $this->record->exists) {
            return [];
        }

        return $this->record->revisions()
            ->limit(15)
            ->get()
            ->map(fn ($rev): array => [
                'id' => $rev->id,
                'version' => $rev->version,
                'title' => $rev->title,
                'created_at' => $rev->created_at?->diffForHumans(),
                'is_autosave' => $rev->is_autosave,
                'is_published' => $rev->is_published,
                'notes' => $rev->notes,
            ])
            ->all();
    }

    /**
     * @return array<int, array{id: int, name: string, block_type: string, sync_mode: string}>
     */
    public function getSavedPresetsProperty(): array
    {
        return BlockPreset::query()
            ->orderBy('name')
            ->limit(25)
            ->get()
            ->map(fn (BlockPreset $p): array => [
                'id' => $p->id,
                'name' => $p->name,
                'block_type' => $p->block_type,
                'sync_mode' => $p->sync_mode,
            ])
            ->all();
    }

    /**
     * @return array<int, array{id: int, name: string, description: ?string, category: string, block_count: int, is_owner: bool}>
     */
    public function getSavedTemplatesProperty(): array
    {
        $userId = Auth::id();

        return PageTemplate::query()
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn (PageTemplate $template): array => [
                'id' => $template->id,
                'name' => $template->name,
                'description' => $template->description,
                'category' => $template->category,
                'block_count' => count($template->blocks()),
                'is_owner' => $userId !== null && $template->created_by === $userId,
            ])
            ->all();
    }

    /**
     * @return array{schema_version: int, blocks: array<int, array<string, mixed>>}
     */
    public function sanitizedDocument(): array
    {
        return [
            'schema_version' => $this->schemaVersion,
            'blocks' => self::snapshotDetachedPresets($this->sanitizeBlockTree($this->blocks)),
        ];
    }

    /**
     * @param  array<int, mixed>  $blocks
     * @return array<int, array<string, mixed>>
     */
    private function sanitizeBlockTree(array $blocks): array
    {
        $cleanedBlocks = [];

        foreach ($blocks as $block) {
            if (! is_array($block)) {
                continue;
            }

            $data = is_array($block['data'] ?? null) ? $block['data'] : [];
            $data = $this->sanitizeDataValues($data);

            if (($block['type'] ?? '') === 'form' && ! empty($data['fields']) && is_array($data['fields'])) {
                $seen = [];
                $uniqueFields = [];
                foreach ($data['fields'] as $field) {
                    if (! is_array($field)) {
                        continue;
                    }

                    $name = strtolower(trim((string) ($field['name'] ?? '')));
                    if ($name !== '' && ! isset($seen[$name])) {
                        $seen[$name] = true;
                        $uniqueFields[] = $field;
                    }
                }
                $data['fields'] = $uniqueFields;
            }

            if (is_array($data['blocks'] ?? null)) {
                $data['blocks'] = $this->sanitizeBlockTree($data['blocks']);
            }

            foreach (['columns', 'tabs', 'items', 'slides'] as $containerKey) {
                if (! is_array($data[$containerKey] ?? null)) {
                    continue;
                }

                foreach ($data[$containerKey] as $index => $container) {
                    if (is_array($container) && is_array($container['blocks'] ?? null)) {
                        $data[$containerKey][$index]['blocks'] = $this->sanitizeBlockTree($container['blocks']);
                    }
                }
            }

            $block['data'] = $data;
            $cleanedBlocks[] = $block;
        }

        return $cleanedBlocks;
    }

    /**
     * Sanitize URL and rich-text values at any depth (repeatable rows included).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function sanitizeDataValues(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($key)
                && in_array($key, ['body', 'description', 'subheading'], true)
                && (is_string($value) || is_array($value))) {
                $data[$key] = self::sanitizeRichText($value);

                continue;
            }

            if (is_string($key)
                && ($key === 'url' || str_ends_with($key, '_url'))
                && is_string($value)) {
                $data[$key] = $this->sanitizeUrl($value);

                continue;
            }

            // Recurse through arrays with numeric keys too, such as repeater
            // rows, so nested URLs and rich text cannot bypass sanitization.
            if (is_array($value)) {
                $data[$key] = $this->sanitizeDataValues($value);
            }
        }

        return $data;
    }

    private function sanitizeUrl(string $url): string
    {
        $trimmed = trim(preg_replace('/[\x00-\x1F\x7F]+/', '', $url) ?? '');
        $lower = strtolower($trimmed);

        foreach (['javascript:', 'data:', 'vbscript:', 'file:'] as $unsafe) {
            if (str_starts_with($lower, $unsafe)) {
                return '#';
            }
        }

        return $trimmed;
    }

    public function renderSingleBlock(int $index): string
    {
        $sanitized = $this->sanitizedDocument();
        if (! isset($sanitized['blocks'][$index])) {
            return '';
        }

        return app(PageRenderer::class)->render([
            'schema_version' => $sanitized['schema_version'],
            'blocks' => [$sanitized['blocks'][$index]],
        ], [
            'page' => $this->record,
        ]);
    }

    public function getRenderedCanvasProperty(): string
    {
        return app(PageRenderer::class)->render($this->sanitizedDocument(), [
            'page' => $this->record,
        ]);
    }

    public function viewportWidth(): string
    {
        return match ($this->viewport) {
            'mobile' => '390px',
            'tablet' => '768px',
            default => '100%',
        };
    }

    /**
     * @param  string|array<string, mixed>|null  $html
     */
    public static function sanitizeRichText(string|array|null $html): string
    {
        return app(HtmlSanitizer::class)->sanitize($html);
    }

    /**
     * @return array<int, array{id: int, filename: string, url: string}>
     */
    public function getAvailableMediaProperty(): array
    {
        $search = trim($this->mediaSearch);

        return Media::query()
            ->when($search !== '', fn ($q) => $q->where('filename', 'like', '%'.$search.'%'))
            ->latest()
            ->limit(25)
            ->get()
            ->map(fn (Media $m): array => [
                'id' => $m->id,
                'filename' => $m->filename,
                'url' => '/storage/'.ltrim($m->path, '/'),
            ])
            ->all();
    }

    /**
     * @return array<int, array{type: string, label: string, icon: string, category: string, keywords: array<int, string>, requires_product: string|null, locked: bool}>
     */
    public function availableWidgets(): array
    {
        $entitled = app(LicenseManager::class)->entitledProductSlugs();
        $all = [];

        foreach (app(BlockRegistry::class)->all() as $definition) {
            $requiredProduct = $definition->requiresProduct();

            $all[] = [
                'type' => $definition->type(),
                'label' => $definition->label(),
                'icon' => $definition->icon(),
                'category' => $definition->category(),
                'keywords' => $definition->keywords(),
                'requires_product' => $requiredProduct,
                'locked' => $requiredProduct !== null && ! in_array($requiredProduct, $entitled, true),
            ];
        }

        $search = strtolower(trim($this->widgetSearch));
        if ($search === '') {
            return $all;
        }

        return array_values(array_filter(
            $all,
            function (array $w) use ($search): bool {
                if (str_contains(strtolower($w['label']), $search)
                    || str_contains(strtolower($w['category']), $search)
                    || str_contains(strtolower($w['type']), $search)) {
                    return true;
                }

                foreach ($w['keywords'] as $kw) {
                    if (str_contains(strtolower($kw), $search)) {
                        return true;
                    }
                }

                return false;
            },
        ));
    }

    /**
     * @return array<int, array{type: string, label: string, category: string}>
     */
    public function getAvailableWidgetsProperty(): array
    {
        return $this->availableWidgets();
    }
}
