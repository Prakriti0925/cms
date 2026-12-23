<?php

namespace App\Filament\Pages;

use App\Content\Models\Media;
use App\Content\Models\Page as CmsPage;
use App\Core\Audit\AuditLogger;
use App\PageBuilder\BlockActionRegistry;
use App\PageBuilder\BlockRegistry;
use App\PageBuilder\BrandKit;
use App\PageBuilder\DocumentSchema;
use App\PageBuilder\HtmlSanitizer;
use App\PageBuilder\Models\BlockPreset;
use App\PageBuilder\Models\GlobalClass;
use App\PageBuilder\PageAssetCollector;
use App\PageBuilder\PageHealthChecker;
use App\PageBuilder\PageRenderer;
use App\PageBuilder\PatternRegistry;
use App\PageBuilder\PresetSnapshotter;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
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
     * @var array<int, array<int, array<string, mixed>>>
     */
    public array $history = [];

    public int $historyIndex = -1;

    /**
     * @param  array<int, array<string, mixed>>|null  $blocks
     */
    public function mount(?CmsPage $record = null, ?array $blocks = null, ?int $schemaVersion = null, bool $embedded = false): void
    {
        $this->embedded = $embedded;

        if ($record !== null && $record->exists) {
            Gate::authorize('update', $record);
            $this->record = $record;
            $this->pageTitle = (string) $record->title;
            $this->pageSlug = (string) $record->slug;
            $this->pageStatus = (string) ($record->status ?? CmsPage::STATUS_DRAFT);
            $this->pagePublishedAt = $record->published_at?->format('Y-m-d\TH:i');
            $this->metaTitle = (string) ($record->meta_title ?? '');
            $this->metaDescription = (string) ($record->meta_description ?? '');
            $this->hideHeader = (bool) ($record->hide_header ?? false);
            $this->hideFooter = (bool) ($record->hide_footer ?? false);
            $this->hideAnnouncementBar = (bool) ($record->hide_announcement_bar ?? false);
            $document = is_array($record->document) ? $record->document : [];
            $this->schemaVersion = $schemaVersion
                ?? (isset($document['schema_version']) && is_int($document['schema_version'])
                    ? $document['schema_version']
                    : ($record->schema_version ?? DocumentSchema::CURRENT_VERSION));
            $this->blocks = $this->normalizeBlocks($blocks ?? (is_array($document['blocks'] ?? null) ? $document['blocks'] : []));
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

    public function dispatchCanvasSync(): void
    {
        $collector = app(PageAssetCollector::class);
        $collector->reset();
        $html = $this->renderEditorCanvasHtml();

        $this->dispatch(
            'builder-canvas-sync',
            html: $html,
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

    public function saveDraft(): void
    {
        if ($this->record === null || ! $this->record->exists) {
            return;
        }

        Gate::authorize('update', $this->record);

        $sanitized = $this->sanitizedDocument();
        $originalDocument = $this->record->document;

        $this->record->setAttribute('document', $sanitized);
        $this->record->setAttribute('title', $this->pageTitle !== '' ? $this->pageTitle : $this->record->title);
        $revision = $this->record->createRevision(Auth::user(), 'Saved draft from Visual Page Builder', true);

        $pageMeta = [
            'title' => $this->pageTitle !== '' ? $this->pageTitle : $this->record->title,
            'slug' => $this->pageSlug !== '' ? Str::slug($this->pageSlug) : $this->record->slug,
            'meta_title' => $this->metaTitle !== '' ? $this->metaTitle : null,
            'meta_description' => $this->metaDescription !== '' ? $this->metaDescription : null,
            'hide_header' => $this->hideHeader,
            'hide_footer' => $this->hideFooter,
            'hide_announcement_bar' => $this->hideAnnouncementBar,
            'published_at' => $this->pagePublishedAt ?: $this->record->published_at,
        ];

        if ($this->record->status === CmsPage::STATUS_PUBLISHED) {
            $this->record->forceFill(['document' => $originalDocument, ...$pageMeta])->saveQuietly();
        } else {
            $this->record->forceFill([
                'document' => $sanitized,
                'schema_version' => $sanitized['schema_version'],
                'status' => $this->pageStatus,
                ...$pageMeta,
            ])->save();
        }

        $this->autosaveStatus = 'Saved at '.now()->format('H:i:s');

        app(AuditLogger::class)->record('page.builder_draft_saved', $this->record, [
            'revision_id' => $revision->id,
            'version' => $revision->version,
        ]);

        Notification::make()->title("Draft revision v{$revision->version} saved")->success()->send();
    }

    public function publish(): void
    {
        if ($this->record === null || ! $this->record->exists) {
            return;
        }

        Gate::authorize('publish', $this->record);

        $sanitized = $this->sanitizedDocument();

        $this->record->update([
            'title' => $this->pageTitle !== '' ? $this->pageTitle : $this->record->title,
            'slug' => $this->pageSlug !== '' ? Str::slug($this->pageSlug) : $this->record->slug,
            'meta_title' => $this->metaTitle !== '' ? $this->metaTitle : null,
            'meta_description' => $this->metaDescription !== '' ? $this->metaDescription : null,
            'hide_header' => $this->hideHeader,
            'hide_footer' => $this->hideFooter,
            'hide_announcement_bar' => $this->hideAnnouncementBar,
            'document' => $sanitized,
            'schema_version' => $sanitized['schema_version'],
            'status' => CmsPage::STATUS_PUBLISHED,
            'published_at' => $this->pagePublishedAt ?: ($this->record->published_at ?? now()),
        ]);

        $this->pageStatus = CmsPage::STATUS_PUBLISHED;
        $revision = $this->record->createRevision(Auth::user(), 'Published from Visual Page Builder', false);
        $this->autosaveStatus = 'Published at '.now()->format('H:i:s');

        app(AuditLogger::class)->record('page.published', $this->record, [
            'revision_id' => $revision->id,
            'version' => $revision->version,
        ]);

        Notification::make()->title("Published revision v{$revision->version}")->success()->send();
    }

    public function restoreRevision(int $revisionId): void
    {
        if ($this->record === null || ! $this->record->exists) {
            return;
        }

        Gate::authorize('update', $this->record);

        $revision = $this->record->revisions()->findOrFail($revisionId);
        $doc = is_array($revision->document) ? $revision->document : [];

        $this->pageTitle = $revision->title;
        $this->blocks = $this->normalizeBlocks(is_array($doc['blocks'] ?? null) ? $doc['blocks'] : []);
        $this->clampSelection();
        $this->pushHistory();

        Notification::make()->title("Loaded revision v{$revision->version} into canvas")->success()->send();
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
     * @return array<int, array{id: int, version: int, title: string, created_at: ?string}>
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
     * @return array{schema_version: int, blocks: array<int, array<string, mixed>>}
     */
    public function sanitizedDocument(): array
    {
        $cleanedBlocks = [];

        foreach ($this->blocks as $block) {
            $data = is_array($block['data'] ?? null) ? $block['data'] : [];

            foreach (['cta_url', 'button_url', 'url', 'media_url'] as $urlKey) {
                if (isset($data[$urlKey]) && is_string($data[$urlKey])) {
                    $data[$urlKey] = $this->sanitizeUrl($data[$urlKey]);
                }
            }

            foreach (['body', 'description', 'subheading'] as $richKey) {
                if (isset($data[$richKey]) && (is_string($data[$richKey]) || is_array($data[$richKey]))) {
                    $data[$richKey] = self::sanitizeRichText($data[$richKey]);
                }
            }

            if (($block['type'] ?? '') === 'form' && ! empty($data['fields']) && is_array($data['fields'])) {
                $seen = [];
                $uniqueFields = [];
                foreach ($data['fields'] as $field) {
                    $name = strtolower(trim((string) ($field['name'] ?? '')));
                    if ($name !== '' && ! isset($seen[$name])) {
                        $seen[$name] = true;
                        $uniqueFields[] = $field;
                    }
                }
                $data['fields'] = $uniqueFields;
            }

            $block['data'] = $data;
            $cleanedBlocks[] = $block;
        }

        return [
            'schema_version' => $this->schemaVersion,
            'blocks' => self::snapshotDetachedPresets($cleanedBlocks),
        ];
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
     * @return array<int, array{type: string, label: string, icon: string, category: string, keywords: array<int, string>}>
     */
    public function availableWidgets(): array
    {
        $all = [];
        foreach (app(BlockRegistry::class)->all() as $definition) {
            $all[] = [
                'type' => $definition->type(),
                'label' => $definition->label(),
                'icon' => $definition->icon(),
                'category' => $definition->category(),
                'keywords' => $definition->keywords(),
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
