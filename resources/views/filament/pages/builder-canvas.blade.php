@extends('theme::layouts.app')

@section('title', ($page->title ?? 'Untitled Page').' — Visual Builder Canvas')

@section('content')
    <article class="cms-page" data-cms-canvas-root="true" data-page-slug="{{ $page->slug ?? 'untitled' }}">
        {!! $renderedBlocks !!}
    </article>

    <div id="cms-builder-add-zone" style="position: relative; margin: 2rem auto; border: 2px dashed #cbd5e1; border-radius: 0.75rem; padding: 2.25rem 1.5rem; text-align: center; background: rgba(248,250,252,0.7);">
        <div id="cms-builder-add-default">
            <div style="display: inline-flex; align-items: center; gap: 0.75rem;">
                <button type="button" data-open-add="layout-picker" title="Choose Layout (Flexbox or Grid)" style="width: 40px; height: 40px; border-radius: 9999px; border: 0; background: #e11d48; color: #fff; font-size: 1.5rem; line-height: 1; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; box-shadow: 0 2px 6px rgba(225,29,72,0.3);">+</button>
                <button type="button" data-open-add="library" title="Open Pro Library (Blocks, Pages, Templates)" style="width: 40px; height: 40px; border-radius: 9999px; border: 1px solid #cbd5e1; background: #fff; color: #334155; font-size: 1rem; cursor: pointer; display: inline-flex; align-items: center; justify-content: center;">&#128193;</button>
            </div>
            <p style="margin: 0.75rem 0 0; font-size: 0.8125rem; color: #64748b; font-weight: 500;">Click <strong>+</strong> or drag a widget here</p>
        </div>

        <div id="cms-builder-layout-picker" style="display: none;">
            <button type="button" data-close-picker="true" title="Close" style="position: absolute; top: 0.75rem; right: 0.85rem; background: transparent; border: 0; color: #64748b; font-size: 1.25rem; line-height: 1; cursor: pointer;">&times;</button>
            <p style="margin: 0 0 1.5rem; font-size: 1rem; color: #334155; font-weight: 500;">Which layout would you like to use?</p>
            <div style="display: inline-flex; align-items: flex-start; justify-content: center; gap: 2.5rem; flex-wrap: wrap;">
                <button type="button" data-open-structure="flexbox" class="cms-layout-card" style="background: transparent; border: 0; cursor: pointer; display: flex; flex-direction: column; align-items: center; gap: 0.75rem; padding: 0.5rem; border-radius: 0.5rem;">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 4px; width: 92px; height: 92px;">
                        <div style="background: #cfd6dd; border-radius: 2px;"></div>
                        <div style="display: grid; grid-template-rows: 1fr 1fr; gap: 4px;">
                            <div style="background: #cfd6dd; border-radius: 2px;"></div>
                            <div style="background: #cfd6dd; border-radius: 2px;"></div>
                        </div>
                    </div>
                    <span style="font-size: 0.9375rem; color: #334155; font-weight: 500;">Flexbox</span>
                </button>

                <button type="button" data-open-structure="grid" class="cms-layout-card" style="background: transparent; border: 0; cursor: pointer; display: flex; flex-direction: column; align-items: center; gap: 0.75rem; padding: 0.5rem; border-radius: 0.5rem;">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; grid-template-rows: 1fr 1fr; width: 92px; height: 92px; border: 1.5px dashed #94a3b8; border-radius: 2px; box-sizing: border-box;">
                        <div style="border-right: 1.5px dashed #94a3b8; border-bottom: 1.5px dashed #94a3b8;"></div>
                        <div style="border-bottom: 1.5px dashed #94a3b8;"></div>
                        <div style="border-right: 1.5px dashed #94a3b8;"></div>
                        <div></div>
                    </div>
                    <span style="font-size: 0.9375rem; color: #334155; font-weight: 500;">Grid</span>
                </button>
            </div>
        </div>

        <div id="cms-builder-flexbox-structures" style="display: none;">
            <button type="button" data-back-picker="true" title="Back" style="position: absolute; top: 0.75rem; left: 0.85rem; background: transparent; border: 0; color: #64748b; font-size: 1.15rem; line-height: 1; cursor: pointer;">&lsaquo;</button>
            <button type="button" data-close-picker="true" title="Close" style="position: absolute; top: 0.75rem; right: 0.85rem; background: transparent; border: 0; color: #64748b; font-size: 1.25rem; line-height: 1; cursor: pointer;">&times;</button>
            <p style="margin: 0 0 1.25rem; font-size: 0.95rem; color: #334155; font-weight: 500;">Select your structure</p>
            <div style="display: flex; flex-wrap: wrap; justify-content: center; gap: 1rem; max-width: 560px; margin: 0 auto;">
                <button type="button" data-pick-structure="flex-col" title="Column" style="background: #cfd6dd; border: 0; width: 88px; height: 48px; border-radius: 2px; cursor: pointer; color: #fff; font-size: 1rem; font-weight: 700;">&darr;</button>
                <button type="button" data-pick-structure="flex-row" title="Row" style="background: #cfd6dd; border: 0; width: 88px; height: 48px; border-radius: 2px; cursor: pointer; color: #fff; font-size: 1rem; font-weight: 700;">&rarr;</button>
                <button type="button" data-pick-structure="flex-50-50" title="2 Columns (50/50)" style="background: transparent; border: 0; padding: 0; width: 88px; height: 48px; cursor: pointer; display: grid; grid-template-columns: 1fr 1fr; gap: 3px;">
                    <span style="background: #cfd6dd; border-radius: 2px;"></span><span style="background: #cfd6dd; border-radius: 2px;"></span>
                </button>
                <button type="button" data-pick-structure="flex-33-66" title="2 Columns (33/66)" style="background: transparent; border: 0; padding: 0; width: 88px; height: 48px; cursor: pointer; display: grid; grid-template-columns: 1fr 2fr; gap: 3px;">
                    <span style="background: #cfd6dd; border-radius: 2px;"></span><span style="background: #cfd6dd; border-radius: 2px;"></span>
                </button>
                <button type="button" data-pick-structure="flex-4-col" title="4 Columns" style="background: transparent; border: 0; padding: 0; width: 88px; height: 48px; cursor: pointer; display: grid; grid-template-columns: repeat(4, 1fr); gap: 3px;">
                    <span style="background: #cfd6dd; border-radius: 2px;"></span><span style="background: #cfd6dd; border-radius: 2px;"></span><span style="background: #cfd6dd; border-radius: 2px;"></span><span style="background: #cfd6dd; border-radius: 2px;"></span>
                </button>
                <button type="button" data-pick-structure="flex-25-50-25" title="3 Columns (25/50/25)" style="background: transparent; border: 0; padding: 0; width: 88px; height: 48px; cursor: pointer; display: grid; grid-template-columns: 1fr 2fr 1fr; gap: 3px;">
                    <span style="background: #cfd6dd; border-radius: 2px;"></span><span style="background: #cfd6dd; border-radius: 2px;"></span><span style="background: #cfd6dd; border-radius: 2px;"></span>
                </button>
                <button type="button" data-pick-structure="flex-2x2" title="2x2 Wrap" style="background: transparent; border: 0; padding: 0; width: 88px; height: 48px; cursor: pointer; display: grid; grid-template-columns: 1fr 1fr; grid-template-rows: 1fr 1fr; gap: 3px;">
                    <span style="background: #cfd6dd; border-radius: 2px;"></span><span style="background: #cfd6dd; border-radius: 2px;"></span><span style="background: #cfd6dd; border-radius: 2px;"></span><span style="background: #cfd6dd; border-radius: 2px;"></span>
                </button>
                <button type="button" data-pick-structure="flex-2-1" title="2 Top / 1 Bottom" style="background: transparent; border: 0; padding: 0; width: 88px; height: 48px; cursor: pointer; display: grid; grid-template-columns: 1fr 1fr; grid-template-rows: 1fr 1fr; gap: 3px;">
                    <span style="background: #cfd6dd; border-radius: 2px;"></span><span style="background: #cfd6dd; border-radius: 2px;"></span><span style="background: #cfd6dd; border-radius: 2px; grid-column: span 2;"></span>
                </button>
                <button type="button" data-pick-structure="flex-1-2" title="1 Left / 2 Right" style="background: transparent; border: 0; padding: 0; width: 88px; height: 48px; cursor: pointer; display: grid; grid-template-columns: 1fr 1fr; gap: 3px;">
                    <span style="background: #cfd6dd; border-radius: 2px;"></span>
                    <span style="display: grid; grid-template-rows: 1fr 1fr; gap: 3px;"><span style="background: #cfd6dd; border-radius: 2px;"></span><span style="background: #cfd6dd; border-radius: 2px;"></span></span>
                </button>
                <button type="button" data-pick-structure="flex-3x2" title="3x2 Wrap" style="background: transparent; border: 0; padding: 0; width: 88px; height: 48px; cursor: pointer; display: grid; grid-template-columns: repeat(3, 1fr); grid-template-rows: 1fr 1fr; gap: 3px;">
                    <span style="background: #cfd6dd; border-radius: 2px;"></span><span style="background: #cfd6dd; border-radius: 2px;"></span><span style="background: #cfd6dd; border-radius: 2px;"></span><span style="background: #cfd6dd; border-radius: 2px;"></span><span style="background: #cfd6dd; border-radius: 2px;"></span><span style="background: #cfd6dd; border-radius: 2px;"></span>
                </button>
            </div>
        </div>

        <div id="cms-builder-grid-structures" style="display: none;">
            <button type="button" data-back-picker="true" title="Back" style="position: absolute; top: 0.75rem; left: 0.85rem; background: transparent; border: 0; color: #64748b; font-size: 1.15rem; line-height: 1; cursor: pointer;">&lsaquo;</button>
            <button type="button" data-close-picker="true" title="Close" style="position: absolute; top: 0.75rem; right: 0.85rem; background: transparent; border: 0; color: #64748b; font-size: 1.25rem; line-height: 1; cursor: pointer;">&times;</button>
            <p style="margin: 0 0 1.25rem; font-size: 0.95rem; color: #334155; font-weight: 500;">Select your structure</p>
            <div style="display: flex; flex-wrap: wrap; justify-content: center; gap: 1rem; max-width: 560px; margin: 0 auto;">
                <button type="button" data-pick-structure="grid-2x1" title="2 Columns x 1 Row" style="background: transparent; border: 1.5px dashed #94a3b8; padding: 0; width: 88px; height: 48px; cursor: pointer; display: grid; grid-template-columns: 1fr 1fr; box-sizing: border-box;">
                    <span style="border-right: 1.5px dashed #94a3b8;"></span><span></span>
                </button>
                <button type="button" data-pick-structure="grid-1x2" title="1 Column x 2 Rows" style="background: transparent; border: 1.5px dashed #94a3b8; padding: 0; width: 88px; height: 48px; cursor: pointer; display: grid; grid-template-rows: 1fr 1fr; box-sizing: border-box;">
                    <span style="border-bottom: 1.5px dashed #94a3b8;"></span><span></span>
                </button>
                <button type="button" data-pick-structure="grid-3x1" title="3 Columns x 1 Row" style="background: transparent; border: 1.5px dashed #94a3b8; padding: 0; width: 88px; height: 48px; cursor: pointer; display: grid; grid-template-columns: repeat(3, 1fr); box-sizing: border-box;">
                    <span style="border-right: 1.5px dashed #94a3b8;"></span><span style="border-right: 1.5px dashed #94a3b8;"></span><span></span>
                </button>
                <button type="button" data-pick-structure="grid-1x3" title="1 Column x 3 Rows" style="background: transparent; border: 1.5px dashed #94a3b8; padding: 0; width: 88px; height: 48px; cursor: pointer; display: grid; grid-template-rows: repeat(3, 1fr); box-sizing: border-box;">
                    <span style="border-bottom: 1.5px dashed #94a3b8;"></span><span style="border-bottom: 1.5px dashed #94a3b8;"></span><span></span>
                </button>
                <button type="button" data-pick-structure="grid-2x2" title="2 Columns x 2 Rows" style="background: transparent; border: 1.5px dashed #94a3b8; padding: 0; width: 88px; height: 48px; cursor: pointer; display: grid; grid-template-columns: 1fr 1fr; grid-template-rows: 1fr 1fr; box-sizing: border-box;">
                    <span style="border-right: 1.5px dashed #94a3b8; border-bottom: 1.5px dashed #94a3b8;"></span><span style="border-bottom: 1.5px dashed #94a3b8;"></span><span style="border-right: 1.5px dashed #94a3b8;"></span><span></span>
                </button>
                <button type="button" data-pick-structure="grid-3x2" title="3 Columns x 2 Rows" style="background: transparent; border: 1.5px dashed #94a3b8; padding: 0; width: 88px; height: 48px; cursor: pointer; display: grid; grid-template-columns: repeat(3, 1fr); grid-template-rows: 1fr 1fr; box-sizing: border-box;">
                    <span style="border-right: 1.5px dashed #94a3b8; border-bottom: 1.5px dashed #94a3b8;"></span><span style="border-right: 1.5px dashed #94a3b8; border-bottom: 1.5px dashed #94a3b8;"></span><span style="border-bottom: 1.5px dashed #94a3b8;"></span><span style="border-right: 1.5px dashed #94a3b8;"></span><span style="border-right: 1.5px dashed #94a3b8;"></span><span></span>
                </button>
            </div>
        </div>
    </div>

    <style>
        /* Scoped strictly to the authenticated Visual Builder canvas iframe */
        html,
        body[data-cms-builder-canvas="true"] {
            max-width: 100%;
            overflow-x: hidden;
        }

        body[data-cms-builder-canvas="true"] .cms-container {
            max-width: 100%;
            padding-inline: 1rem;
        }

        body[data-cms-builder-canvas="true"] .cms-header-inner,
        body[data-cms-builder-canvas="true"] .cms-nav {
            flex-wrap: wrap;
        }

        body[data-cms-builder-canvas="true"][data-cms-builder-mode="edit"] .cms-motion--fade_up,
        body[data-cms-builder-canvas="true"][data-cms-builder-mode="edit"] .cms-motion--fade_in {
            animation: none !important;
            opacity: 1 !important;
            transform: none !important;
        }

        body[data-cms-builder-canvas="true"][data-cms-builder-mode="edit"] [data-cms-block-id] {
            position: relative;
            transition: outline-color 0.12s ease, box-shadow 0.12s ease;
            outline: 1px dashed transparent;
            outline-offset: 2px;
            border-radius: 4px;
            cursor: pointer;
        }

        body[data-cms-builder-canvas="true"][data-cms-builder-mode="edit"] [data-cms-block-id]:hover {
            outline: 2px dashed rgba(59, 130, 246, 0.7);
        }

        body[data-cms-builder-canvas="true"][data-cms-builder-mode="edit"] [data-cms-block-id][data-cms-selected="true"] {
            outline: 2px solid #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }

        body[data-cms-builder-canvas="true"][data-cms-builder-mode="edit"] [data-cms-block-id][data-cms-preset-linked="1"][data-cms-selected="true"] {
            outline: 2px solid #9333ea;
            box-shadow: 0 0 0 3px rgba(147, 51, 234, 0.18);
        }

        body[data-cms-builder-canvas="true"][data-cms-builder-mode="edit"] [data-cms-block-id][data-cms-empty-media="1"] {
            min-height: 110px;
            border: 2px dashed #94a3b8;
            background: rgba(148, 163, 184, 0.08);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        body[data-cms-builder-canvas="true"][data-cms-builder-mode="edit"] [data-cms-block-id][data-cms-empty-media="1"]::after {
            content: "Click to pick or upload an image";
            font-size: 0.8125rem;
            font-weight: 600;
            color: #475569;
        }

        body[data-cms-builder-canvas="true"][data-cms-builder-mode="edit"] [data-cms-block-id][data-cms-missing-alt="1"]::before {
            content: "Missing alt";
            position: absolute;
            top: 4px;
            right: 6px;
            z-index: 20;
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #f59e0b;
            font-size: 10px;
            font-weight: 700;
            padding: 1px 6px;
            border-radius: 4px;
            pointer-events: none;
        }

        body[data-cms-builder-canvas="true"][data-cms-builder-mode="edit"] [data-cms-editable]:focus {
            outline: 2px solid #2563eb;
            outline-offset: 2px;
            border-radius: 2px;
            cursor: text;
        }

        body[data-cms-builder-canvas="true"][data-cms-builder-mode="preview"] #cms-builder-add-zone {
            display: none !important;
        }

        .cms-builder-drop-line {
            height: 4px;
            background: #2563eb;
            border-radius: 999px;
            margin: 6px 0;
            pointer-events: none;
        }

        .cms-builder-rte-bar {
            position: fixed;
            z-index: 9999;
            display: none;
            gap: 4px;
            background: #0f172a;
            color: #fff;
            padding: 4px 6px;
            border-radius: 6px;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.25);
            font-size: 12px;
        }

        .cms-builder-rte-bar button {
            background: transparent;
            border: 0;
            color: #fff;
            cursor: pointer;
            padding: 2px 6px;
            border-radius: 4px;
            font-weight: 700;
        }

        .cms-builder-rte-bar button:hover {
            background: rgba(255, 255, 255, 0.18);
        }

        .cms-builder-preview-toast {
            position: fixed;
            bottom: 16px;
            right: 16px;
            z-index: 9999;
            background: #0f172a;
            color: #f8fafc;
            padding: 8px 14px;
            border-radius: 8px;
            font-size: 12px;
            display: none;
        }
    </style>

    <div id="cms-builder-rte-bar" class="cms-builder-rte-bar" role="toolbar" aria-label="Text formatting">
        <button type="button" data-cmd="bold" title="Bold">B</button>
        <button type="button" data-cmd="italic" title="Italic"><em>I</em></button>
        <button type="button" data-cmd="createLink" title="Insert Link">Link</button>
    </div>

    <div id="cms-builder-preview-toast" class="cms-builder-preview-toast"></div>

    <div id="cms-builder-block-bar" style="position: fixed; z-index: 9998; display: none; align-items: center; gap: 3px; background: #0f172a; color: #f8fafc; padding: 3px 6px; border-radius: 6px; box-shadow: 0 4px 12px rgba(0,0,0,0.25); font-size: 11px;">
        <span id="cms-builder-drag-handle" draggable="true" title="Drag to reorder" style="cursor: grab; color: #94a3b8; padding: 0 3px; font-weight: 700; letter-spacing: -1px;">&#8942;&#8942;</span>
        <span id="cms-builder-block-bar-label" style="font-weight: 700; text-transform: uppercase; padding: 0 4px; color: #93c5fd;"></span>
        <button type="button" data-block-act="duplicate" title="Duplicate" style="background: transparent; border: 0; color: #fff; cursor: pointer; padding: 2px 5px; border-radius: 4px;">&#10697;</button>
        <button type="button" data-block-act="delete" title="Delete Block (Backspace)" style="background: #dc2626; border: 0; color: #fff; cursor: pointer; padding: 2px 6px; border-radius: 4px; font-weight: 700;">&times;</button>
    </div>

    <script>
        (function () {
            const CHANNEL = 'cms-builder';
            const PROTOCOL_VERSION = 1;
            const ORIGIN = window.location.origin;
            document.body.dataset.cmsBuilderCanvas = 'true';
            document.body.dataset.cmsBuilderMode = 'edit';

            let currentMode = 'edit';
            let selectedBlockId = null;
            let currentDocumentRevision = 0;
            let outboundSequence = 0;
            let lastSyncSequence = -1;

            function postToParent(type, payload, error) {
                if (window.parent && window.parent !== window) {
                    window.parent.postMessage({
                        channel: CHANNEL,
                        protocolVersion: PROTOCOL_VERSION,
                        type,
                        requestId: 'canvas-' + (++outboundSequence),
                        documentRevision: currentDocumentRevision,
                        payload: payload || {},
                        error: error || null,
                    }, ORIGIN);
                }
            }

            function showPreviewToast(msg) {
                const el = document.getElementById('cms-builder-preview-toast');
                if (!el) return;
                el.textContent = msg;
                el.style.display = 'block';
                clearTimeout(el._timer);
                el._timer = setTimeout(() => { el.style.display = 'none'; }, 2000);
            }

            function positionBlockBar() {
                const bar = document.getElementById('cms-builder-block-bar');
                if (!bar) return;
                if (currentMode !== 'edit' || !selectedBlockId) {
                    bar.style.display = 'none';
                    return;
                }
                const el = Array.from(document.querySelectorAll('[data-cms-block-id]')).find((n) => n.getAttribute('data-cms-block-id') === selectedBlockId);
                if (!el) {
                    bar.style.display = 'none';
                    return;
                }
                const rect = el.getBoundingClientRect();
                const lbl = document.getElementById('cms-builder-block-bar-label');
                if (lbl) lbl.textContent = el.getAttribute('data-cms-block-type') || 'block';
                bar.style.display = 'flex';
                bar.style.top = Math.max(6, rect.top - 30) + 'px';
                bar.style.left = Math.max(80, Math.min(window.innerWidth - 80, rect.left + (rect.width / 2))) + 'px';
                bar.style.transform = 'translateX(-50%)';
            }

            let draggingBlockId = null;
            const dragHandle = document.getElementById('cms-builder-drag-handle');
            if (dragHandle) {
                dragHandle.addEventListener('dragstart', (e) => {
                    if (!selectedBlockId) return;
                    draggingBlockId = selectedBlockId;
                    if (e.dataTransfer) {
                        e.dataTransfer.effectAllowed = 'move';
                        e.dataTransfer.setData('text/plain', selectedBlockId);
                    }
                });
                dragHandle.addEventListener('dragend', () => { draggingBlockId = null; });
            }

            document.addEventListener('dragover', (e) => {
                if (draggingBlockId && e.target.closest('[data-cms-block-id]')) {
                    e.preventDefault();
                }
            });

            document.addEventListener('drop', (e) => {
                if (!draggingBlockId) return;
                const targetEl = e.target.closest('[data-cms-block-id]');
                if (!targetEl) return;
                e.preventDefault();
                const toIndex = Number(targetEl.getAttribute('data-cms-block-index'));
                if (!Number.isNaN(toIndex)) {
                    postToParent('reorder-block', { blockId: draggingBlockId, position: toIndex });
                }
                draggingBlockId = null;
            });

            const blockBar = document.getElementById('cms-builder-block-bar');
            if (blockBar) {
                blockBar.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const btn = e.target.closest('button[data-block-act]');
                    if (!btn || !selectedBlockId) return;
                    const act = btn.getAttribute('data-block-act');
                    if (act === 'delete') postToParent('delete-block', { blockId: selectedBlockId });
                    else if (act === 'duplicate') postToParent('duplicate-block', { blockId: selectedBlockId });
                });
            }
            window.addEventListener('scroll', positionBlockBar, { passive: true });
            window.addEventListener('resize', positionBlockBar, { passive: true });

            function applySelectionHighlight() {
                document.querySelectorAll('[data-cms-block-id]').forEach((el) => {
                    if (currentMode === 'edit' && el.getAttribute('data-cms-block-id') === selectedBlockId) {
                        el.setAttribute('data-cms-selected', 'true');
                    } else {
                        el.removeAttribute('data-cms-selected');
                    }
                });
                positionBlockBar();
            }

            function bindEditableNodes() {
                document.querySelectorAll('[data-cms-editable]').forEach((el) => {
                    const wrapper = el.closest('[data-cms-block-id]');
                    const isLinked = wrapper && wrapper.getAttribute('data-cms-preset-linked') === '1';
                    const isEditable = currentMode === 'edit' && !isLinked;
                    el.setAttribute('contenteditable', isEditable ? 'true' : 'false');
                });
            }

            /**
             * Apply a targeted block patch without replacing the whole canvas.
             * Unchanged blocks keep their DOM nodes, so video, carousel, focus
             * and scroll state survive an edit.
             */
            function patchCanvasBlocks(payload) {
                const root = document.querySelector('[data-cms-canvas-root="true"]');
                if (!root) return;

                const blocks = payload.blocks && typeof payload.blocks === 'object' ? payload.blocks : {};
                const order = Array.isArray(payload.order) ? payload.order : null;
                if (!order) return;

                const existing = new Map();
                Array.from(root.children).forEach((el) => {
                    const id = el.getAttribute('data-cms-block-id');
                    if (id) existing.set(id, el);
                });

                const desired = [];
                for (const id of order) {
                    let el = existing.get(id) || null;

                    if (Object.prototype.hasOwnProperty.call(blocks, id) && typeof blocks[id] === 'string') {
                        const template = document.createElement('template');
                        template.innerHTML = blocks[id].trim();
                        const fresh = template.content.firstElementChild;

                        if (fresh) {
                            if (el && el.getAttribute('data-cms-selected') === 'true') {
                                fresh.setAttribute('data-cms-selected', 'true');
                            }
                            el = fresh;
                        }
                    }

                    if (!el) {
                        // The canvas is out of sync with the editor (for example a
                        // block added before the iframe finished loading). Ask the
                        // parent for a full snapshot instead of dropping content.
                        postToParent('force-sync', {});
                        return;
                    }

                    desired.push(el);
                }

                Array.from(root.children).forEach((el) => {
                    if (!desired.includes(el)) el.remove();
                });

                desired.forEach((el, index) => {
                    const current = root.children[index] || null;
                    if (current !== el) root.insertBefore(el, current);
                });

                while (root.children.length > desired.length) {
                    root.lastElementChild.remove();
                }
            }

            // Click handling inside canvas
            document.addEventListener('click', (event) => {
                const link = event.target.closest('a');
                if (link) {
                    event.preventDefault();
                    if (currentMode === 'preview') {
                        showPreviewToast('Preview mode: link navigation disabled (' + (link.getAttribute('href') || '#') + ')');
                        return;
                    }
                }

                if (currentMode !== 'edit') return;

                const wrapper = event.target.closest('[data-cms-block-id]');
                if (!wrapper) {
                    postToParent('clear-selection', {});
                    return;
                }

                const blockId = wrapper.getAttribute('data-cms-block-id');
                selectedBlockId = blockId;
                applySelectionHighlight();
                postToParent('select-block', { blockId });

                if (wrapper.getAttribute('data-cms-empty-media') === '1') {
                    postToParent('open-media', { blockId, field: 'media_url' });
                }
            });

            // Prevent form submission in edit mode
            document.addEventListener('submit', (event) => {
                if (currentMode === 'edit') {
                    event.preventDefault();
                }
            });

            // Inline editing blur sync
            document.addEventListener('focusout', (event) => {
                if (currentMode !== 'edit') return;
                const el = event.target.closest('[data-cms-editable]');
                if (!el) return;
                const wrapper = el.closest('[data-cms-block-id]');
                if (!wrapper) return;

                const field = el.getAttribute('data-cms-editable');
                const isHtml = el.getAttribute('data-cms-editable-type') === 'richtext';
                const value = isHtml ? el.innerHTML : el.innerText;

                postToParent('update-field', {
                    blockId: wrapper.getAttribute('data-cms-block-id'),
                    field,
                    value,
                    isHtml,
                });
            });

            // Floating B / I / Link bar for richtext selections
            const rteBar = document.getElementById('cms-builder-rte-bar');
            document.addEventListener('selectionchange', () => {
                if (!rteBar || currentMode !== 'edit') return;
                const sel = window.getSelection();
                if (!sel || sel.isCollapsed || !sel.rangeCount) {
                    rteBar.style.display = 'none';
                    return;
                }
                const anchor = sel.anchorNode && (sel.anchorNode.nodeType === 1 ? sel.anchorNode : sel.anchorNode.parentElement);
                const editable = anchor && anchor.closest('[data-cms-editable-type="richtext"]');
                if (!editable) {
                    rteBar.style.display = 'none';
                    return;
                }
                const rect = sel.getRangeAt(0).getBoundingClientRect();
                rteBar.style.display = 'flex';
                rteBar.style.top = Math.max(8, rect.top - 36) + 'px';
                rteBar.style.left = Math.max(8, rect.left) + 'px';
            });

            if (rteBar) {
                rteBar.addEventListener('mousedown', (e) => e.preventDefault());
                rteBar.addEventListener('click', (e) => {
                    const btn = e.target.closest('button[data-cmd]');
                    if (!btn) return;
                    const cmd = btn.getAttribute('data-cmd');
                    if (cmd === 'createLink') {
                        const url = window.prompt('Enter safe URL (https:// or /path):', 'https://');
                        if (url && !/^\s*(javascript|data|vbscript|file):/i.test(url)) {
                            document.execCommand('createLink', false, url.trim());
                        }
                    } else {
                        document.execCommand(cmd, false, null);
                    }
                });
            }

            // Keyboard shortcut forwarding
            document.addEventListener('keydown', (event) => {
                const inEditable = !!(document.activeElement && document.activeElement.isContentEditable);
                const mod = event.metaKey || event.ctrlKey;

                if (mod && event.key.toLowerCase() === 's') {
                    event.preventDefault();
                    postToParent('shortcut', { action: 'save' });
                } else if (mod && event.key.toLowerCase() === 'k') {
                    event.preventDefault();
                    postToParent('shortcut', { action: 'command-palette' });
                } else if (mod && event.key === '\\') {
                    event.preventDefault();
                    postToParent('shortcut', { action: 'focus-mode' });
                } else if (event.key === 'Escape') {
                    if (inEditable) {
                        document.activeElement.blur();
                    }
                    postToParent('shortcut', { action: 'escape' });
                } else if (mod && !inEditable && event.shiftKey && event.key.toLowerCase() === 'z') {
                    event.preventDefault();
                    postToParent('shortcut', { action: 'redo' });
                } else if (mod && !inEditable && event.key.toLowerCase() === 'z') {
                    event.preventDefault();
                    postToParent('shortcut', { action: 'undo' });
                } else if (!inEditable && currentMode === 'edit' && selectedBlockId && (event.key === 'Backspace' || event.key === 'Delete')) {
                    const tag = (document.activeElement?.tagName || '').toLowerCase();
                    if (tag !== 'input' && tag !== 'textarea' && tag !== 'select') {
                        event.preventDefault();
                        postToParent('delete-block', { blockId: selectedBlockId });
                    }
                }
            });

            // Receive incremental sync & mode updates from parent
            window.addEventListener('message', (event) => {
                if (event.origin !== ORIGIN || event.source !== window.parent) return;
                const data = event.data;
                if (!data || data.channel !== CHANNEL) return;

                if (data.protocolVersion !== PROTOCOL_VERSION || typeof data.requestId !== 'string' || data.requestId === '') {
                    postToParent('protocol-error', { message: 'Unsupported canvas protocol version.' });
                    return;
                }

                if (data.type === 'error') {
                    const message = data.error && typeof data.error.message === 'string'
                        ? data.error.message
                        : 'Render failed';
                    showPreviewToast(message);
                    return;
                }

                if (data.type === 'select') {
                    const payload = data.payload || {};
                    selectedBlockId = typeof payload.selectedBlockId === 'string' ? payload.selectedBlockId : null;
                    applySelectionHighlight();
                    return;
                }

                if (data.type === 'sync') {
                    const sequence = Number(data.requestId);
                    if (Number.isFinite(sequence) && sequence < lastSyncSequence) return;
                    if (Number.isFinite(sequence)) {
                        lastSyncSequence = sequence;
                    }

                    if (Number.isInteger(data.documentRevision) && data.documentRevision >= 0) {
                        currentDocumentRevision = data.documentRevision;
                    }

                    const payload = data.payload || {};
                    const root = document.querySelector('[data-cms-canvas-root="true"]');
                    const activeEl = document.activeElement;
                    const isTyping = !!(document.hasFocus() && activeEl && activeEl.isContentEditable);

                    if (typeof payload.mode === 'string') {
                        currentMode = payload.mode === 'preview' ? 'preview' : 'edit';
                        document.body.dataset.cmsBuilderMode = currentMode;
                    }

                    if (typeof payload.selectedBlockId !== 'undefined') {
                        selectedBlockId = payload.selectedBlockId;
                    }

                    if (root && !isTyping) {
                        if (payload.full === true && typeof payload.html === 'string') {
                            const scrollY = window.scrollY;
                            root.innerHTML = payload.html;
                            window.scrollTo(0, scrollY);
                        } else {
                            patchCanvasBlocks(payload);
                        }
                    }

                    if (payload.themeTokens && typeof payload.themeTokens === 'object') {
                        Object.entries(payload.themeTokens).forEach(([k, v]) => {
                            if (typeof k === 'string' && k.startsWith('--cms-') && typeof v === 'string') {
                                document.documentElement.style.setProperty(k, v);
                            }
                        });
                    }

                    if (typeof payload.css === 'string') {
                        let styleTag = document.getElementById('cms-dynamic-styles');
                        if (!styleTag) {
                            styleTag = document.createElement('style');
                            styleTag.id = 'cms-dynamic-styles';
                            document.head.appendChild(styleTag);
                        }
                        styleTag.textContent = payload.css;
                    }

                    bindEditableNodes();
                    applySelectionHighlight();
                }
            });

            const addZone = document.getElementById('cms-builder-add-zone');
            const addDefault = document.getElementById('cms-builder-add-default');
            const layoutPicker = document.getElementById('cms-builder-layout-picker');
            const flexStructures = document.getElementById('cms-builder-flexbox-structures');
            const gridStructures = document.getElementById('cms-builder-grid-structures');

            function showAddZoneView(view) {
                if (addDefault) addDefault.style.display = view === 'default' ? 'block' : 'none';
                if (layoutPicker) layoutPicker.style.display = view === 'picker' ? 'block' : 'none';
                if (flexStructures) flexStructures.style.display = view === 'flexbox' ? 'block' : 'none';
                if (gridStructures) gridStructures.style.display = view === 'grid' ? 'block' : 'none';
            }

            const structurePresets = {
                'flex-col': { type: 'flexbox', data: { direction: 'column', wrap: 'nowrap' }, slots: 1 },
                'flex-row': { type: 'flexbox', data: { direction: 'row', wrap: 'wrap' }, slots: 1 },
                'flex-50-50': { type: 'flexbox', data: { direction: 'row', wrap: 'wrap' }, slots: 2 },
                'flex-33-66': { type: 'flexbox', data: { direction: 'row', wrap: 'wrap' }, slots: 2 },
                'flex-4-col': { type: 'flexbox', data: { direction: 'row', wrap: 'wrap' }, slots: 4 },
                'flex-25-50-25': { type: 'flexbox', data: { direction: 'row', wrap: 'wrap' }, slots: 3 },
                'flex-2x2': { type: 'flexbox', data: { direction: 'row', wrap: 'wrap' }, slots: 4 },
                'flex-2-1': { type: 'flexbox', data: { direction: 'row', wrap: 'wrap' }, slots: 3 },
                'flex-1-2': { type: 'flexbox', data: { direction: 'row', wrap: 'wrap' }, slots: 2 },
                'flex-3x2': { type: 'flexbox', data: { direction: 'row', wrap: 'wrap' }, slots: 6 },
                'grid-2x1': { type: 'grid', data: { columns: 'repeat(2, minmax(0, 1fr))', gap: '1.5rem' }, slots: 2 },
                'grid-1x2': { type: 'grid', data: { columns: '1fr', gap: '1.5rem' }, slots: 2 },
                'grid-3x1': { type: 'grid', data: { columns: 'repeat(3, minmax(0, 1fr))', gap: '1.5rem' }, slots: 3 },
                'grid-1x3': { type: 'grid', data: { columns: '1fr', gap: '1.5rem' }, slots: 3 },
                'grid-2x2': { type: 'grid', data: { columns: 'repeat(2, minmax(0, 1fr))', gap: '1.5rem' }, slots: 4 },
                'grid-3x2': { type: 'grid', data: { columns: 'repeat(3, minmax(0, 1fr))', gap: '1.5rem' }, slots: 6 },
            };

            if (addZone) {
                addZone.addEventListener('click', (e) => {
                    e.stopPropagation();
                    if (e.target.closest('button[data-close-picker]')) {
                        showAddZoneView('default');
                        return;
                    }
                    if (e.target.closest('button[data-back-picker]')) {
                        showAddZoneView('picker');
                        return;
                    }
                    const openStruct = e.target.closest('button[data-open-structure]');
                    if (openStruct) {
                        showAddZoneView(openStruct.getAttribute('data-open-structure'));
                        return;
                    }
                    const structBtn = e.target.closest('button[data-pick-structure]');
                    if (structBtn) {
                        const key = structBtn.getAttribute('data-pick-structure');
                        const preset = structurePresets[key];
                        showAddZoneView('default');
                        if (preset) {
                            postToParent('add-layout', { ...preset, structure: key });
                        }
                        return;
                    }
                    const btn = e.target.closest('button[data-open-add]');
                    const tab = btn ? btn.getAttribute('data-open-add') : null;
                    if (tab === 'layout-picker') {
                        showAddZoneView('picker');
                        return;
                    }
                    if (tab === 'library') {
                        postToParent('open-add', { tab: 'library' });
                    }
                });
            }

            bindEditableNodes();
            applySelectionHighlight();
            postToParent('ready', {});
        })();
    </script>
@endsection
