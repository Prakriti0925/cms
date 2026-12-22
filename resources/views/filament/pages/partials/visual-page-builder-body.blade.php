@php
    $blockCount = count($blocks);
    $hasSelected = $blockCount > 0 && isset($blocks[$selectedIndex]);
    $selectedBlock = $hasSelected ? $blocks[$selectedIndex] : null;
    $selectedType = $hasSelected ? (string) data_get($selectedBlock, 'type', '') : '';
    $isLinkedPreset = $hasSelected
        && ! empty($selectedBlock['preset_id'])
        && ($selectedBlock['sync_mode'] ?? null) === \App\PageBuilder\Models\BlockPreset::SYNC_LINKED;
    $canUndo = $historyIndex > 0;
    $canRedo = $historyIndex < (count($history) - 1);
    $previewHref = $this->draftPreviewUrl ?? ($record?->exists ? url($record->slug === 'home' ? '/' : '/'.$record->slug) : url('/'));
    $widgetList = $this->availableWidgets;
    $commonTypes = ['heading', 'text', 'image', 'buttons', 'columns', 'hero'];
    $commonWidgets = collect($widgetList)->filter(fn ($w) => in_array($w['type'], $commonTypes, true))->values();
    $otherWidgetsByCat = collect($widgetList)->reject(fn ($w) => in_array($w['type'], $commonTypes, true))->groupBy('category');
    $brandSwatches = $this->brandSwatches;
    $canLock = $this->canBypassLocks();
@endphp

<div
    x-data="{
        leftDrawerOpen: false,
        leftDrawerTab: 'add',
        addSubTab: 'blocks',
        inspectorOpen: false,
        focusMode: false,
        zoomOut: false,
        commandPaletteOpen: false,
        commandSearch: '',
        dragging: null,
        dropIndex: null,
        openMenuId: null,
        copiedToast: '',
        toggleFocus() {
            this.focusMode = !this.focusMode;
            if (this.focusMode) {
                this.leftDrawerOpen = false;
                this.inspectorOpen = false;
            }
        },
        openAdd(sub = 'blocks') {
            this.leftDrawerOpen = true;
            this.leftDrawerTab = 'add';
            this.addSubTab = sub;
            this.zoomOut = (sub === 'patterns');
        },
        openOutline() {
            this.leftDrawerOpen = true;
            this.leftDrawerTab = 'outline';
            this.zoomOut = false;
        },
        startDrag(kind, value, event) {
            this.dragging = { kind, value };
            if (event.dataTransfer) {
                event.dataTransfer.effectAllowed = 'copy';
                event.dataTransfer.setData('text/plain', kind + ':' + value);
            }
        },
        endDrag() {
            this.dragging = null;
            this.dropIndex = null;
        },
        handleDrop(position) {
            if (!this.dragging) return;
            if (this.dragging.kind === 'widget') {
                $wire.insertBlockAt(this.dragging.value, position);
            } else if (this.dragging.kind === 'pattern') {
                $wire.insertPatternAt(this.dragging.value, position);
            } else if (this.dragging.kind === 'preset') {
                $wire.insertPresetAt(Number(this.dragging.value), position);
            }
            this.endDrag();
        },
        copyBlockToClipboard(block) {
            try {
                localStorage.setItem('cms_builder_clipboard_block', JSON.stringify(block));
                this.copiedToast = 'Block copied';
                setTimeout(() => this.copiedToast = '', 2000);
            } catch (e) {}
        },
        pasteBlockFromClipboard(position = null) {
            try {
                const raw = localStorage.getItem('cms_builder_clipboard_block');
                if (!raw) return;
                $wire.pasteBlock(JSON.parse(raw), position);
            } catch (e) {}
        },
        copyStyleToClipboard(style) {
            try {
                localStorage.setItem('cms_builder_clipboard_style', JSON.stringify(style || {}));
                this.copiedToast = 'Style copied';
                setTimeout(() => this.copiedToast = '', 2000);
            } catch (e) {}
        },
        pasteStyleFromClipboard(index) {
            try {
                const raw = localStorage.getItem('cms_builder_clipboard_style');
                if (!raw) return;
                $wire.pasteStyle(index, JSON.parse(raw));
            } catch (e) {}
        },
        copyReviewLink(url) {
            if (navigator.clipboard) {
                navigator.clipboard.writeText(url);
                this.copiedToast = 'Signed review link copied';
                setTimeout(() => this.copiedToast = '', 2500);
            }
        }
    }"
    class="relative space-y-3"
    @keydown.window="
        if ((event.metaKey || event.ctrlKey) && event.key === '\\') {
            event.preventDefault();
            toggleFocus();
        } else if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
            event.preventDefault();
            commandPaletteOpen = !commandPaletteOpen;
        } else if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 's') {
            event.preventDefault();
            $wire.saveDraft();
        } else if ((event.metaKey || event.ctrlKey) && event.shiftKey && event.key.toLowerCase() === 'z') {
            event.preventDefault();
            $wire.redo();
        } else if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'z') {
            event.preventDefault();
            $wire.undo();
        } else if (event.key === 'Escape') {
            commandPaletteOpen = false;
            openMenuId = null;
            inspectorOpen = false;
        }
    "
>
    {{-- Compact Canvas-First Top Bar --}}
    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-gray-200 bg-white px-3 py-2 shadow-sm dark:border-gray-700 dark:bg-gray-900">
        <div class="flex items-center gap-1.5">
            @if (! $embedded)
                <a href="{{ url('/admin/pages') }}" class="rounded border border-gray-200 px-2 py-1 text-xs font-medium hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800">&larr; Pages</a>
            @endif
            <button type="button" @click="leftDrawerOpen && leftDrawerTab === 'add' ? leftDrawerOpen = false : openAdd('blocks')" :class="leftDrawerOpen && leftDrawerTab === 'add' ? 'bg-primary-600 text-white border-primary-600' : 'border-gray-200 dark:border-gray-700'" class="rounded border px-2.5 py-1 text-xs font-semibold">+ Add</button>
            <button type="button" @click="leftDrawerOpen && leftDrawerTab === 'outline' ? leftDrawerOpen = false : openOutline()" :class="leftDrawerOpen && leftDrawerTab === 'outline' ? 'bg-primary-600 text-white border-primary-600' : 'border-gray-200 dark:border-gray-700'" class="rounded border px-2 py-1 text-xs">Outline ({{ $blockCount }})</button>
            <button type="button" @click="commandPaletteOpen = true" title="Command Palette (Ctrl+K)" class="rounded border border-gray-200 px-2 py-1 text-xs text-gray-500 hover:text-gray-800 dark:border-gray-700">Ctrl+K</button>
            <span class="hidden text-xs font-semibold sm:inline-block">{{ $pageTitle ?: ($record?->title ?? 'Untitled Page') }}</span>
            <span class="rounded bg-gray-100 px-2 py-0.5 text-[11px] dark:bg-gray-800">{{ $pageStatus }}</span>
            @if ($autosaveStatus !== '')
                <span class="text-[11px] text-gray-500">{{ $autosaveStatus }}</span>
            @endif
            <span x-show="copiedToast !== ''" x-text="copiedToast" x-cloak class="rounded bg-emerald-100 px-2 py-0.5 text-[11px] font-medium text-emerald-800"></span>
        </div>

        {{-- Viewport Switcher --}}
        <div class="flex items-center gap-1 rounded-md border border-gray-200 p-0.5 dark:border-gray-700">
            <button type="button" wire:click="$set('viewport', 'desktop')" class="rounded px-2 py-0.5 text-xs {{ $viewport === 'desktop' ? 'bg-primary-600 text-white' : '' }}">Desktop</button>
            <button type="button" wire:click="$set('viewport', 'tablet')" class="rounded px-2 py-0.5 text-xs {{ $viewport === 'tablet' ? 'bg-primary-600 text-white' : '' }}">Tablet</button>
            <button type="button" wire:click="$set('viewport', 'mobile')" class="rounded px-2 py-0.5 text-xs {{ $viewport === 'mobile' ? 'bg-primary-600 text-white' : '' }}">Mobile</button>
        </div>

        {{-- Actions --}}
        <div class="flex items-center gap-1.5">
            <button type="button" wire:click="undo" @disabled(! $canUndo) title="Undo (Ctrl+Z)" class="rounded border border-gray-200 px-2 py-1 text-xs disabled:opacity-40 dark:border-gray-700">Undo</button>
            <button type="button" wire:click="redo" @disabled(! $canRedo) title="Redo (Ctrl+Shift+Z)" class="rounded border border-gray-200 px-2 py-1 text-xs disabled:opacity-40 dark:border-gray-700">Redo</button>
            <button type="button" @click="toggleFocus()" :class="focusMode ? 'bg-amber-100 text-amber-900 border-amber-300' : 'border-gray-200 dark:border-gray-700'" title="Focus Mode (Ctrl+\)" class="rounded border px-2 py-1 text-xs">Focus</button>
            <button type="button" @click="inspectorOpen = !inspectorOpen" :class="inspectorOpen ? 'bg-primary-600 text-white border-primary-600' : 'border-gray-200 dark:border-gray-700'" class="rounded border px-2 py-1 text-xs">Settings</button>
            @if (! $embedded && $this->draftPreviewUrl)
                <a href="{{ $this->draftPreviewUrl }}" target="_blank" rel="noopener noreferrer" class="rounded border border-gray-200 px-2 py-1 text-xs font-medium dark:border-gray-700">Preview &#8599;</a>
                <button type="button" @click="copyReviewLink('{{ $this->draftPreviewUrl }}')" class="rounded border border-gray-200 px-2 py-1 text-xs dark:border-gray-700" title="Copy 24h Signed Draft Preview Link">Share</button>
            @endif
            @if (! $embedded)
                <x-filament::button size="xs" color="gray" wire:click="saveDraft">Save Draft</x-filament::button>
                <x-filament::button size="xs" wire:click="openPublishChecklist">Publish</x-filament::button>
            @endif
        </div>
    </div>

    {{-- Canvas-First Main Workspace --}}
    <div class="relative flex gap-3" style="min-height: 76vh;">
        {{-- Single Toggleable Left Drawer (Add | Outline) --}}
        <aside
            x-show="leftDrawerOpen"
            x-cloak
            class="w-72 shrink-0 space-y-3 rounded-lg border border-gray-200 bg-white p-3 shadow-sm dark:border-gray-700 dark:bg-gray-900"
        >
            <div class="flex items-center justify-between border-b border-gray-200 pb-2 dark:border-gray-700">
                <div class="flex gap-1 text-xs">
                    <button type="button" @click="leftDrawerTab = 'add'; zoomOut = (addSubTab === 'patterns')" :class="leftDrawerTab === 'add' ? 'bg-primary-600 text-white' : ''" class="rounded px-2 py-1 font-medium">Add</button>
                    <button type="button" @click="leftDrawerTab = 'outline'; zoomOut = false" :class="leftDrawerTab === 'outline' ? 'bg-primary-600 text-white' : ''" class="rounded px-2 py-1 font-medium">Outline</button>
                </div>
                <button type="button" @click="leftDrawerOpen = false; zoomOut = false" class="text-xs text-gray-400 hover:text-gray-700">&times;</button>
            </div>

            {{-- Add Tab --}}
            <div x-show="leftDrawerTab === 'add'" class="space-y-3">
                <div class="flex gap-1 text-[11px]">
                    <button type="button" @click="addSubTab = 'blocks'; zoomOut = false" :class="addSubTab === 'blocks' ? 'bg-gray-900 text-white dark:bg-gray-100 dark:text-gray-900' : 'bg-gray-100 dark:bg-gray-800'" class="rounded px-2 py-0.5 font-medium">Blocks</button>
                    <button type="button" @click="addSubTab = 'patterns'; zoomOut = true" :class="addSubTab === 'patterns' ? 'bg-gray-900 text-white dark:bg-gray-100 dark:text-gray-900' : 'bg-gray-100 dark:bg-gray-800'" class="rounded px-2 py-0.5 font-medium">Patterns</button>
                    <button type="button" @click="addSubTab = 'presets'; zoomOut = false" :class="addSubTab === 'presets' ? 'bg-gray-900 text-white dark:bg-gray-100 dark:text-gray-900' : 'bg-gray-100 dark:bg-gray-800'" class="rounded px-2 py-0.5 font-medium">Presets</button>
                </div>

                {{-- Blocks Sub-Tab --}}
                <div x-show="addSubTab === 'blocks'" class="space-y-3">
                    <input
                        type="search"
                        wire:model.live.debounce.200ms="widgetSearch"
                        placeholder="Search blocks..."
                        class="w-full rounded border-gray-300 text-xs dark:bg-gray-800"
                    />
                    <div class="space-y-3 pr-1.5" style="max-height: 55vh; overflow-y: scroll; scrollbar-width: thin;">
                        @if ($commonWidgets->isNotEmpty())
                            <div>
                                <h4 class="mb-1 text-[10px] font-bold uppercase tracking-wider text-primary-600">Common</h4>
                                <div class="grid grid-cols-2 gap-1.5">
                                    @foreach ($commonWidgets as $widget)
                                        <button
                                            type="button"
                                            draggable="true"
                                            @dragstart="startDrag('widget', '{{ $widget['type'] }}', $event)"
                                            @dragend="endDrag()"
                                            wire:click="addBlock('{{ $widget['type'] }}')"
                                            class="cursor-grab rounded border border-gray-200 p-2 text-left text-xs hover:border-primary-500 active:cursor-grabbing dark:border-gray-700"
                                        >
                                            <div class="truncate font-semibold">{{ $widget['label'] }}</div>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @foreach ($otherWidgetsByCat as $category => $catWidgets)
                            <details @if ($widgetSearch !== '') open @endif class="rounded border border-gray-100 p-1.5 dark:border-gray-800">
                                <summary class="cursor-pointer text-[10px] font-bold uppercase tracking-wider text-gray-500">{{ $category }} ({{ count($catWidgets) }})</summary>
                                <div class="mt-1.5 grid grid-cols-2 gap-1.5">
                                    @foreach ($catWidgets as $widget)
                                        <button
                                            type="button"
                                            draggable="true"
                                            @dragstart="startDrag('widget', '{{ $widget['type'] }}', $event)"
                                            @dragend="endDrag()"
                                            wire:click="addBlock('{{ $widget['type'] }}')"
                                            class="cursor-grab rounded border border-gray-200 p-1.5 text-left text-xs hover:border-primary-500 active:cursor-grabbing dark:border-gray-700"
                                        >
                                            <div class="truncate font-medium">{{ $widget['label'] }}</div>
                                        </button>
                                    @endforeach
                                </div>
                            </details>
                        @endforeach
                    </div>
                </div>

                {{-- Patterns Sub-Tab --}}
                <div x-show="addSubTab === 'patterns'" class="space-y-2 pr-1.5" style="max-height: 55vh; overflow-y: scroll; scrollbar-width: thin;">
                    @foreach ($this->availablePatterns as $pattern)
                        <button
                            type="button"
                            draggable="true"
                            @dragstart="startDrag('pattern', '{{ $pattern['key'] }}', $event)"
                            @dragend="endDrag()"
                            wire:click="insertPattern('{{ $pattern['key'] }}')"
                            class="w-full cursor-grab rounded border border-gray-200 p-2 text-left text-xs hover:border-primary-500 active:cursor-grabbing dark:border-gray-700"
                        >
                            <div class="font-semibold">{{ $pattern['label'] }}</div>
                            @if (! empty($pattern['description']))
                                <div class="text-[11px] text-gray-500">{{ $pattern['description'] }}</div>
                            @endif
                        </button>
                    @endforeach
                </div>

                {{-- Presets Sub-Tab --}}
                <div x-show="addSubTab === 'presets'" class="space-y-1.5 pr-1.5" style="max-height: 55vh; overflow-y: scroll; scrollbar-width: thin;">
                    @forelse ($this->savedPresets as $preset)
                        <button
                            type="button"
                            draggable="true"
                            @dragstart="startDrag('preset', '{{ $preset['id'] }}', $event)"
                            @dragend="endDrag()"
                            wire:click="insertPreset({{ $preset['id'] }})"
                            class="flex w-full cursor-grab items-center justify-between rounded border border-gray-200 px-2 py-1.5 text-left text-xs hover:border-primary-500 active:cursor-grabbing dark:border-gray-700"
                        >
                            <span class="truncate font-medium">{{ $preset['name'] }}</span>
                            <span class="rounded px-1.5 py-0.5 text-[10px] {{ $preset['sync_mode'] === 'linked' ? 'bg-purple-100 text-purple-700' : 'bg-gray-100 text-gray-600' }}">{{ $preset['sync_mode'] }}</span>
                        </button>
                    @empty
                        <p class="text-xs text-gray-500">No saved presets yet.</p>
                    @endforelse
                </div>
            </div>

            {{-- Outline (Navigator) Tab --}}
            <div x-show="leftDrawerTab === 'outline'" class="max-h-[65vh] space-y-1 overflow-y-auto pr-1">
                <ul class="space-y-1" wire:sort="sortBlock">
                    @forelse ($blocks as $index => $block)
                        @php
                            $blockId = (string) ($block['id'] ?? $index);
                            $isLinked = ! empty($block['preset_id']) && ($block['sync_mode'] ?? null) === \App\PageBuilder\Models\BlockPreset::SYNC_LINKED;
                            $isLocked = ! empty($block['locks']['move']) || ! empty($block['locks']['delete']) || ! empty($block['locks']['content_only']);
                        @endphp
                        <li
                            wire:key="nav-block-{{ $blockId }}"
                            wire:sort:item="{{ $blockId }}"
                            class="rounded border px-2 py-1 text-xs {{ $selectedIndex === $index ? 'border-primary-500 bg-primary-600 text-white font-semibold' : 'border-gray-200 text-gray-700 dark:border-gray-700 dark:text-gray-200' }}"
                        >
                            <div class="flex items-center justify-between gap-1">
                                <span wire:sort:handle class="cursor-grab {{ $selectedIndex === $index ? 'text-white/80' : 'text-gray-400' }}" title="Drag to reorder">&#8942;&#8942;</span>
                                <button type="button" wire:click="selectBlock({{ $index }})" @click="inspectorOpen = true" class="flex-1 truncate text-left font-medium">
                                    {{ ucfirst((string) ($block['type'] ?? 'block')) }}
                                    @if ($isLinked)
                                        <span class="ml-1 rounded bg-purple-600 px-1 text-[9px] text-white">Linked</span>
                                    @endif
                                    @if ($isLocked)
                                        <span class="ml-1 rounded bg-amber-500 px-1 text-[9px] text-gray-950">Locked</span>
                                    @endif
                                </button>
                                <button type="button" wire:click="deleteBlock({{ $index }})" class="{{ $selectedIndex === $index ? 'text-white hover:text-red-200' : 'text-danger-600' }}" title="Delete">&times;</button>
                            </div>
                        </li>
                    @empty
                        <li class="text-xs text-gray-400">No blocks yet.</li>
                    @endforelse
                </ul>
            </div>
        </aside>

        {{-- Center Live Canvas (80-100% width by default) --}}
        <main
            class="min-w-0 flex-1 overflow-auto rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-950"
            @click.self="inspectorOpen = false; openMenuId = null"
            @dragover.prevent
            @drop.prevent="if (dragging) handleDrop({{ $blockCount }})"
        >
            <div
                class="mx-auto rounded-lg border border-gray-200 bg-white p-5 shadow-sm transition-all dark:border-gray-800 dark:bg-gray-900"
                style="max-width: {{ $this->viewportWidth() }};"
                :style="zoomOut ? 'transform: scale(0.75); transform-origin: top center;' : ''"
            >
                {{-- Inline Page Title (hidden when embedded in PageForm) --}}
                @if (! $embedded)
                    <div class="mb-4 border-b border-gray-100 pb-3 dark:border-gray-800">
                        <input
                            type="text"
                            wire:model.blur="pageTitle"
                            placeholder="Add title"
                            class="w-full border-0 bg-transparent p-0 text-3xl font-bold tracking-tight focus:ring-0 dark:text-white"
                        />
                    </div>
                @endif

                {{-- Empty Canvas Starter Cards --}}
                @if ($blockCount === 0)
                    <div
                        class="rounded-xl border-2 border-dashed border-gray-300 p-8 text-center dark:border-gray-700"
                        @dragover.prevent="dropIndex = 0"
                        @dragleave="dropIndex = null"
                        @drop.prevent="handleDrop(0)"
                    >
                        <h3 class="text-base font-semibold">Start building your page</h3>
                        <p class="mt-1 text-xs text-gray-500">Pick a starter pattern below, drag a block from + Add, or press Ctrl+K.</p>
                        <div class="mt-4 grid gap-2 sm:grid-cols-3">
                            @foreach (array_slice($this->availablePatterns, 0, 3) as $starter)
                                <button
                                    type="button"
                                    wire:click="insertPattern('{{ $starter['key'] }}')"
                                    class="rounded-lg border border-gray-200 bg-white p-3 text-left text-xs shadow-sm hover:border-primary-500 dark:border-gray-700 dark:bg-gray-800"
                                >
                                    <div class="font-semibold">{{ $starter['label'] }}</div>
                                    <div class="mt-0.5 text-[11px] text-gray-500">{{ $starter['description'] ?? '' }}</div>
                                </button>
                            @endforeach
                        </div>
                        <div class="mt-4 flex justify-center gap-2">
                            <button type="button" @click="openAdd('blocks')" class="rounded bg-primary-600 px-3 py-1.5 text-xs font-medium text-white">+ Add First Block</button>
                            <button type="button" @click="pasteBlockFromClipboard(0)" class="rounded border border-gray-300 px-3 py-1.5 text-xs">Paste Block</button>
                        </div>
                    </div>
                @endif

                {{-- Canvas Blocks --}}
                <div class="space-y-3" wire:sort="sortBlock">
                    @foreach ($blocks as $index => $block)
                        @php
                            $blockId = (string) ($block['id'] ?? $index);
                            $bType = (string) ($block['type'] ?? 'block');
                            $bLinked = ! empty($block['preset_id']) && ($block['sync_mode'] ?? null) === \App\PageBuilder\Models\BlockPreset::SYNC_LINKED;
                            $bLocked = ! empty($block['locks']['move']) || ! empty($block['locks']['delete']) || ! empty($block['locks']['content_only']);
                            $missingAlt = $bType === 'image' && trim((string) data_get($block, 'data.alt', '')) === '';
                            $emptyImage = $bType === 'image' && trim((string) data_get($block, 'data.media_url', '')) === '';
                            $customActions = $this->blockActionsFor($bType);
                        @endphp

                        {{-- Drop zone before block --}}
                        <div
                            x-show="dragging !== null"
                            x-cloak
                            @dragover.prevent.stop="dropIndex = {{ $index }}"
                            @dragleave="dropIndex = null"
                            @drop.prevent.stop="handleDrop({{ $index }})"
                            :style="dropIndex === {{ $index }} ? 'min-height: 40px; border-color: #f59e0b; background: rgba(245,158,11,0.12);' : 'min-height: 20px; border-color: rgba(156,163,175,0.4);'"
                            class="flex items-center justify-center rounded border-2 border-dashed text-[11px] font-medium text-amber-500 transition-all"
                        >
                            <span x-show="dropIndex === {{ $index }}">Drop here to insert</span>
                        </div>

                        <div
                            wire:key="canvas-block-{{ $blockId }}"
                            wire:sort:item="{{ $blockId }}"
                            wire:click="selectBlock({{ $index }})"
                            @click="inspectorOpen = true"
                            @dragover.prevent="if (dragging) dropIndex = {{ $index + 1 }}"
                            @drop.prevent.stop="if (dragging) handleDrop({{ $index + 1 }})"
                            class="group relative cursor-pointer rounded-lg border p-3 transition {{ $selectedIndex === $index ? ($bLinked ? 'border-purple-500 ring-2 ring-purple-300' : 'border-primary-500 ring-2 ring-primary-200') : 'border-gray-200 hover:border-gray-400 dark:border-gray-700' }}"
                        >
                            {{-- Deduplicated Block Header Bar --}}
                            <div class="mb-2 flex items-center justify-between text-[11px] text-gray-500">
                                <div class="flex items-center gap-1.5">
                                    <span wire:sort:handle @click.stop class="cursor-grab text-gray-400" title="Drag to reorder">&#8942;&#8942;</span>
                                    <span class="font-semibold uppercase tracking-wide">{{ $bType }}</span>
                                    @if ($bLinked)
                                        <span class="rounded bg-purple-100 px-1.5 py-0.5 text-[10px] font-medium text-purple-700">Linked Preset</span>
                                    @endif
                                    @if ($bLocked)
                                        <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-medium text-amber-800">Locked</span>
                                    @endif
                                    @if ($missingAlt)
                                        <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-medium text-amber-800" title="Add alt text in Inspector for accessibility">Missing alt</span>
                                    @endif
                                </div>

                                <div class="relative flex items-center gap-1" @click.stop>
                                    <button type="button" wire:click="moveBlock({{ $index }}, {{ max(0, $index - 1) }})" class="rounded border px-1.5 py-0.5 hover:bg-gray-100 dark:hover:bg-gray-800" title="Move Up">&uarr;</button>
                                    <button type="button" wire:click="moveBlock({{ $index }}, {{ min($blockCount - 1, $index + 1) }})" class="rounded border px-1.5 py-0.5 hover:bg-gray-100 dark:hover:bg-gray-800" title="Move Down">&darr;</button>
                                    <button type="button" @click="openMenuId = openMenuId === '{{ $blockId }}' ? null : '{{ $blockId }}'" class="rounded border px-1.5 py-0.5 font-bold hover:bg-gray-100 dark:hover:bg-gray-800" title="More actions">&hellip;</button>

                                    {{-- Overflow Menu --}}
                                    <div
                                        x-show="openMenuId === '{{ $blockId }}'"
                                        x-cloak
                                        @click.outside="openMenuId = null"
                                        class="absolute right-0 top-7 z-30 w-44 rounded-md border border-gray-200 bg-white py-1 text-xs shadow-lg dark:border-gray-700 dark:bg-gray-800"
                                    >
                                        <button type="button" wire:click="duplicateBlock({{ $index }})" @click="openMenuId = null" class="block w-full px-3 py-1.5 text-left hover:bg-gray-100 dark:hover:bg-gray-700">Duplicate</button>
                                        <button type="button" @click="copyBlockToClipboard(@js($block)); openMenuId = null" class="block w-full px-3 py-1.5 text-left hover:bg-gray-100 dark:hover:bg-gray-700">Copy Block</button>
                                        <button type="button" @click="pasteBlockFromClipboard({{ $index + 1 }}); openMenuId = null" class="block w-full px-3 py-1.5 text-left hover:bg-gray-100 dark:hover:bg-gray-700">Paste Below</button>
                                        <button type="button" @click="copyStyleToClipboard(@js($block['data']['style'] ?? [])); openMenuId = null" class="block w-full px-3 py-1.5 text-left hover:bg-gray-100 dark:hover:bg-gray-700">Copy Style</button>
                                        <button type="button" @click="pasteStyleFromClipboard({{ $index }}); openMenuId = null" class="block w-full px-3 py-1.5 text-left hover:bg-gray-100 dark:hover:bg-gray-700">Paste Style</button>
                                        <button type="button" wire:click="saveBlockAsPreset({{ $index }})" @click="openMenuId = null" class="block w-full px-3 py-1.5 text-left hover:bg-gray-100 dark:hover:bg-gray-700">Save as Preset</button>
                                        @foreach ($customActions as $act)
                                            <button type="button" wire:click="{{ $act['action'] }}({{ $index }})" @click="openMenuId = null" class="block w-full px-3 py-1.5 text-left hover:bg-gray-100 dark:hover:bg-gray-700">{{ $act['label'] }}</button>
                                        @endforeach
                                        <hr class="my-1 border-gray-200 dark:border-gray-700">
                                        <button type="button" wire:click="deleteBlock({{ $index }})" @click="openMenuId = null" class="block w-full px-3 py-1.5 text-left text-danger-600 hover:bg-danger-50 dark:hover:bg-danger-950/30">Delete</button>
                                    </div>
                                </div>
                            </div>

                            {{-- Empty Image Interactive Dropzone --}}
                            @if ($emptyImage)
                                <div class="rounded-lg border-2 border-dashed border-gray-300 p-6 text-center dark:border-gray-600" @click.stop>
                                    <p class="text-xs font-medium text-gray-600 dark:text-gray-300">Drop or upload an image, or pick from Media Library</p>
                                    <div class="mt-3 flex flex-wrap items-center justify-center gap-2">
                                        <label class="cursor-pointer rounded bg-primary-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-primary-500">
                                            Upload Image
                                            <input type="file" accept="image/*" wire:model="inlineUpload" wire:change="uploadInlineImage({{ $index }}, 'media_url')" style="display: none;" />
                                        </label>
                                        <button type="button" wire:click="selectBlock({{ $index }}); openMediaModal('media_url')" class="rounded border border-gray-400 px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-100 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800">Media Library</button>
                                    </div>
                                </div>
                            @elseif ($bType === 'heading')
                                @php
                                    $hLevel = in_array(data_get($block, 'data.level', 'h2'), ['h1', 'h2', 'h3', 'h4'], true) ? data_get($block, 'data.level', 'h2') : 'h2';
                                @endphp
                                <div
                                    contenteditable="true"
                                    @click.stop
                                    @mousedown.stop
                                    @blur="$wire.updateBlockField({{ $index }}, 'heading', $el.innerText)"
                                    class="cursor-text rounded px-1 py-0.5 font-bold outline-none focus:ring-1 focus:ring-primary-400 {{ $hLevel === 'h1' ? 'text-3xl' : ($hLevel === 'h2' ? 'text-2xl' : 'text-xl') }}"
                                    style="text-align: {{ data_get($block, 'data.style.alignment', 'left') }}; color: {{ data_get($block, 'data.style.text_color', 'inherit') }};"
                                >{{ data_get($block, 'data.heading', 'New Heading') }}</div>
                            @elseif ($bType === 'text')
                                <div class="space-y-1.5" style="text-align: {{ data_get($block, 'data.style.alignment', 'left') }}; color: {{ data_get($block, 'data.style.text_color', 'inherit') }};">
                                    @if (filled(data_get($block, 'data.heading')))
                                        <div
                                            contenteditable="true"
                                            @click.stop
                                            @mousedown.stop
                                            @blur="$wire.updateBlockField({{ $index }}, 'heading', $el.innerText)"
                                            class="cursor-text rounded px-1 text-lg font-semibold outline-none focus:ring-1 focus:ring-primary-400"
                                        >{{ data_get($block, 'data.heading') }}</div>
                                    @endif
                                    <div
                                        contenteditable="true"
                                        @click.stop
                                        @mousedown.stop
                                        @blur="$wire.updateBlockField({{ $index }}, 'body', $el.innerHTML)"
                                        class="prose prose-sm max-w-none cursor-text rounded px-1 py-0.5 outline-none focus:ring-1 focus:ring-primary-400 dark:prose-invert"
                                    >{!! \App\Filament\Pages\VisualPageBuilder::sanitizeRichText(data_get($block, 'data.body', 'Click to edit text...')) !!}</div>
                                </div>
                            @elseif ($bType === 'hero')
                                <div class="space-y-2 rounded-lg p-4" style="background-color: {{ data_get($block, 'data.style.bg_color', 'transparent') }}; color: {{ data_get($block, 'data.style.text_color', 'inherit') }}; text-align: {{ data_get($block, 'data.style.alignment', 'left') }};">
                                    <div
                                        contenteditable="true"
                                        @click.stop
                                        @mousedown.stop
                                        @blur="$wire.updateBlockField({{ $index }}, 'eyebrow', $el.innerText)"
                                        class="cursor-text rounded px-1 text-xs font-semibold uppercase tracking-wider text-primary-600 outline-none focus:ring-1 focus:ring-primary-400"
                                    >{{ data_get($block, 'data.eyebrow', 'Eyebrow') }}</div>
                                    <div
                                        contenteditable="true"
                                        @click.stop
                                        @mousedown.stop
                                        @blur="$wire.updateBlockField({{ $index }}, 'heading', $el.innerText)"
                                        class="cursor-text rounded px-1 text-3xl font-bold outline-none focus:ring-1 focus:ring-primary-400"
                                    >{{ data_get($block, 'data.heading', 'Hero Heading') }}</div>
                                    <div
                                        contenteditable="true"
                                        @click.stop
                                        @mousedown.stop
                                        @blur="$wire.updateBlockField({{ $index }}, 'subheading', $el.innerText)"
                                        class="cursor-text rounded px-1 text-sm text-gray-600 outline-none focus:ring-1 focus:ring-primary-400 dark:text-gray-300"
                                    >{{ data_get($block, 'data.subheading', 'Click to edit subheading...') }}</div>
                                </div>
                            @elseif ($bType === 'quote')
                                <blockquote class="space-y-1 border-l-4 border-primary-500 pl-4 italic">
                                    <div
                                        contenteditable="true"
                                        @click.stop
                                        @mousedown.stop
                                        @blur="$wire.updateBlockField({{ $index }}, 'quote', $el.innerText)"
                                        class="cursor-text rounded px-1 outline-none focus:ring-1 focus:ring-primary-400"
                                    >{{ data_get($block, 'data.quote', 'Click to edit quote...') }}</div>
                                    <footer
                                        contenteditable="true"
                                        @click.stop
                                        @mousedown.stop
                                        @blur="$wire.updateBlockField({{ $index }}, 'citation', $el.innerText)"
                                        class="cursor-text rounded px-1 text-xs not-italic text-gray-500 outline-none focus:ring-1 focus:ring-primary-400"
                                    >{{ data_get($block, 'data.citation', 'Citation') }}</footer>
                                </blockquote>
                            @elseif ($bType === 'cta')
                                <div class="space-y-2 rounded-lg border border-gray-200 p-4 dark:border-gray-700" style="text-align: {{ data_get($block, 'data.style.alignment', 'center') }};">
                                    <div
                                        contenteditable="true"
                                        @click.stop
                                        @mousedown.stop
                                        @blur="$wire.updateBlockField({{ $index }}, 'heading', $el.innerText)"
                                        class="cursor-text rounded px-1 text-xl font-bold outline-none focus:ring-1 focus:ring-primary-400"
                                    >{{ data_get($block, 'data.heading', 'Call to Action') }}</div>
                                    <div
                                        contenteditable="true"
                                        @click.stop
                                        @mousedown.stop
                                        @blur="$wire.updateBlockField({{ $index }}, 'description', $el.innerText)"
                                        class="cursor-text rounded px-1 text-sm text-gray-600 outline-none focus:ring-1 focus:ring-primary-400 dark:text-gray-300"
                                    >{{ data_get($block, 'data.description', 'Click to edit description...') }}</div>
                                    <span
                                        contenteditable="true"
                                        @click.stop
                                        @mousedown.stop
                                        @blur="$wire.updateBlockField({{ $index }}, 'button_label', $el.innerText)"
                                        class="inline-block cursor-text rounded bg-primary-600 px-4 py-1.5 text-xs font-semibold text-white outline-none focus:ring-2 focus:ring-primary-400"
                                    >{{ data_get($block, 'data.button_label', 'Get Started') }}</span>
                                </div>
                            @else
                                {{-- Rendered Block Preview --}}
                                <div class="cms-canvas-preview">
                                    {!! $this->renderSingleBlock($index) !!}
                                </div>
                            @endif
                        </div>
                    @endforeach

                    {{-- Trailing drop zone --}}
                    @if ($blockCount > 0)
                        <div
                            x-show="dragging !== null"
                            x-cloak
                            @dragover.prevent.stop="dropIndex = {{ $blockCount }}"
                            @dragleave="dropIndex = null"
                            @drop.prevent.stop="handleDrop({{ $blockCount }})"
                            :style="dropIndex === {{ $blockCount }} ? 'min-height: 48px; border-color: #f59e0b; background: rgba(245,158,11,0.12);' : 'min-height: 32px; border-color: rgba(156,163,175,0.4);'"
                            class="flex items-center justify-center rounded border-2 border-dashed text-xs font-medium text-amber-500 transition-all"
                        >
                            Drop here to append to page
                        </div>
                    @endif
                </div>
            </div>
        </main>

        {{-- Collapsible Right Inspector (Page | Block) --}}
        <aside
            x-show="inspectorOpen"
            x-cloak
            class="w-80 shrink-0 space-y-3 rounded-lg border border-gray-200 bg-white p-3 shadow-sm dark:border-gray-700 dark:bg-gray-900"
        >
            <div class="flex items-center justify-between border-b border-gray-200 pb-2 dark:border-gray-700">
                <div class="flex gap-1 text-xs">
                    @if (! $embedded)
                        <button type="button" wire:click="$set('sidebarTab', 'page')" class="rounded px-2 py-1 font-medium {{ $sidebarTab === 'page' ? 'bg-primary-600 text-white' : '' }}">Page</button>
                    @endif
                    <button type="button" wire:click="$set('sidebarTab', 'block')" class="rounded px-2 py-1 font-medium {{ $sidebarTab === 'block' || $embedded ? 'bg-primary-600 text-white' : '' }}">Block</button>
                </div>
                <button type="button" @click="inspectorOpen = false" class="text-xs text-gray-400 hover:text-gray-700">&times;</button>
            </div>

            {{-- Page Settings Tab (standalone only) --}}
            @if (! $embedded && $sidebarTab === 'page')
                <div class="max-h-[65vh] space-y-3 overflow-y-auto pr-1 text-xs">
                    <div>
                        <label class="font-medium">Slug</label>
                        <input type="text" wire:model.blur="pageSlug" class="mt-1 w-full rounded border-gray-300 text-xs dark:bg-gray-800" />
                    </div>
                    <div>
                        <label class="font-medium">Status</label>
                        <select wire:model.live="pageStatus" class="mt-1 w-full rounded border-gray-300 text-xs dark:bg-gray-800">
                            <option value="draft">Draft</option>
                            <option value="published">Published</option>
                            <option value="scheduled">Scheduled</option>
                        </select>
                    </div>
                    <div>
                        <label class="font-medium">SEO Meta Title</label>
                        <input type="text" wire:model.blur="metaTitle" class="mt-1 w-full rounded border-gray-300 text-xs dark:bg-gray-800" />
                    </div>
                    <div>
                        <label class="font-medium">SEO Meta Description</label>
                        <textarea rows="3" wire:model.blur="metaDescription" class="mt-1 w-full rounded border-gray-300 text-xs dark:bg-gray-800"></textarea>
                    </div>
                    @if (count($this->revisions) > 0)
                        <div class="border-t border-gray-200 pt-2 dark:border-gray-700">
                            <h4 class="mb-1.5 font-semibold">Revisions</h4>
                            <div class="space-y-1">
                                @foreach ($this->revisions as $rev)
                                    <div class="flex items-center justify-between rounded border border-gray-200 px-2 py-1 dark:border-gray-700">
                                        <span>v{{ $rev['version'] }} &middot; {{ $rev['created_at'] }}</span>
                                        <button type="button" wire:click="restoreRevision({{ $rev['id'] }})" class="text-primary-600 hover:underline">Restore</button>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @elseif ($hasSelected)
                {{-- Block Inspector Sub-Tabs --}}
                <div class="flex gap-1 text-[11px]">
                    <button type="button" wire:click="$set('inspectorTab', 'content')" class="rounded px-2 py-0.5 {{ $inspectorTab === 'content' ? 'bg-gray-900 text-white dark:bg-gray-100 dark:text-gray-900' : 'bg-gray-100 dark:bg-gray-800' }}">Content</button>
                    <button type="button" wire:click="$set('inspectorTab', 'style')" class="rounded px-2 py-0.5 {{ $inspectorTab === 'style' ? 'bg-gray-900 text-white dark:bg-gray-100 dark:text-gray-900' : 'bg-gray-100 dark:bg-gray-800' }}">Style</button>
                    <button type="button" wire:click="$set('inspectorTab', 'advanced')" class="rounded px-2 py-0.5 {{ $inspectorTab === 'advanced' ? 'bg-gray-900 text-white dark:bg-gray-100 dark:text-gray-900' : 'bg-gray-100 dark:bg-gray-800' }}">Advanced</button>
                </div>

                @if ($isLinkedPreset)
                    <div class="rounded border border-purple-300 bg-purple-50 p-2 text-[11px] text-purple-800 dark:border-purple-700 dark:bg-purple-950/30 dark:text-purple-200">
                        <strong>Linked Preset:</strong> Edits sync globally.
                        <button type="button" wire:click="detachPreset({{ $selectedIndex }})" class="ml-1 underline">Detach</button>
                    </div>
                @endif

                <div class="max-h-[60vh] space-y-3 overflow-y-auto pr-1 text-xs">
                    {{-- Content Tab --}}
                    @if ($inspectorTab === 'content')
                        @foreach ($this->selectedInspectorFields as $field)
                            @php
                                $fName = $field['name'];
                                $fType = $field['type'] ?? 'text';
                                $fLabel = $field['label'] ?? ucfirst($fName);
                                $wirePath = "blocks.{$selectedIndex}.data.{$fName}";
                            @endphp
                            <div>
                                <label class="font-medium">{{ $fLabel }}</label>
                                @if ($fType === 'textarea' || $fType === 'richtext')
                                    <textarea rows="3" wire:model.blur="{{ $wirePath }}" wire:change="commitInspectorChange" class="mt-1 w-full rounded border-gray-300 text-xs dark:bg-gray-800"></textarea>
                                @elseif ($fType === 'select')
                                    <select wire:model.live="{{ $wirePath }}" wire:change="commitInspectorChange" class="mt-1 w-full rounded border-gray-300 text-xs dark:bg-gray-800">
                                        @foreach (($field['options'] ?? []) as $optVal => $optLbl)
                                            <option value="{{ $optVal }}">{{ $optLbl }}</option>
                                        @endforeach
                                    </select>
                                @elseif ($fType === 'media')
                                    <div class="mt-1 flex gap-1">
                                        <input type="text" wire:model.blur="{{ $wirePath }}" wire:change="commitInspectorChange" class="w-full rounded border-gray-300 text-xs dark:bg-gray-800" />
                                        <button type="button" wire:click="openMediaModal('{{ $fName }}')" class="shrink-0 rounded border px-2 py-1 text-xs">Pick</button>
                                    </div>
                                @elseif ($fType === 'toggle')
                                    <label class="mt-1 flex items-center gap-2">
                                        <input type="checkbox" wire:model.live="{{ $wirePath }}" wire:change="commitInspectorChange" class="rounded border-gray-300" />
                                        <span>Enabled</span>
                                    </label>
                                @else
                                    <input type="{{ $fType === 'number' ? 'number' : 'text' }}" wire:model.blur="{{ $wirePath }}" wire:change="commitInspectorChange" class="mt-1 w-full rounded border-gray-300 text-xs dark:bg-gray-800" />
                                @endif
                            </div>
                        @endforeach
                    @endif

                    {{-- Style Tab (Visual Pills + BrandKit Swatches) --}}
                    @if ($inspectorTab === 'style')
                        <div>
                            <label class="font-medium">Alignment</label>
                            <div class="mt-1 grid grid-cols-3 gap-1">
                                @foreach (['left' => 'Left', 'center' => 'Center', 'right' => 'Right'] as $alVal => $alLbl)
                                    <button type="button" wire:click="$set('blocks.{{ $selectedIndex }}.data.style.alignment', '{{ $alVal }}'); commitInspectorChange()" class="rounded border py-1 text-center {{ data_get($selectedBlock, 'data.style.alignment', 'left') === $alVal ? 'border-primary-600 bg-primary-600 font-semibold text-white' : 'border-gray-200 dark:border-gray-700' }}">{{ $alLbl }}</button>
                                @endforeach
                            </div>
                        </div>
                        <div>
                            <label class="font-medium">Padding</label>
                            <div class="mt-1 grid grid-cols-4 gap-1">
                                @foreach (['0' => 'None', '0.75rem' => 'S', '1.5rem' => 'M', '3rem' => 'L'] as $pVal => $pLbl)
                                    <button type="button" wire:click="$set('blocks.{{ $selectedIndex }}.data.style.padding', '{{ $pVal }}'); commitInspectorChange()" class="rounded border py-1 text-center {{ data_get($selectedBlock, 'data.style.padding', '1rem') === $pVal ? 'border-primary-600 bg-primary-600 font-semibold text-white' : 'border-gray-200 dark:border-gray-700' }}">{{ $pLbl }}</button>
                                @endforeach
                            </div>
                        </div>
                        <div>
                            <label class="font-medium">Background Color</label>
                            <div class="mt-1 flex flex-wrap gap-1.5">
                                @foreach ($brandSwatches as $swatchLabel => $swatchHex)
                                    <button type="button" title="{{ $swatchLabel }} ({{ $swatchHex }})" wire:click="$set('blocks.{{ $selectedIndex }}.data.style.bg_color', '{{ $swatchHex }}'); commitInspectorChange()" class="h-5 w-5 rounded-full border border-gray-300" style="background-color: {{ $swatchHex }};"></button>
                                @endforeach
                            </div>
                            <input type="text" wire:model.blur="blocks.{{ $selectedIndex }}.data.style.bg_color" wire:change="commitInspectorChange" placeholder="#ffffff" class="mt-1.5 w-full rounded border-gray-300 text-xs dark:bg-gray-800" />
                        </div>
                        <div>
                            <label class="font-medium">Text Color</label>
                            <div class="mt-1 flex flex-wrap gap-1.5">
                                @foreach ($brandSwatches as $swatchLabel => $swatchHex)
                                    <button type="button" title="{{ $swatchLabel }} ({{ $swatchHex }})" wire:click="$set('blocks.{{ $selectedIndex }}.data.style.text_color', '{{ $swatchHex }}'); commitInspectorChange()" class="h-5 w-5 rounded-full border border-gray-300" style="background-color: {{ $swatchHex }};"></button>
                                @endforeach
                            </div>
                            <input type="text" wire:model.blur="blocks.{{ $selectedIndex }}.data.style.text_color" wire:change="commitInspectorChange" placeholder="#0f172a" class="mt-1.5 w-full rounded border-gray-300 text-xs dark:bg-gray-800" />
                        </div>
                    @endif

                    {{-- Advanced Tab (Anchor + Motion + Locks) --}}
                    @if ($inspectorTab === 'advanced')
                        <div>
                            <label class="font-medium">HTML Anchor (id)</label>
                            <input type="text" wire:model.blur="blocks.{{ $selectedIndex }}.anchor" wire:change="commitInspectorChange" placeholder="e.g. pricing-section" class="mt-1 w-full rounded border-gray-300 text-xs dark:bg-gray-800" />
                            <p class="mt-0.5 text-[10px] text-gray-500">Link directly to this section with #pricing-section.</p>
                        </div>
                        <div>
                            <label class="font-medium">Entrance Motion</label>
                            <div class="mt-1 grid grid-cols-3 gap-1">
                                @foreach (['none' => 'None', 'fade_in' => 'Fade', 'fade_up' => 'Fade Up'] as $mVal => $mLbl)
                                    <button type="button" wire:click="$set('blocks.{{ $selectedIndex }}.data.motion', '{{ $mVal }}'); commitInspectorChange()" class="rounded border py-1 text-center {{ data_get($selectedBlock, 'data.motion', 'none') === $mVal ? 'border-primary-600 bg-primary-600 font-semibold text-white' : 'border-gray-200 dark:border-gray-700' }}">{{ $mLbl }}</button>
                                @endforeach
                            </div>
                        </div>
                        @if ($canLock)
                            <div class="border-t border-gray-200 pt-2 dark:border-gray-700">
                                <h4 class="mb-1.5 font-semibold">Client Guardrails (Admin Only)</h4>
                                <div class="space-y-1">
                                    <label class="flex items-center gap-2">
                                        <input type="checkbox" wire:click="toggleBlockLock({{ $selectedIndex }}, 'move')" @checked(! empty($selectedBlock['locks']['move'])) class="rounded border-gray-300" />
                                        <span>Prevent Moving</span>
                                    </label>
                                    <label class="flex items-center gap-2">
                                        <input type="checkbox" wire:click="toggleBlockLock({{ $selectedIndex }}, 'delete')" @checked(! empty($selectedBlock['locks']['delete'])) class="rounded border-gray-300" />
                                        <span>Prevent Deletion</span>
                                    </label>
                                    <label class="flex items-center gap-2">
                                        <input type="checkbox" wire:click="toggleBlockLock({{ $selectedIndex }}, 'content_only')" @checked(! empty($selectedBlock['locks']['content_only'])) class="rounded border-gray-300" />
                                        <span>Lock Styles (Content Only)</span>
                                    </label>
                                </div>
                            </div>
                        @endif
                    @endif
                </div>
            @else
                <p class="text-xs text-gray-500">Select a block on the canvas to edit its settings.</p>
            @endif
        </aside>
    </div>

    {{-- Command Palette Modal (Ctrl+K) --}}
    <div x-show="commandPaletteOpen" x-cloak class="fixed inset-0 z-50 flex items-start justify-center bg-black/50 pt-20" @click.self="commandPaletteOpen = false">
        <div class="w-full max-w-md rounded-xl border border-gray-200 bg-white p-3 shadow-xl dark:border-gray-700 dark:bg-gray-900">
            <input type="text" x-model="commandSearch" placeholder="Jump to block, pattern, or action..." class="w-full rounded border-gray-300 text-sm dark:bg-gray-800" autofocus />
            <div class="mt-2 max-h-64 space-y-1 overflow-y-auto text-xs">
                @foreach ($widgetList as $widget)
                    <button
                        type="button"
                        x-show="commandSearch === '' || '{{ strtolower($widget['label'].' '.$widget['type']) }}'.includes(commandSearch.toLowerCase())"
                        wire:click="addBlock('{{ $widget['type'] }}')"
                        @click="commandPaletteOpen = false; commandSearch = ''"
                        class="flex w-full items-center justify-between rounded px-2 py-1.5 text-left hover:bg-gray-100 dark:hover:bg-gray-800"
                    >
                        <span>Add {{ $widget['label'] }}</span>
                        <span class="text-[10px] text-gray-400">{{ $widget['category'] }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Pre-Publish Health Checklist Drawer --}}
    @if ($healthDrawerOpen)
        <div class="fixed inset-0 z-50 flex justify-end bg-black/50">
            <div class="flex h-full w-full max-w-md flex-col justify-between bg-white p-5 shadow-xl dark:bg-gray-900">
                <div>
                    <div class="flex items-center justify-between border-b border-gray-200 pb-3 dark:border-gray-700">
                        <h3 class="text-base font-bold">Pre-Publish Health Check</h3>
                        <button type="button" wire:click="closePublishChecklist" class="text-gray-400 hover:text-gray-700">&times;</button>
                    </div>
                    <div class="mt-4 space-y-2 text-xs">
                        @forelse ($healthIssues as $issue)
                            <div class="rounded border p-2.5 {{ ($issue['level'] ?? 'warning') === 'error' ? 'border-danger-300 bg-danger-50 text-danger-800' : 'border-amber-300 bg-amber-50 text-amber-900' }}">
                                <div class="font-semibold uppercase">{{ $issue['level'] ?? 'warning' }}</div>
                                <div>{{ $issue['message'] }}</div>
                            </div>
                        @empty
                            <div class="rounded border border-emerald-300 bg-emerald-50 p-3 text-emerald-800">
                                All SEO &amp; accessibility checks passed! Ready to publish.
                            </div>
                        @endforelse
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-gray-200 pt-3 dark:border-gray-700">
                    <x-filament::button size="sm" color="gray" wire:click="closePublishChecklist">Cancel</x-filament::button>
                    <x-filament::button size="sm" wire:click="confirmPublish">Publish Anyway</x-filament::button>
                </div>
            </div>
        </div>
    @endif

    {{-- Media Library Modal --}}
    @if ($mediaModalOpen)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-lg rounded-xl border border-gray-200 bg-white p-4 shadow-xl dark:border-gray-700 dark:bg-gray-900">
                <div class="flex items-center justify-between border-b pb-2 dark:border-gray-700">
                    <h3 class="text-sm font-semibold">Select Media</h3>
                    <button type="button" wire:click="closeMediaModal" class="text-gray-400">&times;</button>
                </div>
                <input type="search" wire:model.live.debounce.200ms="mediaSearch" placeholder="Search media..." class="mt-2 w-full rounded border-gray-300 text-xs dark:bg-gray-800" />
                <div class="mt-3 grid max-h-64 grid-cols-3 gap-2 overflow-y-auto">
                    @foreach ($this->availableMedia as $media)
                        <button type="button" wire:click="selectMedia('{{ $mediaTargetField }}', {{ $media['id'] }}); closeMediaModal()" class="rounded border p-1.5 text-left text-xs hover:border-primary-500 dark:border-gray-700">
                            <img src="{{ $media['url'] }}" alt="{{ $media['filename'] }}" class="h-16 w-full rounded object-cover" />
                            <div class="mt-1 truncate">{{ $media['filename'] }}</div>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
    @endif
</div>
