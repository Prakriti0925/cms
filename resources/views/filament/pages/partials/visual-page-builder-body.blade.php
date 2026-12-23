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
        activeViewport: '{{ $viewport }}',
        leftDrawerOpen: false,
        leftDrawerTab: 'add',
        addSubTab: 'blocks',
        inspectorOpen: false,
        focusMode: false,
        zoomOut: false,
        commandPaletteOpen: false,
        commandSearch: '',
        libraryModalOpen: false,
        libraryTab: 'blocks',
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
            <button type="button" @click="leftDrawerOpen && leftDrawerTab === 'outline' ? leftDrawerOpen = false : openOutline()" :class="leftDrawerOpen && leftDrawerTab === 'outline' ? 'bg-primary-600 text-white border-primary-600' : 'border-gray-200 dark:border-gray-700'" class="rounded border px-2 py-1 text-xs">Outline ({{ $blockCount }})</button>
            <span class="hidden text-xs font-semibold sm:inline-block">{{ $pageTitle ?: ($record?->title ?? 'Untitled Page') }}</span>
            <span class="rounded bg-gray-100 px-2 py-0.5 text-[11px] dark:bg-gray-800">{{ $pageStatus }}</span>
            @if ($autosaveStatus !== '')
                <span class="text-[11px] text-gray-500">{{ $autosaveStatus }}</span>
            @endif
            <span x-show="copiedToast !== ''" x-text="copiedToast" x-cloak class="rounded bg-emerald-100 px-2 py-0.5 text-[11px] font-medium text-emerald-800"></span>
        </div>

        {{-- Viewport Switcher + In-Builder Edit | Preview Toggle --}}
        <div class="flex items-center gap-2">
            <div class="flex items-center gap-1 rounded-md border border-gray-200 p-0.5 dark:border-gray-700">
                <button
                    type="button"
                    wire:click="$set('viewport', 'desktop')"
                    @click="activeViewport = 'desktop'"
                    title="Desktop (1440px)"
                    aria-label="Desktop viewport"
                    :class="activeViewport === 'desktop' ? 'bg-primary-600 text-white' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800'"
                    class="inline-flex items-center gap-1 rounded px-2 py-1 text-xs font-medium"
                >
                    <svg width="15" height="15" style="width: 15px; height: 15px; flex-shrink: 0;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                </button>
                <button
                    type="button"
                    wire:click="$set('viewport', 'tablet')"
                    @click="activeViewport = 'tablet'"
                    title="Tablet (768px)"
                    aria-label="Tablet viewport"
                    :class="activeViewport === 'tablet' ? 'bg-primary-600 text-white' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800'"
                    class="inline-flex items-center gap-1 rounded px-2 py-1 text-xs font-medium"
                >
                    <svg width="15" height="15" style="width: 15px; height: 15px; flex-shrink: 0;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><line x1="18" y1="12" x2="18.01" y2="12"/></svg>
                </button>
                <button
                    type="button"
                    wire:click="$set('viewport', 'mobile')"
                    @click="activeViewport = 'mobile'"
                    title="Mobile (390px)"
                    aria-label="Mobile viewport"
                    :class="activeViewport === 'mobile' ? 'bg-primary-600 text-white' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800'"
                    class="inline-flex items-center gap-1 rounded px-2 py-1 text-xs font-medium"
                >
                    <svg width="15" height="15" style="width: 15px; height: 15px; flex-shrink: 0;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="7" y="2" width="10" height="20" rx="2"/><line x1="10" y1="18" x2="14" y2="18"/></svg>
                </button>
            </div>
            <div class="flex items-center gap-1 rounded-md border border-gray-200 p-0.5 dark:border-gray-700">
                <button type="button" wire:click="setMode('edit')" @click="if (window._prevDrawers) { leftDrawerOpen = window._prevDrawers.left; inspectorOpen = window._prevDrawers.right; }" class="rounded px-2 py-0.5 text-xs font-medium {{ $mode !== 'preview' ? 'bg-primary-600 text-white' : '' }}">Edit</button>
                <button type="button" wire:click="setMode('preview')" @click="window._prevDrawers = { left: leftDrawerOpen, right: inspectorOpen }; leftDrawerOpen = false; inspectorOpen = false;" class="rounded px-2 py-0.5 text-xs font-medium {{ $mode === 'preview' ? 'bg-primary-600 text-white' : '' }}">Preview</button>
            </div>
        </div>

        {{-- Actions --}}
        <div class="flex items-center gap-1.5">
            <button type="button" wire:click="undo" @disabled(! $canUndo) title="Undo (Ctrl+Z)" class="rounded border border-gray-200 px-2 py-1 text-xs disabled:opacity-40 dark:border-gray-700">Undo</button>
            <button type="button" wire:click="redo" @disabled(! $canRedo) title="Redo (Ctrl+Shift+Z)" class="rounded border border-gray-200 px-2 py-1 text-xs disabled:opacity-40 dark:border-gray-700">Redo</button>
            <button type="button" @click="toggleFocus()" :class="focusMode ? 'bg-amber-100 text-amber-900 border-amber-300' : 'border-gray-200 dark:border-gray-700'" title="Focus Mode (Ctrl+\)" class="rounded border px-2 py-1 text-xs">Focus</button>
            <button type="button" @click="inspectorOpen = !inspectorOpen" :class="inspectorOpen ? 'bg-primary-600 text-white border-primary-600' : 'border-gray-200 dark:border-gray-700'" class="rounded border px-2 py-1 text-xs">Settings</button>
            @if ($this->draftPreviewUrl)
                <button type="button" @click="copyReviewLink('{{ $this->draftPreviewUrl }}')" class="rounded border border-gray-200 px-2 py-1 text-xs dark:border-gray-700" title="Copy 24h Signed Draft Preview Link">Share</button>
            @endif
            @if ($record && $record->exists)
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

            {{-- Add Tab: Widgets | Components | Globals --}}
            <div x-show="leftDrawerTab === 'add'" class="space-y-3">
                <div class="flex gap-1 text-[11px]">
                    <button type="button" @click="addSubTab = 'blocks'; zoomOut = false" :class="addSubTab === 'blocks' ? 'bg-gray-900 text-white dark:bg-gray-100 dark:text-gray-900' : 'bg-gray-100 dark:bg-gray-800'" class="rounded px-2 py-0.5 font-medium">Widgets</button>
                    <button type="button" @click="addSubTab = 'patterns'; zoomOut = true" :class="addSubTab === 'patterns' ? 'bg-gray-900 text-white dark:bg-gray-100 dark:text-gray-900' : 'bg-gray-100 dark:bg-gray-800'" class="rounded px-2 py-0.5 font-medium">Components</button>
                    <button type="button" @click="addSubTab = 'presets'; zoomOut = false" :class="addSubTab === 'presets' ? 'bg-gray-900 text-white dark:bg-gray-100 dark:text-gray-900' : 'bg-gray-100 dark:bg-gray-800'" class="rounded px-2 py-0.5 font-medium">Globals</button>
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

        {{-- Center Live Theme Iframe Canvas (80-100% width by default) --}}
        <main
            class="relative min-w-0 flex-1 overflow-auto rounded-lg border border-gray-200 bg-gray-100 p-4 dark:border-gray-700 dark:bg-gray-950"
            x-data="{
                frameWidth: {{ $viewport === 'mobile' ? 390 : ($viewport === 'tablet' ? 768 : 1440) }},
                containerWidth: 1000,
                init() {
                    const ro = new ResizeObserver((entries) => {
                        if (entries[0]) this.containerWidth = Math.max(320, entries[0].contentRect.width - 32);
                    });
                    ro.observe(this.$el);

                    window.addEventListener('message', (event) => {
                        const iframe = this.$refs.canvasFrame;
                        if (!iframe || event.origin !== window.location.origin || event.source !== iframe.contentWindow) return;
                        const msg = event.data;
                        if (!msg || msg.channel !== 'cms-builder') return;

                        if (msg.type === 'ready') {
                            $wire.dispatchCanvasSync();
                        } else if (msg.type === 'select-block' && msg.payload?.blockId) {
                            $wire.selectBlockById(msg.payload.blockId);
                            inspectorOpen = true;
                        } else if (msg.type === 'clear-selection') {
                            inspectorOpen = false;
                        } else if (msg.type === 'update-field' && msg.payload?.blockId) {
                            $wire.updateBlockFieldById(msg.payload.blockId, msg.payload.field, msg.payload.value ?? '');
                        } else if (msg.type === 'open-media' && msg.payload?.blockId) {
                            $wire.selectBlockById(msg.payload.blockId);
                            $wire.openMediaModal(msg.payload.field || 'media_url');
                        } else if (msg.type === 'delete-block' && msg.payload?.blockId) {
                            $wire.deleteBlockById(msg.payload.blockId);
                        } else if (msg.type === 'duplicate-block' && msg.payload?.blockId) {
                            $wire.duplicateBlockById(msg.payload.blockId);
                        } else if (msg.type === 'move-block' && msg.payload?.blockId) {
                            $wire.moveBlockById(msg.payload.blockId, Number(msg.payload.delta || 0));
                        } else if (msg.type === 'reorder-block' && msg.payload?.blockId) {
                            $wire.sortBlock(msg.payload.blockId, Number(msg.payload.position ?? 0));
                        } else if (msg.type === 'open-add') {
                            if (msg.payload?.tab === 'library') {
                                libraryModalOpen = true;
                            } else {
                                openAdd(msg.payload?.tab || 'blocks');
                            }
                        } else if (msg.type === 'shortcut') {
                            const act = msg.payload?.action;
                            if (act === 'save') $wire.saveDraft();
                            else if (act === 'command-palette') commandPaletteOpen = !commandPaletteOpen;
                            else if (act === 'focus-mode') toggleFocus();
                            else if (act === 'escape') { commandPaletteOpen = false; inspectorOpen = false; }
                            else if (act === 'undo') $wire.undo();
                            else if (act === 'redo') $wire.redo();
                        }
                    });

                    Livewire.on('builder-canvas-sync', (payload) => {
                        const iframe = this.$refs.canvasFrame;
                        if (!iframe || !iframe.contentWindow) return;
                        const data = Array.isArray(payload) ? (payload[0] || {}) : (payload || {});
                        iframe.contentWindow.postMessage({
                            channel: 'cms-builder',
                            type: 'sync',
                            payload: data,
                        }, window.location.origin);
                    });
                },
                targetWidth() {
                    return activeViewport === 'mobile' ? 390 : (activeViewport === 'tablet' ? 768 : 1440);
                },
                scaleFactor() {
                    const target = this.targetWidth();
                    const base = Math.min(1, this.containerWidth / target);
                    return zoomOut ? base * 0.75 : base;
                },
                handleCanvasDrop(event) {
                    if (!dragging) return;
                    const iframe = this.$refs.canvasFrame;
                    let position = Array.isArray($wire.blocks) ? $wire.blocks.length : 0;
                    if (iframe && iframe.contentDocument) {
                        const rect = iframe.getBoundingClientRect();
                        const scale = this.scaleFactor();
                        const x = (event.clientX - rect.left) / scale;
                        const y = (event.clientY - rect.top) / scale;
                        const hit = iframe.contentDocument.elementFromPoint(x, y);
                        const colSlot = hit && hit.closest('[data-cms-column-slot]');
                        if (colSlot && dragging.kind === 'widget') {
                            const parts = colSlot.getAttribute('data-cms-column-slot').split(':');
                            const parentBlock = Array.from(iframe.contentDocument.querySelectorAll('[data-cms-block-id]')).find((el) => el.getAttribute('data-cms-block-id') === parts[0]);
                            if (parentBlock) {
                                const pIdx = Number(parentBlock.getAttribute('data-cms-block-index'));
                                $wire.addColumnBlock(pIdx, Number(parts[1] || 0), dragging.value);
                                endDrag();
                                return;
                            }
                        }
                        const blockEl = hit && hit.closest('[data-cms-block-id]');
                        if (blockEl) {
                            position = Number(blockEl.getAttribute('data-cms-block-index')) + 1;
                        }
                    }
                    handleDrop(position);
                }
            }"
        >
            {{-- Inline Page Title (standalone only) --}}
            @if (! $embedded)
                <div class="mx-auto mb-3 max-w-4xl">
                    <input
                        type="text"
                        wire:model.blur="pageTitle"
                        placeholder="Add title"
                        class="w-full rounded-md border border-gray-200 bg-white px-3 py-1.5 text-lg font-bold tracking-tight dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                    />
                </div>
            @endif

            {{-- Scaled Real-Theme Iframe Viewport --}}
            <div class="mx-auto overflow-hidden rounded-lg border border-gray-300 bg-white shadow-md transition-all dark:border-gray-700"
                 :style="'position: relative; width: ' + Math.round(targetWidth() * scaleFactor()) + 'px; height: 72vh;'">
                <iframe
                    x-ref="canvasFrame"
                    wire:ignore
                    src="{{ $this->canvasUrl }}"
                    title="Visual Page Builder Live Theme Canvas"
                    class="border-0 bg-white"
                    :style="'width: ' + targetWidth() + 'px; height: ' + (72 / scaleFactor()) + 'vh; transform: scale(' + scaleFactor() + '); transform-origin: top left;'"
                ></iframe>

                {{-- Transparent drag-capture overlay active ONLY while dragging from Add drawer --}}
                <div
                    x-show="dragging !== null"
                    x-cloak
                    @dragover.prevent
                    @drop.prevent="handleCanvasDrop($event)"
                    style="position: absolute; inset: 0; z-index: 50; border: 2px dashed #2563eb; background: rgba(37, 99, 235, 0.08);"
                >
                    <div style="display: flex; align-items: flex-end; justify-content: center; width: 100%; height: 100%; padding-bottom: 1.5rem; pointer-events: none;">
                        <span style="border-radius: 9999px; background: #2563eb; color: #fff; padding: 0.35rem 0.9rem; font-size: 0.75rem; font-weight: 600; box-shadow: 0 2px 8px rgba(0,0,0,0.2);">Drop anywhere on the page to insert</span>
                    </div>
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
                    @if ($record && $record->exists)
                        <button type="button" wire:click="$set('sidebarTab', 'page')" class="rounded px-2 py-1 font-medium {{ $sidebarTab === 'page' ? 'bg-primary-600 text-white' : '' }}">Page</button>
                    @endif
                    <button type="button" wire:click="$set('sidebarTab', 'block')" class="rounded px-2 py-1 font-medium {{ $sidebarTab === 'block' || ! ($record && $record->exists) ? 'bg-primary-600 text-white' : '' }}">Block</button>
                </div>
                <button type="button" @click="inspectorOpen = false" class="text-xs text-gray-400 hover:text-gray-700">&times;</button>
            </div>

            {{-- Page Settings Tab --}}
            @if ($record && $record->exists && $sidebarTab === 'page')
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
                    <div class="space-y-1.5 border-t border-gray-200 pt-2 dark:border-gray-700">
                        <h4 class="font-semibold">Page Chrome Toggles</h4>
                        <label class="flex items-center gap-2">
                            <input type="checkbox" wire:model.live="hideHeader" class="rounded border-gray-300" />
                            <span>Hide Global Header</span>
                        </label>
                        <label class="flex items-center gap-2">
                            <input type="checkbox" wire:model.live="hideFooter" class="rounded border-gray-300" />
                            <span>Hide Global Footer</span>
                        </label>
                        <label class="flex items-center gap-2">
                            <input type="checkbox" wire:model.live="hideAnnouncementBar" class="rounded border-gray-300" />
                            <span>Hide Announcement Bar</span>
                        </label>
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
                {{-- Block Inspector Sub-Tabs: General | Style | Interactions --}}
                <div class="flex gap-1 text-[11px]">
                    <button type="button" wire:click="$set('inspectorTab', 'general')" class="rounded px-2 py-0.5 {{ in_array($inspectorTab, ['general', 'content'], true) ? 'bg-gray-900 text-white dark:bg-gray-100 dark:text-gray-900' : 'bg-gray-100 dark:bg-gray-800' }}">General</button>
                    <button type="button" wire:click="$set('inspectorTab', 'style')" class="rounded px-2 py-0.5 {{ $inspectorTab === 'style' ? 'bg-gray-900 text-white dark:bg-gray-100 dark:text-gray-900' : 'bg-gray-100 dark:bg-gray-800' }}">Style</button>
                    <button type="button" wire:click="$set('inspectorTab', 'interactions')" class="rounded px-2 py-0.5 {{ in_array($inspectorTab, ['interactions', 'advanced'], true) ? 'bg-gray-900 text-white dark:bg-gray-100 dark:text-gray-900' : 'bg-gray-100 dark:bg-gray-800' }}">Interactions</button>
                </div>

                @if ($isLinkedPreset)
                    <div class="rounded border border-purple-300 bg-purple-50 p-2 text-[11px] text-purple-800 dark:border-purple-700 dark:bg-purple-950/30 dark:text-purple-200">
                        <strong>Linked Preset:</strong> Edits sync globally.
                        <button type="button" wire:click="detachPreset({{ $selectedIndex }})" class="ml-1 underline">Detach</button>
                    </div>
                @endif

                <div class="max-h-[60vh] space-y-3 overflow-y-auto pr-1 text-xs">
                    {{-- General Tab --}}
                    @if (in_array($inspectorTab, ['general', 'content'], true))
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
                                    <div class="mt-1 space-y-1.5">
                                        <div class="flex gap-1">
                                            <input type="text" wire:model.blur="{{ $wirePath }}" wire:change="commitInspectorChange" placeholder="https://... or /storage/..." class="w-full rounded border-gray-300 text-xs dark:bg-gray-800" />
                                            <button type="button" wire:click="openMediaModal('{{ $fName }}')" class="shrink-0 rounded border border-gray-300 px-2 py-1 text-xs dark:border-gray-600">Library</button>
                                        </div>
                                        <label class="inline-flex cursor-pointer items-center gap-1 rounded bg-primary-600 px-2.5 py-1 text-[11px] font-medium text-white hover:bg-primary-500">
                                            <span>Upload Image</span>
                                            <input type="file" accept="image/*" wire:model="inlineUpload" wire:click="$set('mediaTargetField', '{{ $fName }}')" style="display: none;" />
                                        </label>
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

                    {{-- Style Tab (Classes Bar + States + 9 CSS-First Accordions) --}}
                    @if ($inspectorTab === 'style')
                        @php
                            $attachedClasses = is_array($selectedBlock['global_classes'] ?? null) ? $selectedBlock['global_classes'] : [];
                            $activeBp = $viewport === 'mobile' ? 'mobile' : ($viewport === 'tablet' ? 'tablet' : 'base');
                            $activeSt = in_array($activeStyleState, ['normal', 'hover', 'focus', 'active'], true) ? $activeStyleState : 'normal';
                            $stBase = "blocks.{$selectedIndex}.data.style.{$activeBp}.{$activeSt}";
                        @endphp
                        <div class="space-y-2 rounded border border-gray-200 p-2 dark:border-gray-700">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-gray-500">Classes · {{ strtoupper($activeBp) }}</span>
                                <select wire:model.live="activeStyleState" class="rounded border-gray-300 py-0.5 text-[10px] dark:bg-gray-800">
                                    <option value="normal">Normal</option>
                                    <option value="hover">Hover</option>
                                    <option value="focus">Focus</option>
                                    <option value="active">Active</option>
                                </select>
                            </div>
                            <div class="flex flex-wrap items-center gap-1">
                                <span class="rounded-full bg-pink-600 px-2 py-0.5 text-[10px] font-semibold text-white">local</span>
                                @foreach ($attachedClasses as $clsSlug)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-gray-200 px-2 py-0.5 text-[10px] font-medium dark:bg-gray-700">
                                        .{{ $clsSlug }}
                                        <button type="button" wire:click="detachGlobalClass({{ $selectedIndex }}, '{{ $clsSlug }}')" class="hover:text-danger-600">&times;</button>
                                    </span>
                                @endforeach
                            </div>
                            <div class="flex gap-1">
                                <input type="text" wire:model="newClassName" placeholder="Type class name..." class="w-full rounded border-gray-300 text-[11px] dark:bg-gray-800" />
                                <button type="button" wire:click="createAndAttachGlobalClass({{ $selectedIndex }})" class="shrink-0 rounded bg-primary-600 px-2 py-1 text-[10px] font-semibold text-white">+</button>
                            </div>
                        </div>

                        {{-- 1. Layout Accordion --}}
                        <details open class="rounded border border-gray-200 p-2 dark:border-gray-700">
                            <summary class="cursor-pointer font-semibold">Layout</summary>
                            <div class="mt-2 space-y-2">
                                <div class="grid grid-cols-4 gap-1">
                                    @foreach (['block' => 'Block', 'flex' => 'Flex', 'grid' => 'Grid', 'none' => 'None'] as $dVal => $dLbl)
                                        <button type="button" wire:click="$set('{{ $stBase }}.display', '{{ $dVal }}'); commitInspectorChange()" class="rounded border py-1 text-center text-[10px] {{ data_get($selectedBlock, "data.style.{$activeBp}.{$activeSt}.display") === $dVal ? 'border-primary-600 bg-primary-600 font-semibold text-white' : 'border-gray-200 dark:border-gray-700' }}">{{ $dLbl }}</button>
                                    @endforeach
                                </div>
                                <div class="grid grid-cols-2 gap-1.5">
                                    <input type="text" wire:model.blur="{{ $stBase }}.gap" wire:change="commitInspectorChange" placeholder="Gap (1rem)" class="w-full rounded border-gray-300 text-[11px] dark:bg-gray-800" />
                                    <select wire:model.live="{{ $stBase }}.flex_direction" wire:change="commitInspectorChange" class="w-full rounded border-gray-300 text-[11px] dark:bg-gray-800">
                                        <option value="">Direction</option>
                                        <option value="row">Row</option>
                                        <option value="column">Column</option>
                                    </select>
                                </div>
                            </div>
                        </details>

                        {{-- 2. Spacing Accordion --}}
                        <details class="rounded border border-gray-200 p-2 dark:border-gray-700">
                            <summary class="cursor-pointer font-semibold">Spacing</summary>
                            <div class="mt-2 grid grid-cols-2 gap-1.5">
                                <div>
                                    <label class="text-[10px] text-gray-500">Padding</label>
                                    <input type="text" wire:model.blur="{{ $stBase }}.padding" wire:change="commitInspectorChange" placeholder="1rem 1.5rem" class="w-full rounded border-gray-300 text-[11px] dark:bg-gray-800" />
                                </div>
                                <div>
                                    <label class="text-[10px] text-gray-500">Margin</label>
                                    <input type="text" wire:model.blur="{{ $stBase }}.margin" wire:change="commitInspectorChange" placeholder="0 auto" class="w-full rounded border-gray-300 text-[11px] dark:bg-gray-800" />
                                </div>
                            </div>
                        </details>

                        {{-- 3. Size Accordion --}}
                        <details class="rounded border border-gray-200 p-2 dark:border-gray-700">
                            <summary class="cursor-pointer font-semibold">Size</summary>
                            <div class="mt-2 grid grid-cols-2 gap-1.5">
                                <input type="text" wire:model.blur="{{ $stBase }}.width" wire:change="commitInspectorChange" placeholder="Width (100%)" class="w-full rounded border-gray-300 text-[11px] dark:bg-gray-800" />
                                <input type="text" wire:model.blur="{{ $stBase }}.height" wire:change="commitInspectorChange" placeholder="Height (auto)" class="w-full rounded border-gray-300 text-[11px] dark:bg-gray-800" />
                                <input type="text" wire:model.blur="{{ $stBase }}.min_width" wire:change="commitInspectorChange" placeholder="Min width" class="w-full rounded border-gray-300 text-[11px] dark:bg-gray-800" />
                                <select wire:model.live="{{ $stBase }}.overflow" wire:change="commitInspectorChange" class="w-full rounded border-gray-300 text-[11px] dark:bg-gray-800">
                                    <option value="">Overflow</option>
                                    <option value="visible">Visible</option>
                                    <option value="hidden">Hidden</option>
                                    <option value="auto">Auto</option>
                                </select>
                            </div>
                        </details>

                        {{-- 4. Position Accordion --}}
                        <details class="rounded border border-gray-200 p-2 dark:border-gray-700">
                            <summary class="cursor-pointer font-semibold">Position</summary>
                            <div class="mt-2 grid grid-cols-2 gap-1.5">
                                <select wire:model.live="{{ $stBase }}.position" wire:change="commitInspectorChange" class="w-full rounded border-gray-300 text-[11px] dark:bg-gray-800">
                                    <option value="">Position</option>
                                    <option value="static">Static</option>
                                    <option value="relative">Relative</option>
                                    <option value="absolute">Absolute</option>
                                    <option value="sticky">Sticky</option>
                                </select>
                                <input type="number" wire:model.blur="{{ $stBase }}.z_index" wire:change="commitInspectorChange" placeholder="z-index" class="w-full rounded border-gray-300 text-[11px] dark:bg-gray-800" />
                            </div>
                        </details>

                        {{-- 5. Typography Accordion --}}
                        <details class="rounded border border-gray-200 p-2 dark:border-gray-700">
                            <summary class="cursor-pointer font-semibold">Typography</summary>
                            <div class="mt-2 space-y-2">
                                <div class="grid grid-cols-2 gap-1.5">
                                    <input type="text" wire:model.blur="{{ $stBase }}.font_size" wire:change="commitInspectorChange" placeholder="Size (1rem)" class="w-full rounded border-gray-300 text-[11px] dark:bg-gray-800" />
                                    <select wire:model.live="{{ $stBase }}.font_weight" wire:change="commitInspectorChange" class="w-full rounded border-gray-300 text-[11px] dark:bg-gray-800">
                                        <option value="">Weight</option>
                                        <option value="400">Regular (400)</option>
                                        <option value="500">Medium (500)</option>
                                        <option value="600">Semibold (600)</option>
                                        <option value="700">Bold (700)</option>
                                    </select>
                                </div>
                                <div class="grid grid-cols-3 gap-1">
                                    @foreach (['left' => 'Left', 'center' => 'Center', 'right' => 'Right'] as $alVal => $alLbl)
                                        <button type="button" wire:click="$set('{{ $stBase }}.alignment', '{{ $alVal }}'); commitInspectorChange()" class="rounded border py-1 text-center text-[10px] {{ data_get($selectedBlock, "data.style.{$activeBp}.{$activeSt}.alignment") === $alVal ? 'border-primary-600 bg-primary-600 font-semibold text-white' : 'border-gray-200 dark:border-gray-700' }}">{{ $alLbl }}</button>
                                    @endforeach
                                </div>
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($brandSwatches as $swatchLabel => $swatchHex)
                                        <button type="button" title="{{ $swatchLabel }} ({{ $swatchHex }})" wire:click="$set('{{ $stBase }}.text_color', '{{ $swatchHex }}'); commitInspectorChange()" class="h-5 w-5 rounded-full border border-gray-300" style="background-color: {{ $swatchHex }};"></button>
                                    @endforeach
                                </div>
                                <input type="text" wire:model.blur="{{ $stBase }}.text_color" wire:change="commitInspectorChange" placeholder="Text color (#0f172a)" class="w-full rounded border-gray-300 text-[11px] dark:bg-gray-800" />
                            </div>
                        </details>

                        {{-- 6. Background Accordion --}}
                        <details class="rounded border border-gray-200 p-2 dark:border-gray-700">
                            <summary class="cursor-pointer font-semibold">Background</summary>
                            <div class="mt-2 space-y-2">
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($brandSwatches as $swatchLabel => $swatchHex)
                                        <button type="button" title="{{ $swatchLabel }} ({{ $swatchHex }})" wire:click="$set('{{ $stBase }}.background', '{{ $swatchHex }}'); commitInspectorChange()" class="h-5 w-5 rounded-full border border-gray-300" style="background-color: {{ $swatchHex }};"></button>
                                    @endforeach
                                </div>
                                <input type="text" wire:model.blur="{{ $stBase }}.background" wire:change="commitInspectorChange" placeholder="Background (#ffffff)" class="w-full rounded border-gray-300 text-[11px] dark:bg-gray-800" />
                            </div>
                        </details>

                        {{-- 7. Border Accordion --}}
                        <details class="rounded border border-gray-200 p-2 dark:border-gray-700">
                            <summary class="cursor-pointer font-semibold">Border</summary>
                            <div class="mt-2 grid grid-cols-2 gap-1.5">
                                <input type="text" wire:model.blur="{{ $stBase }}.border_width" wire:change="commitInspectorChange" placeholder="Width (1px)" class="w-full rounded border-gray-300 text-[11px] dark:bg-gray-800" />
                                <select wire:model.live="{{ $stBase }}.border_style" wire:change="commitInspectorChange" class="w-full rounded border-gray-300 text-[11px] dark:bg-gray-800">
                                    <option value="">Style</option>
                                    <option value="none">None</option>
                                    <option value="solid">Solid</option>
                                    <option value="dashed">Dashed</option>
                                    <option value="dotted">Dotted</option>
                                </select>
                                <input type="text" wire:model.blur="{{ $stBase }}.border_color" wire:change="commitInspectorChange" placeholder="Color (#e2e8f0)" class="w-full rounded border-gray-300 text-[11px] dark:bg-gray-800" />
                                <input type="text" wire:model.blur="{{ $stBase }}.border_radius" wire:change="commitInspectorChange" placeholder="Radius (0.5rem)" class="w-full rounded border-gray-300 text-[11px] dark:bg-gray-800" />
                            </div>
                        </details>

                        {{-- 8. Effects Accordion --}}
                        <details class="rounded border border-gray-200 p-2 dark:border-gray-700">
                            <summary class="cursor-pointer font-semibold">Effects</summary>
                            <div class="mt-2 grid grid-cols-2 gap-1.5">
                                <select wire:model.live="{{ $stBase }}.box_shadow" wire:change="commitInspectorChange" class="w-full rounded border-gray-300 text-[11px] dark:bg-gray-800">
                                    <option value="">Shadow</option>
                                    <option value="none">None</option>
                                    <option value="sm">Small</option>
                                    <option value="md">Medium</option>
                                    <option value="lg">Large</option>
                                    <option value="xl">XL</option>
                                </select>
                                <input type="text" wire:model.blur="{{ $stBase }}.opacity" wire:change="commitInspectorChange" placeholder="Opacity (1)" class="w-full rounded border-gray-300 text-[11px] dark:bg-gray-800" />
                                <input type="text" wire:model.blur="{{ $stBase }}.transform" wire:change="commitInspectorChange" placeholder="translateY(-2px)" class="w-full rounded border-gray-300 text-[11px] dark:bg-gray-800" />
                                <select wire:model.live="{{ $stBase }}.transition" wire:change="commitInspectorChange" class="w-full rounded border-gray-300 text-[11px] dark:bg-gray-800">
                                    <option value="">Transition</option>
                                    <option value="all 150ms ease">150ms</option>
                                    <option value="all 200ms ease">200ms</option>
                                    <option value="all 300ms ease">300ms</option>
                                </select>
                            </div>
                        </details>

                        {{-- 9. Custom CSS Accordion (Admin Only) --}}
                        @if ($this->canManageCustomCode())
                            <details class="rounded border border-gray-200 p-2 dark:border-gray-700">
                                <summary class="cursor-pointer font-semibold">Custom CSS (Scoped)</summary>
                                <div class="mt-2">
                                    <textarea rows="3" wire:model.blur="blocks.{{ $selectedIndex }}.data.custom_css" wire:change="commitInspectorChange" placeholder="border: 1px solid #e2e8f0;" class="w-full rounded border-gray-300 font-mono text-[11px] dark:bg-gray-800"></textarea>
                                </div>
                            </details>
                        @endif
                    @endif

                    {{-- Interactions & Advanced Tab (Entrance Motion + Anchor + Custom CSS + Locks) --}}
                    @if (in_array($inspectorTab, ['interactions', 'advanced'], true))
                        <div>
                            <label class="font-medium">Entrance Interaction</label>
                            <select wire:model.live="blocks.{{ $selectedIndex }}.data.interactions.entrance" wire:change="commitInspectorChange" class="mt-1 w-full rounded border-gray-300 text-xs dark:bg-gray-800">
                                <option value="none">None</option>
                                <option value="fade_in">Fade In</option>
                                <option value="fade_up">Fade Up</option>
                                <option value="fade_down">Fade Down</option>
                                <option value="slide_left">Slide Left</option>
                                <option value="slide_right">Slide Right</option>
                                <option value="scale_in">Scale In</option>
                            </select>
                            <div class="mt-1.5 grid grid-cols-2 gap-1.5">
                                <div>
                                    <label class="text-[10px] text-gray-500">Duration (ms)</label>
                                    <input type="number" min="100" max="2000" step="50" wire:model.blur="blocks.{{ $selectedIndex }}.data.interactions.duration" wire:change="commitInspectorChange" placeholder="500" class="w-full rounded border-gray-300 text-xs dark:bg-gray-800" />
                                </div>
                                <div>
                                    <label class="text-[10px] text-gray-500">Delay (ms)</label>
                                    <input type="number" min="0" max="2000" step="50" wire:model.blur="blocks.{{ $selectedIndex }}.data.interactions.delay" wire:change="commitInspectorChange" placeholder="0" class="w-full rounded border-gray-300 text-xs dark:bg-gray-800" />
                                </div>
                            </div>
                            <label class="mt-1.5 flex items-center gap-2">
                                <input type="checkbox" wire:model.live="blocks.{{ $selectedIndex }}.data.interactions.disable_mobile" wire:change="commitInspectorChange" class="rounded border-gray-300" />
                                <span>Disable motion on mobile</span>
                            </label>
                        </div>
                        <div>
                            <label class="font-medium">HTML Anchor (id)</label>
                            <input type="text" wire:model.blur="blocks.{{ $selectedIndex }}.anchor" wire:change="commitInspectorChange" placeholder="e.g. pricing-section" class="mt-1 w-full rounded border-gray-300 text-xs dark:bg-gray-800" />
                            <p class="mt-0.5 text-[10px] text-gray-500">Link directly to this section with #pricing-section.</p>
                        </div>
                        @if ($this->canManageCustomCode())
                            <div class="border-t border-gray-200 pt-2 dark:border-gray-700">
                                <label class="font-semibold">Custom CSS (Scoped · Admin Only)</label>
                                <textarea rows="3" wire:model.blur="blocks.{{ $selectedIndex }}.data.custom_css" wire:change="commitInspectorChange" placeholder="border: 1px solid #e2e8f0;" class="mt-1 w-full rounded border-gray-300 font-mono text-[11px] dark:bg-gray-800"></textarea>
                            </div>
                        @endif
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

    {{-- Pro Template Library Modal (Blocks | Pages | Templates) --}}
    <div
        x-show="libraryModalOpen"
        x-cloak
        style="position: fixed; inset: 0; z-index: 9999; background: rgba(0, 0, 0, 0.65);"
    >
        <div
            @click.self="libraryModalOpen = false"
            style="display: flex; align-items: center; justify-content: center; width: 100%; height: 100%; padding: 1.5rem;"
        >
            <div
                class="rounded-xl border border-gray-200 bg-white shadow-2xl dark:border-gray-700 dark:bg-gray-900"
                style="width: 100%; max-width: 46rem; max-height: 85vh; overflow-y: auto;"
            >
                <div class="flex items-center justify-between border-b border-gray-200 dark:border-gray-700" style="padding: 1rem 1.25rem;">
                    <div class="flex items-center" style="gap: 0.5rem;">
                        <h3 class="text-sm font-bold" style="margin: 0;">Template Library</h3>
                        <span class="rounded bg-amber-500 text-[10px] font-bold uppercase text-gray-950" style="padding: 0.15rem 0.45rem;">PRO</span>
                    </div>
                    <div class="flex text-xs" style="gap: 0.35rem;">
                        <button type="button" @click="libraryTab = 'blocks'" :class="libraryTab === 'blocks' ? 'bg-primary-600 text-white' : 'text-gray-600 dark:text-gray-300'" class="rounded font-medium" style="padding: 0.35rem 0.75rem;">Blocks</button>
                        <button type="button" @click="libraryTab = 'pages'" :class="libraryTab === 'pages' ? 'bg-primary-600 text-white' : 'text-gray-600 dark:text-gray-300'" class="rounded font-medium" style="padding: 0.35rem 0.75rem;">Pages</button>
                        <button type="button" @click="libraryTab = 'templates'" :class="libraryTab === 'templates' ? 'bg-primary-600 text-white' : 'text-gray-600 dark:text-gray-300'" class="rounded font-medium" style="padding: 0.35rem 0.75rem;">Templates</button>
                    </div>
                    <button type="button" @click="libraryModalOpen = false" class="text-lg leading-none text-gray-400 hover:text-gray-700" style="padding: 0.25rem 0.5rem;">&times;</button>
                </div>

                <div style="padding: 1.25rem;">
                    <div x-show="libraryTab === 'blocks'">
                        <div style="display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.875rem;">
                            @foreach (['Hero Split Banner', 'Pricing Comparison', 'Testimonial Grid', 'FAQ Accordion', 'Feature Cards', 'Newsletter CTA'] as $item)
                                <div class="rounded-lg border border-gray-200 dark:border-gray-700" style="padding: 1rem;">
                                    <div class="flex items-center justify-between" style="gap: 0.5rem;">
                                        <span class="text-xs font-semibold">{{ $item }}</span>
                                        <span class="rounded bg-amber-500/20 text-[9px] font-bold text-amber-500" style="padding: 0.125rem 0.4rem;">PRO</span>
                                    </div>
                                    <p class="text-[11px] text-gray-500" style="margin: 0.5rem 0 0;">Pro section block — coming soon.</p>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div x-show="libraryTab === 'pages'">
                        <div style="display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.875rem;">
                            @foreach (['Agency Homepage', 'SaaS Landing Page', 'Product Launch', 'About & Team', 'Contact & Map', 'Case Study'] as $item)
                                <div class="rounded-lg border border-gray-200 dark:border-gray-700" style="padding: 1rem;">
                                    <div class="flex items-center justify-between" style="gap: 0.5rem;">
                                        <span class="text-xs font-semibold">{{ $item }}</span>
                                        <span class="rounded bg-amber-500/20 text-[9px] font-bold text-amber-500" style="padding: 0.125rem 0.4rem;">PRO</span>
                                    </div>
                                    <p class="text-[11px] text-gray-500" style="margin: 0.5rem 0 0;">Full Pro page kit — coming soon.</p>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div x-show="libraryTab === 'templates'">
                        <div style="display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.875rem;">
                            @foreach (['Global Header', 'Global Footer', 'Single Post Layout', 'Blog Archive', 'Exit-Intent Popup', '404 Page'] as $item)
                                <div class="rounded-lg border border-gray-200 dark:border-gray-700" style="padding: 1rem;">
                                    <div class="flex items-center justify-between" style="gap: 0.5rem;">
                                        <span class="text-xs font-semibold">{{ $item }}</span>
                                        <span class="rounded bg-amber-500/20 text-[9px] font-bold text-amber-500" style="padding: 0.125rem 0.4rem;">PRO</span>
                                    </div>
                                    <p class="text-[11px] text-gray-500" style="margin: 0.5rem 0 0;">Theme Builder Pro template — coming soon.</p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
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
                    <h3 class="text-sm font-semibold">Select or Upload Media</h3>
                    <div class="flex items-center gap-2">
                        <label class="cursor-pointer rounded bg-primary-600 px-2.5 py-1 text-xs font-medium text-white hover:bg-primary-500">
                            Upload New
                            <input type="file" accept="image/*" wire:model="inlineUpload" style="display: none;" />
                        </label>
                        <button type="button" wire:click="closeMediaModal" class="text-gray-400">&times;</button>
                    </div>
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
