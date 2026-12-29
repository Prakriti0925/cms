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

        :where(body[data-cms-builder-canvas="true"][data-cms-builder-mode="edit"] [data-cms-block-id]) {
            position: relative;
        }

        body[data-cms-builder-canvas="true"][data-cms-builder-mode="edit"] [data-cms-block-id] {
            transition: outline-color 0.12s ease;
            outline: 1px dashed transparent;
            outline-offset: 2px;
            cursor: pointer;
        }

        body[data-cms-builder-canvas="true"][data-cms-builder-mode="edit"] [data-cms-block-id]:hover {
            outline: 2px dashed rgba(59, 130, 246, 0.7);
        }

        body[data-cms-builder-canvas="true"][data-cms-builder-mode="edit"] [data-cms-block-id][data-cms-selected="true"] {
            outline: 2px solid #2563eb;
        }

        body[data-cms-builder-canvas="true"][data-cms-builder-mode="edit"] [data-cms-block-id][data-cms-hidden="1"] {
            display: none !important;
            pointer-events: none !important;
        }

        body[data-cms-builder-canvas="true"][data-cms-builder-mode="edit"] [data-cms-block-id][data-cms-locked="1"] {
            outline: 1px dashed #f59e0b;
        }

        body[data-cms-builder-canvas="true"][data-cms-builder-mode="edit"] [data-cms-block-id][data-cms-preset-linked="1"][data-cms-selected="true"] {
            outline: 2px solid #9333ea;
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

        #cms-builder-resize-overlay {
            position: fixed;
            z-index: 9997;
            pointer-events: none;
            display: none;
            box-sizing: border-box;
        }

        .cms-resize-handle {
            position: absolute;
            width: 10px;
            height: 10px;
            background: #ffffff;
            border: 2px solid #2563eb;
            border-radius: 2px;
            pointer-events: auto;
            box-sizing: border-box;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.25);
        }

        .cms-resize-handle[data-dir="n"]  { top: -5px; left: 50%; transform: translateX(-50%); cursor: ns-resize; }
        .cms-resize-handle[data-dir="s"]  { bottom: -5px; left: 50%; transform: translateX(-50%); cursor: ns-resize; }
        .cms-resize-handle[data-dir="e"]  { right: -5px; top: 50%; transform: translateY(-50%); cursor: ew-resize; }
        .cms-resize-handle[data-dir="w"]  { left: -5px; top: 50%; transform: translateY(-50%); cursor: ew-resize; }
        .cms-resize-handle[data-dir="ne"] { top: -5px; right: -5px; cursor: nesw-resize; }
        .cms-resize-handle[data-dir="nw"] { top: -5px; left: -5px; cursor: nwse-resize; }
        .cms-resize-handle[data-dir="se"] { bottom: -5px; right: -5px; cursor: nwse-resize; }
        .cms-resize-handle[data-dir="sw"] { bottom: -5px; left: -5px; cursor: nesw-resize; }

        .cms-rotate-handle {
            position: absolute;
            top: -4px;
            right: -28px;
            width: 24px;
            height: 24px;
            border-radius: 9999px;
            background: #2563eb;
            color: #ffffff;
            border: 2px solid #ffffff;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.4);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            line-height: 1;
            pointer-events: auto;
            cursor: grab;
            user-select: none;
            -webkit-user-select: none;
            z-index: 10000;
        }
        .cms-rotate-handle:hover {
            background: #1d4ed8;
            transform: scale(1.1);
        }
        .cms-rotate-handle:active {
            cursor: grabbing;
        }
        .cms-rotate-handle:focus-visible {
            outline: 2px solid #f59e0b;
            outline-offset: 2px;
        }

        #cms-builder-group-box {
            position: fixed;
            z-index: 9996;
            pointer-events: none;
            display: none;
            border: 2px dashed #6366f1;
            border-radius: 4px;
            background: rgba(99, 102, 241, 0.04);
        }
        #cms-builder-group-rotate-handle {
            background: #6366f1;
        }
        #cms-builder-group-rotate-handle::after {
            background: #6366f1;
        }

        #cms-builder-resize-hud {
            position: fixed;
            z-index: 10000;
            display: none;
            background: #0f172a;
            color: #f8fafc;
            font-size: 11px;
            font-weight: 600;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            padding: 3px 8px;
            border-radius: 5px;
            pointer-events: none;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.3);
            white-space: nowrap;
        }

        #cms-builder-guides {
            position: fixed;
            inset: 0;
            z-index: 9996;
            pointer-events: none;
        }

        #cms-builder-marquee {
            position: fixed;
            z-index: 9999;
            display: none;
            pointer-events: none;
            border: 1.5px solid #2563eb;
            background: rgba(37, 99, 235, 0.12);
            border-radius: 3px;
        }

        #cms-builder-col-dividers {
            position: fixed;
            inset: 0;
            z-index: 9997;
            pointer-events: none;
        }

        .cms-col-divider {
            position: fixed;
            width: 8px;
            margin-left: -4px;
            cursor: col-resize;
            pointer-events: auto;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .cms-col-divider::after {
            content: "";
            width: 3px;
            height: 28px;
            border-radius: 999px;
            background: #4f46e5;
            box-shadow: 0 1px 4px rgba(15, 23, 42, 0.3);
        }

        .cms-guide-line-v {
            position: fixed;
            top: 0;
            bottom: 0;
            width: 1px;
            background: #ec4899;
            pointer-events: none;
        }

        .cms-guide-line-h {
            position: fixed;
            left: 0;
            right: 0;
            height: 1px;
            background: #ec4899;
            pointer-events: none;
        }

        .cms-guide-badge {
            position: fixed;
            z-index: 9998;
            background: #ec4899;
            color: #ffffff;
            font-size: 10px;
            font-weight: 700;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            padding: 1px 5px;
            border-radius: 4px;
            pointer-events: none;
            transform: translate(-50%, -50%);
            box-shadow: 0 2px 6px rgba(236, 72, 153, 0.35);
        }

        #cms-builder-drop-indicator {
            position: fixed;
            z-index: 9999;
            display: none;
            pointer-events: none;
            background: #2563eb;
            border-radius: 999px;
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.25);
        }

        #cms-builder-drop-indicator[data-mode="inside"] {
            background: rgba(79, 70, 229, 0.10);
            border: 2px dashed #4f46e5;
            border-radius: 6px;
            box-shadow: none;
        }

        .cms-space-handle {
            position: absolute;
            pointer-events: auto;
            border-radius: 999px;
            opacity: 0.78;
            transition: opacity 0.12s ease, transform 0.12s ease;
        }

        .cms-space-handle:hover {
            opacity: 1;
        }

        .cms-space-handle[data-kind="padding"] { background: #10b981; }
        .cms-space-handle[data-kind="margin"]  { background: #f97316; }

        .cms-space-handle[data-space="padding_top"]    { top: 4px; left: 50%; width: 22px; height: 5px; transform: translateX(-50%); cursor: ns-resize; }
        .cms-space-handle[data-space="padding_bottom"] { bottom: 4px; left: 50%; width: 22px; height: 5px; transform: translateX(-50%); cursor: ns-resize; }
        .cms-space-handle[data-space="padding_left"]   { left: 4px; top: 50%; width: 5px; height: 22px; transform: translateY(-50%); cursor: ew-resize; }
        .cms-space-handle[data-space="padding_right"]  { right: 4px; top: 50%; width: 5px; height: 22px; transform: translateY(-50%); cursor: ew-resize; }

        .cms-space-handle[data-space="margin_top"]     { top: -11px; left: calc(50% + 22px); width: 16px; height: 4px; cursor: ns-resize; }
        .cms-space-handle[data-space="margin_bottom"]  { bottom: -11px; left: calc(50% + 22px); width: 16px; height: 4px; cursor: ns-resize; }
    </style>

    <div id="cms-builder-guides" aria-hidden="true"></div>
    <div id="cms-builder-marquee" aria-hidden="true"></div>
    <div id="cms-builder-col-dividers" aria-hidden="true"></div>
    <div id="cms-builder-drop-indicator" aria-hidden="true"></div>

    <div id="cms-builder-resize-overlay" aria-hidden="true">
        <div id="cms-builder-rotate-handle" class="cms-rotate-handle" tabindex="0" role="slider" aria-label="Rotate block" title="Drag to rotate (Shift: 15° snap, Alt: free, Arrows: ±1°, Shift+Arrows: ±15°)">&#8635;</div>
        <div class="cms-resize-handle" data-dir="n" title="Resize top"></div>
        <div class="cms-resize-handle" data-dir="s" title="Resize bottom"></div>
        <div class="cms-resize-handle" data-dir="e" title="Resize right"></div>
        <div class="cms-resize-handle" data-dir="w" title="Resize left"></div>
        <div class="cms-resize-handle" data-dir="ne" title="Resize top-right (Shift: lock ratio)"></div>
        <div class="cms-resize-handle" data-dir="nw" title="Resize top-left (Shift: lock ratio)"></div>
        <div class="cms-resize-handle" data-dir="se" title="Resize bottom-right (Shift: lock ratio)"></div>
        <div class="cms-resize-handle" data-dir="sw" title="Resize bottom-left (Shift: lock ratio)"></div>
        <div class="cms-space-handle" data-kind="padding" data-space="padding_top" title="Drag padding top"></div>
        <div class="cms-space-handle" data-kind="padding" data-space="padding_bottom" title="Drag padding bottom"></div>
        <div class="cms-space-handle" data-kind="padding" data-space="padding_left" title="Drag padding left"></div>
        <div class="cms-space-handle" data-kind="padding" data-space="padding_right" title="Drag padding right"></div>
        <div class="cms-space-handle" data-kind="margin" data-space="margin_top" title="Drag margin top"></div>
        <div class="cms-space-handle" data-kind="margin" data-space="margin_bottom" title="Drag margin bottom"></div>
    </div>

    <div id="cms-builder-group-box" aria-hidden="true">
        <div id="cms-builder-group-rotate-handle" class="cms-rotate-handle" tabindex="0" role="slider" aria-label="Rotate selected group" title="Drag to rotate group around shared center (Shift: 15° snap, Alt: free)">&#8635;</div>
    </div>

    <div id="cms-builder-resize-hud" aria-live="polite"></div>

    <div id="cms-builder-rte-bar" class="cms-builder-rte-bar" role="toolbar" aria-label="Text formatting">
        <button type="button" data-cmd="bold" title="Bold">B</button>
        <button type="button" data-cmd="italic" title="Italic"><em>I</em></button>
        <button type="button" data-cmd="createLink" title="Insert Link">Link</button>
    </div>

    <div id="cms-builder-preview-toast" class="cms-builder-preview-toast"></div>

    <div id="cms-builder-block-bar" style="position: fixed; z-index: 9998; display: none; align-items: center; gap: 3px; background: #0f172a; color: #f8fafc; padding: 3px 6px; border-radius: 6px; box-shadow: 0 4px 12px rgba(0,0,0,0.25); font-size: 11px;">
        <span id="cms-builder-drag-handle" draggable="true" title="Drag to reorder" style="cursor: grab; color: #94a3b8; padding: 0 3px; font-weight: 700; letter-spacing: -1px;">&#8942;&#8942;</span>
        <span id="cms-builder-move-handle" title="Drag to move X/Y (positioned blocks)" style="display: none; cursor: move; color: #38bdf8; padding: 0 3px; font-weight: 700;">&#10019;</span>
        <span id="cms-builder-block-bar-label" style="font-weight: 700; text-transform: uppercase; padding: 0 4px; color: #93c5fd;"></span>
        <span id="cms-builder-block-bar-pos" style="display: none; font-size: 9px; font-weight: 700; text-transform: uppercase; background: #7c3aed; color: #fff; padding: 1px 4px; border-radius: 3px;"></span>
        <span id="cms-builder-block-bar-dims" style="font-family: ui-monospace, monospace; font-size: 10px; color: #cbd5e1; padding: 0 4px; border-left: 1px solid rgba(148,163,184,0.3);"></span>
        <select id="cms-builder-layout-select" title="Convert Layout (responsive)" aria-label="Convert Layout" style="background: #1e293b; color: #e2e8f0; border: 1px solid rgba(148,163,184,0.35); border-radius: 4px; font-size: 10px; padding: 1px 4px; cursor: pointer;">
            <option value="">Layout</option>
            <option value="block">Block</option>
            <option value="flex-row">Flex Row</option>
            <option value="flex-col">Flex Col</option>
            <option value="grid-2">Grid 2</option>
            <option value="grid-3">Grid 3</option>
        </select>
        <select id="cms-builder-snap-select" title="Snap-to-Grid" aria-label="Snap-to-Grid" style="background: #1e293b; color: #93c5fd; border: 1px solid rgba(148,163,184,0.35); border-radius: 4px; font-size: 10px; padding: 1px 4px; cursor: pointer;">
            <option value="0">Snap: Off</option>
            <option value="4">4px</option>
            <option value="8" selected>8px</option>
            <option value="16">16px</option>
            <option value="32">32px</option>
        </select>
        <select id="cms-builder-snap-threshold" title="Snap Threshold (2px–20px)" aria-label="Snap Threshold" style="background: #1e293b; color: #cbd5e1; border: 1px solid rgba(148,163,184,0.35); border-radius: 4px; font-size: 10px; padding: 1px 4px; cursor: pointer;">
            <option value="2">±2px</option>
            <option value="6" selected>±6px</option>
            <option value="12">±12px</option>
            <option value="20">±20px</option>
        </select>
        <span id="cms-builder-flex-bar" style="display: none; align-items: center; gap: 2px; border-left: 1px solid rgba(148,163,184,0.3); padding-left: 4px;">
            <button type="button" data-style-prop="flex_direction" data-style-val="row" title="Flex Row" style="background: transparent; border: 0; color: #e2e8f0; cursor: pointer; padding: 1px 4px; font-size: 10px;">Row</button>
            <button type="button" data-style-prop="flex_direction" data-style-val="column" title="Flex Column" style="background: transparent; border: 0; color: #e2e8f0; cursor: pointer; padding: 1px 4px; font-size: 10px;">Col</button>
            <button type="button" data-style-prop="justify_content" data-style-val="space-between" title="Justify Space Between" style="background: transparent; border: 0; color: #93c5fd; cursor: pointer; padding: 1px 4px; font-size: 10px;">Between</button>
            <button type="button" data-style-prop="justify_content" data-style-val="center" title="Justify Center" style="background: transparent; border: 0; color: #93c5fd; cursor: pointer; padding: 1px 4px; font-size: 10px;">Center</button>
            <button type="button" data-style-prop="gap" data-style-val="24px" title="Gap 24px" style="background: transparent; border: 0; color: #cbd5e1; cursor: pointer; padding: 1px 4px; font-size: 10px;">24px</button>
        </span>
        <span id="cms-builder-grid-bar" style="display: none; align-items: center; gap: 2px; border-left: 1px solid rgba(148,163,184,0.3); padding-left: 4px;">
            <button type="button" data-style-prop="grid_columns" data-style-val="repeat(2, minmax(0, 1fr))" title="2 Columns" style="background: transparent; border: 0; color: #93c5fd; cursor: pointer; padding: 1px 4px; font-size: 10px;">2c</button>
            <button type="button" data-style-prop="grid_columns" data-style-val="repeat(3, minmax(0, 1fr))" title="3 Columns" style="background: transparent; border: 0; color: #93c5fd; cursor: pointer; padding: 1px 4px; font-size: 10px;">3c</button>
            <button type="button" data-style-prop="grid_columns" data-style-val="repeat(4, minmax(0, 1fr))" title="4 Columns" style="background: transparent; border: 0; color: #93c5fd; cursor: pointer; padding: 1px 4px; font-size: 10px;">4c</button>
            <button type="button" data-style-prop="gap" data-style-val="24px" title="Grid Gap 24px" style="background: transparent; border: 0; color: #cbd5e1; cursor: pointer; padding: 1px 4px; font-size: 10px;">24px</button>
        </span>
        <button type="button" data-block-act="z-forward" title="Bring Forward (z-index +1)" style="background: transparent; border: 0; color: #cbd5e1; cursor: pointer; padding: 2px 4px; border-radius: 4px;">&#8593;</button>
        <button type="button" data-block-act="z-backward" title="Send Backward (z-index -1)" style="background: transparent; border: 0; color: #cbd5e1; cursor: pointer; padding: 2px 4px; border-radius: 4px;">&#8595;</button>
        <button type="button" data-block-act="duplicate" title="Duplicate" style="background: transparent; border: 0; color: #fff; cursor: pointer; padding: 2px 5px; border-radius: 4px;">&#10697;</button>
        <button type="button" data-block-act="replace" title="Replace Widget" style="background: transparent; border: 0; color: #93c5fd; cursor: pointer; padding: 2px 5px; border-radius: 4px;">&#8644;</button>
        <button type="button" data-block-act="hide" title="Hide / Show" style="background: transparent; border: 0; color: #cbd5e1; cursor: pointer; padding: 2px 5px; border-radius: 4px;">&#128065;</button>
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
            let multiSelectedIds = [];
            let currentDocumentRevision = 0;
            let outboundSequence = 0;
            let lastSyncSequence = -1;

            function findBlockEl(id) {
                if (!id) return null;
                return Array.from(document.querySelectorAll('[data-cms-block-id]')).find((n) => n.getAttribute('data-cms-block-id') === id) || null;
            }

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

            let colDragState = null;
            const colDividersLayer = document.getElementById('cms-builder-col-dividers');

            function positionBlockBar() {
                const bar = document.getElementById('cms-builder-block-bar');
                const overlay = document.getElementById('cms-builder-resize-overlay');
                if (!bar) return;
                if (currentMode !== 'edit' || !selectedBlockId) {
                    bar.style.display = 'none';
                    if (overlay) overlay.style.display = 'none';
                    if (colDividersLayer) colDividersLayer.innerHTML = '';
                    return;
                }
                const el = Array.from(document.querySelectorAll('[data-cms-block-id]')).find((n) => n.getAttribute('data-cms-block-id') === selectedBlockId);
                if (!el) {
                    bar.style.display = 'none';
                    if (overlay) overlay.style.display = 'none';
                    return;
                }
                const rect = el.getBoundingClientRect();
                const lbl = document.getElementById('cms-builder-block-bar-label');
                if (lbl) {
                    const parentBlock = el.parentElement ? el.parentElement.closest('[data-cms-block-id]') : null;
                    const selfType = el.getAttribute('data-cms-block-type') || 'block';
                    lbl.textContent = parentBlock
                        ? (parentBlock.getAttribute('data-cms-block-type') || 'container') + ' › ' + selfType
                        : selfType;
                }
                const dims = document.getElementById('cms-builder-block-bar-dims');
                if (dims) dims.textContent = Math.round(rect.width) + '×' + Math.round(rect.height);
                const cs = window.getComputedStyle(el);
                const posBadge = document.getElementById('cms-builder-block-bar-pos');
                const isLockedEl = el.getAttribute('data-cms-locked') === '1';
                const moveHandle = document.getElementById('cms-builder-move-handle');
                if (moveHandle) {
                    moveHandle.style.display = (!isLockedEl && (cs.position !== 'static' || multiSelectedIds.length > 1)) ? 'inline-block' : 'none';
                }
                const dragHandleEl = document.getElementById('cms-builder-drag-handle');
                if (dragHandleEl) {
                    dragHandleEl.setAttribute('draggable', isLockedEl ? 'false' : 'true');
                    dragHandleEl.style.opacity = isLockedEl ? '0.3' : '1';
                    dragHandleEl.style.cursor = isLockedEl ? 'not-allowed' : 'grab';
                }
                if (posBadge) {
                    if (cs.position === 'absolute' || cs.position === 'fixed' || cs.position === 'sticky') {
                        posBadge.textContent = cs.position === 'absolute' ? 'ABS' : cs.position.toUpperCase();
                        posBadge.style.display = 'inline-block';
                    } else {
                        posBadge.style.display = 'none';
                    }
                }
                const flexBar = document.getElementById('cms-builder-flex-bar');
                const gridBar = document.getElementById('cms-builder-grid-bar');
                if (flexBar) flexBar.style.display = (cs.display === 'flex' || cs.display === 'inline-flex') ? 'inline-flex' : 'none';
                if (gridBar) gridBar.style.display = (cs.display === 'grid' || cs.display === 'inline-grid') ? 'inline-flex' : 'none';
                bar.style.display = 'flex';
                const topPos = rect.top >= 72 ? rect.top - 64 : Math.min(window.innerHeight - 36, rect.bottom + 10);
                bar.style.top = Math.max(6, topPos) + 'px';
                bar.style.left = Math.max(96, Math.min(window.innerWidth - 96, rect.left + (rect.width / 2))) + 'px';
                bar.style.transform = 'translateX(-50%)';

                if (overlay) {
                    overlay.style.display = isLockedEl ? 'none' : 'block';
                    overlay.style.top = rect.top + 'px';
                    overlay.style.left = rect.left + 'px';
                    overlay.style.width = rect.width + 'px';
                    overlay.style.height = rect.height + 'px';
                    const rotH = document.getElementById('cms-builder-rotate-handle');
                    if (rotH) {
                        if (window.innerWidth - rect.right >= 34) {
                            rotH.style.top = '-4px';
                            rotH.style.right = '-28px';
                        } else {
                            rotH.style.top = '-26px';
                            rotH.style.right = '18px';
                        }
                    }
                }

                const groupBox = document.getElementById('cms-builder-group-box');
                if (groupBox) {
                    if (currentMode === 'edit' && multiSelectedIds.length > 1) {
                        let minL = Infinity, minT = Infinity, maxR = -Infinity, maxB = -Infinity;
                        for (const id of multiSelectedIds) {
                            const gEl = findBlockEl(id);
                            if (!gEl) continue;
                            const gr = gEl.getBoundingClientRect();
                            minL = Math.min(minL, gr.left);
                            minT = Math.min(minT, gr.top);
                            maxR = Math.max(maxR, gr.right);
                            maxB = Math.max(maxB, gr.bottom);
                        }
                        if (Number.isFinite(minL)) {
                            groupBox.style.display = 'block';
                            groupBox.style.left = minL + 'px';
                            groupBox.style.top = minT + 'px';
                            groupBox.style.width = Math.max(1, maxR - minL) + 'px';
                            groupBox.style.height = Math.max(1, maxB - minT) + 'px';
                        } else {
                            groupBox.style.display = 'none';
                        }
                    } else {
                        groupBox.style.display = 'none';
                    }
                }

                renderColumnDividers(el);
            }

            function isRowFlexBlock(el) {
                if (!el) return false;
                const type = el.getAttribute('data-cms-block-type') || '';
                const cs = window.getComputedStyle(el);
                if ((cs.display === 'flex' || cs.display === 'inline-flex') && cs.flexDirection.startsWith('row')) {
                    return true;
                }
                if (type === 'flexbox' || type === 'columns') {
                    const inner = el.firstElementChild;
                    if (inner) {
                        const ics = window.getComputedStyle(inner);
                        if (ics.flexDirection && ics.flexDirection.startsWith('column')) return false;
                    }
                    return true;
                }
                return false;
            }

            function renderColumnDividers(selectedEl) {
                if (!colDividersLayer) return;
                colDividersLayer.innerHTML = '';
                if (currentMode !== 'edit' || !selectedEl) return;

                let container = selectedEl;
                if (!isRowFlexBlock(container)) {
                    const parentBlock = selectedEl.parentElement ? selectedEl.parentElement.closest('[data-cms-block-id]') : null;
                    if (!isRowFlexBlock(parentBlock)) return;
                    container = parentBlock;
                }

                const directChildren = Array.from(container.querySelectorAll('[data-cms-block-id]')).filter(
                    (c) => c.parentElement && c.parentElement.closest('[data-cms-block-id]') === container
                );
                if (directChildren.length < 2) return;
                const containerRect = container.getBoundingClientRect();

                for (let i = 0; i < directChildren.length - 1; i++) {
                    const leftEl = directChildren[i];
                    const rightEl = directChildren[i + 1];
                    const lr = leftEl.getBoundingClientRect();
                    const rr = rightEl.getBoundingClientRect();
                    const midX = (lr.right + rr.left) / 2;

                    const div = document.createElement('div');
                    div.className = 'cms-col-divider';
                    div.setAttribute('role', 'separator');
                    div.setAttribute('aria-orientation', 'vertical');
                    div.setAttribute('aria-label', 'Resize adjacent columns');
                    div.setAttribute('tabindex', '0');
                    div.style.left = Math.round(midX) + 'px';
                    div.style.top = Math.round(Math.min(lr.top, rr.top)) + 'px';
                    div.style.height = Math.round(Math.max(lr.height, rr.height)) + 'px';

                    div.addEventListener('pointerdown', (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        const cw = Math.max(1, containerRect.width);
                        const startLeftPct = Math.round((lr.width / cw) * 100);
                        const startRightPct = Math.round((rr.width / cw) * 100);
                        colDragState = {
                            leftEl,
                            rightEl,
                            leftId: leftEl.getAttribute('data-cms-block-id'),
                            rightId: rightEl.getAttribute('data-cms-block-id'),
                            startX: e.clientX,
                            containerW: cw,
                            startLeftPct,
                            startRightPct,
                            origLeftBasis: leftEl.style.flexBasis,
                            origRightBasis: rightEl.style.flexBasis,
                            nextLeftPct: startLeftPct,
                            nextRightPct: startRightPct,
                        };
                        if (div.setPointerCapture) {
                            try { div.setPointerCapture(e.pointerId); } catch (_) {}
                        }
                    });

                    div.addEventListener('keydown', (e) => {
                        if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
                        e.preventDefault();
                        const cw = Math.max(1, containerRect.width);
                        const curL = Math.round((lr.width / cw) * 100);
                        const curR = Math.round((rr.width / cw) * 100);
                        const total = Math.max(30, Math.min(100, curL + curR));
                        const delta = e.key === 'ArrowRight' ? 5 : -5;
                        const nextL = Math.min(total - 15, Math.max(15, curL + delta));
                        const nextR = total - nextL;
                        postToParent('resize-columns', {
                            leftId: leftEl.getAttribute('data-cms-block-id'),
                            rightId: rightEl.getAttribute('data-cms-block-id'),
                            leftPct: nextL,
                            rightPct: nextR,
                        });
                    });

                    colDividersLayer.appendChild(div);
                }
            }

            window.addEventListener('pointermove', (e) => {
                if (!colDragState) return;
                const s = colDragState;
                const deltaPct = ((e.clientX - s.startX) / s.containerW) * 100;
                const total = Math.max(30, Math.min(100, s.startLeftPct + s.startRightPct));
                const nextL = Math.round(Math.min(total - 15, Math.max(15, s.startLeftPct + deltaPct)));
                const nextR = Math.round(total - nextL);
                s.nextLeftPct = nextL;
                s.nextRightPct = nextR;
                s.leftEl.style.flexBasis = nextL + '%';
                s.rightEl.style.flexBasis = nextR + '%';
                if (resizeHud) {
                    resizeHud.textContent = nextL + '% | ' + nextR + '%';
                    resizeHud.style.display = 'block';
                    resizeHud.style.left = Math.min(window.innerWidth - 110, Math.max(8, e.clientX + 12)) + 'px';
                    resizeHud.style.top = Math.min(window.innerHeight - 32, Math.max(8, e.clientY + 12)) + 'px';
                }
            });

            function finishColDrag(cancel) {
                if (!colDragState) return;
                const s = colDragState;
                colDragState = null;
                if (resizeHud) resizeHud.style.display = 'none';
                if (cancel) {
                    s.leftEl.style.flexBasis = s.origLeftBasis;
                    s.rightEl.style.flexBasis = s.origRightBasis;
                    return;
                }
                postToParent('resize-columns', {
                    leftId: s.leftId,
                    rightId: s.rightId,
                    leftPct: s.nextLeftPct,
                    rightPct: s.nextRightPct,
                });
            }

            window.addEventListener('pointerup', () => finishColDrag(false));
            window.addEventListener('pointercancel', () => finishColDrag(true));
            window.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && colDragState) {
                    e.preventDefault();
                    e.stopPropagation();
                    finishColDrag(true);
                }
            }, true);

            // Freeform Pointer X/Y Move Handle (single positioned block OR multi-selected blocks)
            let freeMoveState = null;
            const moveHandleEl = document.getElementById('cms-builder-move-handle');
            if (moveHandleEl) {
                moveHandleEl.addEventListener('pointerdown', (e) => {
                    if (currentMode !== 'edit' || !selectedBlockId) return;
                    const el = Array.from(document.querySelectorAll('[data-cms-block-id]')).find((n) => n.getAttribute('data-cms-block-id') === selectedBlockId);
                    if (!el) return;
                    const cs = window.getComputedStyle(el);
                    const isGroup = multiSelectedIds.length > 1 && multiSelectedIds.includes(selectedBlockId);
                    if (!isGroup && cs.position === 'static') return;
                    e.preventDefault();
                    e.stopPropagation();
                    if (document.activeElement && document.activeElement.isContentEditable && typeof document.activeElement.blur === 'function') {
                        document.activeElement.blur();
                    }

                    const targetIds = isGroup ? multiSelectedIds.slice() : [selectedBlockId];
                    const items = targetIds.map((id) => {
                        const node = Array.from(document.querySelectorAll('[data-cms-block-id]')).find((n) => n.getAttribute('data-cms-block-id') === id);
                        if (!node) return null;
                        const ncs = window.getComputedStyle(node);
                        return {
                            id,
                            el: node,
                            startLeft: Number.parseFloat(node.style.left || ncs.left || '0') || 0,
                            startTop: Number.parseFloat(node.style.top || ncs.top || '0') || 0,
                            origLeft: node.style.left,
                            origTop: node.style.top,
                            origPos: node.style.position,
                            wasStatic: ncs.position === 'static',
                        };
                    }).filter(Boolean);

                    freeMoveState = {
                        isGroup,
                        blockId: selectedBlockId,
                        items,
                        startX: e.clientX,
                        startY: e.clientY,
                        dx: 0,
                        dy: 0,
                        snapTargets: collectSnapTargets(el),
                    };
                    if (moveHandleEl.setPointerCapture) {
                        try { moveHandleEl.setPointerCapture(e.pointerId); } catch (_) {}
                    }
                });
            }

            window.addEventListener('pointermove', (e) => {
                if (!freeMoveState) return;
                const s = freeMoveState;
                const dx = snapPx(e.clientX - s.startX, e.altKey);
                const dy = snapPx(e.clientY - s.startY, e.altKey);
                s.dx = dx;
                s.dy = dy;
                for (const it of s.items) {
                    if (it.wasStatic) it.el.style.position = 'relative';
                    it.el.style.left = (it.startLeft + dx) + 'px';
                    it.el.style.top = (it.startTop + dy) + 'px';
                }
                positionBlockBar();

                if (resizeHud) {
                    const primary = s.items[0];
                    const label = s.isGroup
                        ? s.items.length + ' blocks · Δ(' + dx + ', ' + dy + ')px'
                        : 'X: ' + (primary.startLeft + dx) + 'px, Y: ' + (primary.startTop + dy) + 'px';
                    resizeHud.textContent = label;
                    resizeHud.style.display = 'block';
                    resizeHud.style.left = Math.min(window.innerWidth - 160, Math.max(8, e.clientX + 12)) + 'px';
                    resizeHud.style.top = Math.min(window.innerHeight - 32, Math.max(8, e.clientY + 12)) + 'px';
                }
            });

            function finishFreeMove(cancel) {
                if (!freeMoveState) return;
                const s = freeMoveState;
                freeMoveState = null;
                clearGuides();
                if (resizeHud) resizeHud.style.display = 'none';
                if (cancel) {
                    for (const it of s.items) {
                        it.el.style.left = it.origLeft;
                        it.el.style.top = it.origTop;
                        it.el.style.position = it.origPos;
                    }
                    positionBlockBar();
                    return;
                }
                if (s.dx !== 0 || s.dy !== 0) {
                    if (s.isGroup) {
                        postToParent('move-blocks-delta', {
                            ids: s.items.map((it) => it.id),
                            deltaX: s.dx,
                            deltaY: s.dy,
                        });
                    } else {
                        const primary = s.items[0];
                        postToParent('update-styles-batch', {
                            blockId: primary.id,
                            styles: { left: (primary.startLeft + s.dx) + 'px', top: (primary.startTop + s.dy) + 'px' },
                        });
                    }
                }
            }

            window.addEventListener('pointerup', () => finishFreeMove(false));
            window.addEventListener('pointercancel', () => finishFreeMove(true));
            window.addEventListener('blur', () => {
                finishFreeMove(true);
                finishResize(true);
            });
            window.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && freeMoveState) {
                    e.preventDefault();
                    e.stopPropagation();
                    finishFreeMove(true);
                }
            }, true);

            // Direct Canvas Resizing + Visual Alignment Guides + Spacing Handles
            let resizeState = null;
            let spaceState = null;
            const resizeOverlay = document.getElementById('cms-builder-resize-overlay');
            const resizeHud = document.getElementById('cms-builder-resize-hud');
            const guidesLayer = document.getElementById('cms-builder-guides');

            function clearGuides() {
                if (guidesLayer) guidesLayer.innerHTML = '';
            }

            function renderGuides(xLines, yLines) {
                if (!guidesLayer) return;
                guidesLayer.innerHTML = '';
                xLines.forEach((x) => {
                    const d = document.createElement('div');
                    d.className = 'cms-guide-line-v';
                    d.style.left = Math.round(x) + 'px';
                    guidesLayer.appendChild(d);
                });
                yLines.forEach((y) => {
                    const d = document.createElement('div');
                    d.className = 'cms-guide-line-h';
                    d.style.top = Math.round(y) + 'px';
                    guidesLayer.appendChild(d);
                });
            }

            function collectSnapTargets(el) {
                const xs = [];
                const ys = [];
                const parent = el.parentElement;
                if (parent) {
                    const pr = parent.getBoundingClientRect();
                    xs.push(pr.left, pr.right, pr.left + pr.width / 2);
                    ys.push(pr.top, pr.bottom, pr.top + pr.height / 2);
                }
                document.querySelectorAll('[data-cms-block-id]').forEach((sib) => {
                    if (sib === el || el.contains(sib) || sib.contains(el)) return;
                    const sr = sib.getBoundingClientRect();
                    xs.push(sr.left, sr.right, sr.left + sr.width / 2);
                    ys.push(sr.top, sr.bottom, sr.top + sr.height / 2);
                });
                return { xs, ys };
            }

            let currentSnapGrid = 8;
            const snapSelect = document.getElementById('cms-builder-snap-select');
            if (snapSelect) {
                snapSelect.addEventListener('click', (e) => e.stopPropagation());
                snapSelect.addEventListener('change', (e) => {
                    e.stopPropagation();
                    currentSnapGrid = Number(snapSelect.value) || 0;
                });
            }

            // Marquee Drag-Box Selection on empty canvas space
            let marqueeState = null;
            const marqueeEl = document.getElementById('cms-builder-marquee');
            document.addEventListener('pointerdown', (e) => {
                if (currentMode !== 'edit' || e.button !== 0) return;
                if (e.target.closest('[data-cms-block-id], #cms-builder-block-bar, #cms-builder-resize-overlay, #cms-builder-col-dividers, #cms-builder-add-zone')) return;
                marqueeState = { startX: e.clientX, startY: e.clientY, active: false, shift: e.shiftKey, mod: e.ctrlKey || e.metaKey };
            });
            window.addEventListener('pointermove', (e) => {
                if (!marqueeState) return;
                const dx = e.clientX - marqueeState.startX;
                const dy = e.clientY - marqueeState.startY;
                if (!marqueeState.active && Math.hypot(dx, dy) > 6) marqueeState.active = true;
                if (!marqueeState.active || !marqueeEl) return;
                const left = Math.min(marqueeState.startX, e.clientX);
                const top = Math.min(marqueeState.startY, e.clientY);
                const width = Math.abs(dx);
                const height = Math.abs(dy);
                marqueeEl.style.display = 'block';
                marqueeEl.style.left = left + 'px';
                marqueeEl.style.top = top + 'px';
                marqueeEl.style.width = width + 'px';
                marqueeEl.style.height = height + 'px';
            });
            window.addEventListener('pointerup', (e) => {
                if (!marqueeState) return;
                const s = marqueeState;
                marqueeState = null;
                if (marqueeEl) marqueeEl.style.display = 'none';
                if (!s.active) return;
                const mRect = {
                    left: Math.min(s.startX, e.clientX),
                    top: Math.min(s.startY, e.clientY),
                    right: Math.max(s.startX, e.clientX),
                    bottom: Math.max(s.startY, e.clientY),
                };
                const matched = Array.from(document.querySelectorAll('[data-cms-canvas-root="true"] > [data-cms-block-id]'))
                    .filter((el) => {
                        const r = el.getBoundingClientRect();
                        return mRect.left < r.right && mRect.right > r.left && mRect.top < r.bottom && mRect.bottom > r.top;
                    })
                    .map((el) => el.getAttribute('data-cms-block-id'))
                    .filter(Boolean);
                const mode = s.shift ? 'add' : (s.mod ? 'toggle' : 'replace');
                if (mode === 'replace') multiSelectedIds = matched.slice();
                else if (mode === 'add') multiSelectedIds = Array.from(new Set([...multiSelectedIds, ...matched]));
                else {
                    const set = new Set(multiSelectedIds);
                    matched.forEach((id) => { if (set.has(id)) set.delete(id); else set.add(id); });
                    multiSelectedIds = Array.from(set);
                }
                if (multiSelectedIds.length > 0) {
                    selectedBlockId = multiSelectedIds[0];
                    applySelectionHighlight();
                }
                postToParent('marquee-select', { ids: matched, mode });
            });

            function snapPx(val, disableSnap) {
                if (disableSnap || currentSnapGrid <= 0) return Math.round(val);
                return Math.round(val / currentSnapGrid) * currentSnapGrid;
            }

            if (resizeOverlay) {
                resizeOverlay.addEventListener('pointerdown', (e) => {
                    const spaceHandle = e.target.closest('.cms-space-handle');
                    if (spaceHandle && currentMode === 'edit' && selectedBlockId) {
                        const el = Array.from(document.querySelectorAll('[data-cms-block-id]')).find((n) => n.getAttribute('data-cms-block-id') === selectedBlockId);
                        if (!el) return;
                        e.preventDefault();
                        e.stopPropagation();
                        const prop = spaceHandle.getAttribute('data-space') || 'padding_top';
                        const cssProp = prop.replace(/_([a-z])/g, (_, c) => c.toUpperCase());
                        const cs = window.getComputedStyle(el);
                        const startVal = Number.parseFloat(cs[cssProp] || '0') || 0;
                        spaceState = {
                            el,
                            blockId: selectedBlockId,
                            prop,
                            cssProp,
                            startX: e.clientX,
                            startY: e.clientY,
                            startVal,
                            origInline: el.style[cssProp],
                            nextVal: null,
                        };
                        if (spaceHandle.setPointerCapture) {
                            try { spaceHandle.setPointerCapture(e.pointerId); } catch (_) {}
                        }
                        return;
                    }

                    const handle = e.target.closest('.cms-resize-handle');
                    if (!handle || currentMode !== 'edit' || !selectedBlockId) return;
                    const el = Array.from(document.querySelectorAll('[data-cms-block-id]')).find((n) => n.getAttribute('data-cms-block-id') === selectedBlockId);
                    if (!el) return;
                    e.preventDefault();
                    e.stopPropagation();

                    const rect = el.getBoundingClientRect();
                    const dir = handle.getAttribute('data-dir') || 'se';
                    resizeState = {
                        el,
                        blockId: selectedBlockId,
                        dir,
                        startX: e.clientX,
                        startY: e.clientY,
                        startW: rect.width,
                        startH: rect.height,
                        ratio: rect.height > 0 ? rect.width / rect.height : 1,
                        origWidth: el.style.width,
                        origHeight: el.style.height,
                        snapTargets: collectSnapTargets(el),
                        nextW: null,
                        nextH: null,
                    };
                    if (handle.setPointerCapture) {
                        try { handle.setPointerCapture(e.pointerId); } catch (_) {}
                    }
                });
            }

            window.addEventListener('pointermove', (e) => {
                if (spaceState) {
                    const s = spaceState;
                    const isHorizontal = s.prop.endsWith('_left') || s.prop.endsWith('_right');
                    const delta = isHorizontal ? (e.clientX - s.startX) : (e.clientY - s.startY);
                    const signed = (s.prop.endsWith('_right') || s.prop.endsWith('_bottom')) ? -delta : delta;
                    const raw = s.startVal + signed;
                    const snapped = e.altKey ? Math.round(raw) : Math.round(raw / 4) * 4;
                    const clamped = s.prop.startsWith('padding_') ? Math.max(0, snapped) : Math.max(-120, snapped);
                    s.el.style[s.cssProp] = clamped + 'px';
                    s.nextVal = clamped;
                    positionBlockBar();
                    if (resizeHud) {
                        resizeHud.textContent = s.prop.replace('_', ' ') + ': ' + clamped + 'px';
                        resizeHud.style.display = 'block';
                        resizeHud.style.left = Math.min(window.innerWidth - 150, Math.max(8, e.clientX + 12)) + 'px';
                        resizeHud.style.top = Math.min(window.innerHeight - 32, Math.max(8, e.clientY + 12)) + 'px';
                    }
                    return;
                }

                if (!resizeState) return;
                const s = resizeState;
                const dx = e.clientX - s.startX;
                const dy = e.clientY - s.startY;
                const mul = e.altKey ? 2 : 1;
                const disableSnap = false;
                const isCorner = s.dir.length === 2;

                let newW = null;
                let newH = null;

                if (s.dir.includes('e')) newW = Math.max(32, snapPx(s.startW + dx * mul, disableSnap));
                if (s.dir.includes('w')) newW = Math.max(32, snapPx(s.startW - dx * mul, disableSnap));
                if (s.dir.includes('s')) newH = Math.max(24, snapPx(s.startH + dy * mul, disableSnap));
                if (s.dir.includes('n')) newH = Math.max(24, snapPx(s.startH - dy * mul, disableSnap));

                if (isCorner && e.shiftKey && newW !== null) {
                    newH = Math.max(24, Math.round(newW / s.ratio));
                }

                if (newW !== null) {
                    s.el.style.width = newW + 'px';
                    s.nextW = newW;
                }
                if (newH !== null) {
                    s.el.style.height = newH + 'px';
                    s.nextH = newH;
                }

                const rect = s.el.getBoundingClientRect();
                const matchedX = [];
                const matchedY = [];
                if (!disableSnap && s.snapTargets) {
                    const edgesX = [rect.left, rect.right, rect.left + rect.width / 2];
                    for (const tx of s.snapTargets.xs) {
                        if (edgesX.some((ex) => Math.abs(ex - tx) <= 6)) matchedX.push(tx);
                    }
                    const edgesY = [rect.top, rect.bottom, rect.top + rect.height / 2];
                    for (const ty of s.snapTargets.ys) {
                        if (edgesY.some((ey) => Math.abs(ey - ty) <= 6)) matchedY.push(ty);
                    }
                }
                renderGuides(matchedX.slice(0, 3), matchedY.slice(0, 3));

                positionBlockBar();
                if (resizeHud) {
                    const ratioTxt = rect.height > 0 ? (rect.width / rect.height).toFixed(2) : '1.00';
                    const lockTxt = isCorner && e.shiftKey ? ' · locked' : '';
                    resizeHud.textContent = Math.round(rect.width) + ' × ' + Math.round(rect.height) + ' px · ' + s.dir.toUpperCase() + ' (' + ratioTxt + ')' + lockTxt;
                    resizeHud.style.display = 'block';
                    resizeHud.style.left = Math.min(window.innerWidth - 190, Math.max(8, e.clientX + 12)) + 'px';
                    resizeHud.style.top = Math.min(window.innerHeight - 32, Math.max(8, e.clientY + 12)) + 'px';
                }
            });

            function finishResize(cancel) {
                clearGuides();
                if (spaceState) {
                    const s = spaceState;
                    spaceState = null;
                    if (resizeHud) resizeHud.style.display = 'none';
                    if (cancel) {
                        s.el.style[s.cssProp] = s.origInline;
                        positionBlockBar();
                        return;
                    }
                    if (s.nextVal !== null) {
                        const styles = {};
                        styles[s.prop] = s.nextVal + 'px';
                        postToParent('update-styles-batch', { blockId: s.blockId, styles });
                    }
                    return;
                }
                if (!resizeState) return;
                const s = resizeState;
                resizeState = null;
                if (resizeHud) resizeHud.style.display = 'none';

                if (cancel) {
                    s.el.style.width = s.origWidth;
                    s.el.style.height = s.origHeight;
                    positionBlockBar();
                    return;
                }

                const payload = { blockId: s.blockId };
                if (s.nextW !== null) payload.width = s.nextW + 'px';
                if (s.nextH !== null) payload.height = s.nextH + 'px';
                if (payload.width || payload.height) {
                    postToParent('resize-block', payload);
                }
            }

            window.addEventListener('pointerup', () => finishResize(false));
            window.addEventListener('pointercancel', () => finishResize(true));
            window.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && (resizeState || spaceState)) {
                    e.preventDefault();
                    e.stopPropagation();
                    finishResize(true);
                }
            }, true);

            // Phase 41.1 — On-Canvas Rotation Handle (pointer drag + keyboard)
            const ROTATE_SNAP_ANGLES = [0, 15, 30, 45, 90, 180, 270, 360];
            let rotateState = null;

            function parseMatrixRotationDeg(el) {
                const inline = el.style.transform || '';
                const m = inline.match(/rotate\(\s*(-?[0-9.]+)deg\s*\)/i);
                if (m) return Number(m[1]) || 0;
                const csTr = window.getComputedStyle(el).transform;
                if (!csTr || csTr === 'none') return 0;
                const vals = csTr.match(/matrix\(([^)]+)\)/);
                if (!vals) return 0;
                const parts = vals[1].split(',').map((n) => parseFloat(n.trim()));
                if (parts.length < 2 || Number.isNaN(parts[0]) || Number.isNaN(parts[1])) return 0;
                return Math.round((Math.atan2(parts[1], parts[0]) * 180) / Math.PI);
            }

            function mergeRotateTransform(existing, deg) {
                const clean = (existing || '').replace(/\brotate\(\s*-?[0-9.]+deg\s*\)/gi, '').replace(/\s+/g, ' ').trim();
                const rounded = Math.round(deg * 10) / 10;
                if (rounded === 0) return clean;
                return clean ? clean + ' rotate(' + rounded + 'deg)' : 'rotate(' + rounded + 'deg)';
            }

            function snapRotationDeg(deg, shiftKey, altKey) {
                if (altKey) return { angle: Math.round(deg), snapped: false };
                if (shiftKey) {
                    const s = Math.round(deg / 15) * 15;
                    return { angle: Object.is(s, -0) ? 0 : s, snapped: true };
                }
                for (let i = 0; i < ROTATE_SNAP_ANGLES.length; i++) {
                    const t = ROTATE_SNAP_ANGLES[i];
                    if (Math.abs(deg - t) <= 4) return { angle: t, snapped: true };
                    if (t > 0 && Math.abs(deg + t) <= 4) return { angle: -t, snapped: true };
                }
                return { angle: Math.round(deg), snapped: false };
            }

            function finishRotate(cancel) {
                if (!rotateState) return;
                const s = rotateState;
                rotateState = null;
                if (resizeHud) resizeHud.style.display = 'none';
                if (cancel) {
                    s.el.style.transform = s.origInlineTransform;
                    positionBlockBar();
                    return;
                }
                if (s.nextTransform !== null) {
                    postToParent('update-styles-batch', {
                        blockId: s.blockId,
                        styles: { transform: s.nextTransform },
                    });
                }
            }

            const rotateHandleEl = document.getElementById('cms-builder-rotate-handle');
            if (rotateHandleEl) {
                rotateHandleEl.addEventListener('pointerdown', (e) => {
                    if (currentMode !== 'edit' || !selectedBlockId || e.button !== 0) return;
                    const el = findBlockEl(selectedBlockId);
                    if (!el || el.getAttribute('data-cms-locked') === '1') return;
                    e.preventDefault();
                    e.stopPropagation();
                    const rect = el.getBoundingClientRect();
                    const cx = rect.left + rect.width / 2;
                    const cy = rect.top + rect.height / 2;
                    const startPtrAngle = ((Math.atan2(e.clientY - cy, e.clientX - cx) * 180) / Math.PI + 90 + 360) % 360;
                    const initialDeg = parseMatrixRotationDeg(el);
                    rotateState = {
                        blockId: selectedBlockId,
                        el,
                        cx,
                        cy,
                        startPtrAngle,
                        initialDeg,
                        origInlineTransform: el.style.transform || '',
                        currentDeg: initialDeg,
                        nextTransform: null,
                    };
                    if (rotateHandleEl.setPointerCapture) {
                        try { rotateHandleEl.setPointerCapture(e.pointerId); } catch (_) {}
                    }
                    if (resizeHud) {
                        resizeHud.textContent = initialDeg + '°';
                        resizeHud.style.display = 'block';
                        resizeHud.style.left = Math.min(window.innerWidth - 120, Math.max(8, e.clientX + 12)) + 'px';
                        resizeHud.style.top = Math.min(window.innerHeight - 32, Math.max(8, e.clientY + 12)) + 'px';
                    }
                });

                rotateHandleEl.addEventListener('keydown', (e) => {
                    if (currentMode !== 'edit' || !selectedBlockId) return;
                    const el = findBlockEl(selectedBlockId);
                    if (!el) return;
                    if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') {
                        e.preventDefault();
                        e.stopPropagation();
                        const step = e.shiftKey ? 15 : 1;
                        const cur = parseMatrixRotationDeg(el);
                        const nextDeg = cur + (e.key === 'ArrowRight' ? step : -step);
                        const nextTr = mergeRotateTransform(el.style.transform || '', nextDeg);
                        el.style.transform = nextTr;
                        if (resizeHud) {
                            resizeHud.textContent = nextDeg + '°';
                            resizeHud.style.display = 'block';
                        }
                        postToParent('update-styles-batch', {
                            blockId: selectedBlockId,
                            styles: { transform: nextTr },
                        });
                    } else if (e.key === 'Enter' && rotateState) {
                        e.preventDefault();
                        e.stopPropagation();
                        finishRotate(false);
                    } else if (e.key === 'Escape' && rotateState) {
                        e.preventDefault();
                        e.stopPropagation();
                        finishRotate(true);
                    }
                });
            }

            window.addEventListener('pointermove', (e) => {
                if (!rotateState) return;
                const s = rotateState;
                const curPtrAngle = ((Math.atan2(e.clientY - s.cy, e.clientX - s.cx) * 180) / Math.PI + 90 + 360) % 360;
                let delta = curPtrAngle - s.startPtrAngle;
                if (delta > 180) delta -= 360;
                if (delta < -180) delta += 360;
                const rawDeg = s.initialDeg + delta;
                const snapped = snapRotationDeg(rawDeg, e.shiftKey, e.altKey);
                s.currentDeg = snapped.angle;
                s.nextTransform = mergeRotateTransform(s.origInlineTransform, snapped.angle);
                s.el.style.transform = s.nextTransform;
                if (resizeHud) {
                    resizeHud.textContent = snapped.angle + '°' + (snapped.snapped ? ' (snap)' : '');
                    resizeHud.style.left = Math.min(window.innerWidth - 130, Math.max(8, e.clientX + 12)) + 'px';
                    resizeHud.style.top = Math.min(window.innerHeight - 32, Math.max(8, e.clientY + 12)) + 'px';
                }
            });

            window.addEventListener('pointerup', () => finishRotate(false));
            window.addEventListener('pointercancel', () => finishRotate(true));
            window.addEventListener('blur', () => finishRotate(true));
            window.addEventListener('keydown', (e) => {
                if (!rotateState) return;
                if (e.key === 'Escape') {
                    e.preventDefault();
                    e.stopPropagation();
                    finishRotate(true);
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    e.stopPropagation();
                    finishRotate(false);
                }
            }, true);

            // Phase 41.2 — Multi-Selection Group Rotation Handle
            let groupRotateState = null;

            function finishGroupRotate(cancel) {
                if (!groupRotateState) return;
                const s = groupRotateState;
                groupRotateState = null;
                if (resizeHud) resizeHud.style.display = 'none';
                if (cancel) {
                    for (const item of s.items) {
                        item.el.style.left = item.origLeft;
                        item.el.style.top = item.origTop;
                        item.el.style.position = item.origPosition;
                        item.el.style.transform = item.origTransform;
                    }
                    positionBlockBar();
                    return;
                }
                if (s.deltaDeg !== 0) {
                    postToParent('rotate-blocks-group', {
                        ids: s.items.map((it) => it.id),
                        angle: s.deltaDeg,
                        center: { x: s.cx, y: s.cy },
                        rects: s.items.map((it) => ({
                            id: it.id,
                            left: it.rect.left,
                            top: it.rect.top,
                            width: it.rect.width,
                            height: it.rect.height,
                        })),
                    });
                }
            }

            const groupRotateHandleEl = document.getElementById('cms-builder-group-rotate-handle');
            if (groupRotateHandleEl) {
                groupRotateHandleEl.addEventListener('pointerdown', (e) => {
                    if (currentMode !== 'edit' || multiSelectedIds.length < 2 || e.button !== 0) return;
                    e.preventDefault();
                    e.stopPropagation();
                    const items = [];
                    let minL = Infinity, minT = Infinity, maxR = -Infinity, maxB = -Infinity;
                    for (const id of multiSelectedIds) {
                        const el = findBlockEl(id);
                        if (!el) continue;
                        const rect = el.getBoundingClientRect();
                        minL = Math.min(minL, rect.left);
                        minT = Math.min(minT, rect.top);
                        maxR = Math.max(maxR, rect.right);
                        maxB = Math.max(maxB, rect.bottom);
                        const cs = window.getComputedStyle(el);
                        items.push({
                            id,
                            el,
                            rect,
                            baseLeft: parseFloat(cs.left) || 0,
                            baseTop: parseFloat(cs.top) || 0,
                            origLeft: el.style.left || '',
                            origTop: el.style.top || '',
                            origPosition: el.style.position || '',
                            origTransform: el.style.transform || '',
                            initialDeg: parseMatrixRotationDeg(el),
                        });
                    }
                    if (items.length < 2) return;
                    const cx = (minL + maxR) / 2;
                    const cy = (minT + maxB) / 2;
                    const startPtrAngle = ((Math.atan2(e.clientY - cy, e.clientX - cx) * 180) / Math.PI + 90 + 360) % 360;
                    groupRotateState = { items, cx, cy, startPtrAngle, deltaDeg: 0 };
                    if (groupRotateHandleEl.setPointerCapture) {
                        try { groupRotateHandleEl.setPointerCapture(e.pointerId); } catch (_) {}
                    }
                    if (resizeHud) {
                        resizeHud.textContent = 'Group: 0°';
                        resizeHud.style.display = 'block';
                        resizeHud.style.left = Math.min(window.innerWidth - 140, Math.max(8, e.clientX + 12)) + 'px';
                        resizeHud.style.top = Math.min(window.innerHeight - 32, Math.max(8, e.clientY + 12)) + 'px';
                    }
                });
            }

            window.addEventListener('pointermove', (e) => {
                if (!groupRotateState) return;
                const s = groupRotateState;
                const curPtrAngle = ((Math.atan2(e.clientY - s.cy, e.clientX - s.cx) * 180) / Math.PI + 90 + 360) % 360;
                let rawDelta = curPtrAngle - s.startPtrAngle;
                if (rawDelta > 180) rawDelta -= 360;
                if (rawDelta < -180) rawDelta += 360;
                const snapped = snapRotationDeg(rawDelta, e.shiftKey, e.altKey);
                s.deltaDeg = snapped.angle;
                const rad = (snapped.angle * Math.PI) / 180;
                const cos = Math.cos(rad);
                const sin = Math.sin(rad);
                for (const item of s.items) {
                    const icx = item.rect.left + item.rect.width / 2;
                    const icy = item.rect.top + item.rect.height / 2;
                    const rx = icx - s.cx;
                    const ry = icy - s.cy;
                    const ncx = s.cx + rx * cos - ry * sin;
                    const ncy = s.cy + rx * sin + ry * cos;
                    const dx = Math.round(ncx - icx);
                    const dy = Math.round(ncy - icy);
                    if (!item.el.style.position || item.el.style.position === 'static') {
                        item.el.style.position = 'relative';
                    }
                    item.el.style.left = (item.baseLeft + dx) + 'px';
                    item.el.style.top = (item.baseTop + dy) + 'px';
                    item.el.style.transform = mergeRotateTransform(item.origTransform, item.initialDeg + snapped.angle);
                }
                if (resizeHud) {
                    resizeHud.textContent = 'Group: ' + snapped.angle + '°' + (snapped.snapped ? ' (snap)' : '');
                    resizeHud.style.left = Math.min(window.innerWidth - 150, Math.max(8, e.clientX + 12)) + 'px';
                    resizeHud.style.top = Math.min(window.innerHeight - 32, Math.max(8, e.clientY + 12)) + 'px';
                }
            });

            window.addEventListener('pointerup', () => finishGroupRotate(false));
            window.addEventListener('pointercancel', () => finishGroupRotate(true));
            window.addEventListener('blur', () => finishGroupRotate(true));
            window.addEventListener('keydown', (e) => {
                if (!groupRotateState) return;
                if (e.key === 'Escape') {
                    e.preventDefault();
                    e.stopPropagation();
                    finishGroupRotate(true);
                }
            }, true);

            let draggingBlockId = null;
            let dragSnapTargets = null;
            let dropTargetInfo = null;
            const dropIndicator = document.getElementById('cms-builder-drop-indicator');
            const CONTAINER_TYPES = new Set(['div_block', 'flexbox', 'grid', 'columns', 'section']);

            function clearDropIndicator() {
                dropTargetInfo = null;
                clearGuides();
                if (dropIndicator) dropIndicator.style.display = 'none';
            }

            const dragHandle = document.getElementById('cms-builder-drag-handle');
            if (dragHandle) {
                dragHandle.addEventListener('dragstart', (e) => {
                    if (!selectedBlockId) return;
                    if (document.activeElement && document.activeElement.isContentEditable && typeof document.activeElement.blur === 'function') {
                        document.activeElement.blur();
                    }
                    draggingBlockId = selectedBlockId;
                    const draggedEl = Array.from(document.querySelectorAll('[data-cms-block-id]')).find((n) => n.getAttribute('data-cms-block-id') === selectedBlockId);
                    dragSnapTargets = draggedEl ? collectSnapTargets(draggedEl) : null;
                    if (e.dataTransfer) {
                        e.dataTransfer.effectAllowed = 'move';
                        e.dataTransfer.setData('text/plain', selectedBlockId);
                    }
                });
                dragHandle.addEventListener('dragend', () => {
                    draggingBlockId = null;
                    dragSnapTargets = null;
                    clearDropIndicator();
                });
            }

            document.addEventListener('dragover', (e) => {
                if (!draggingBlockId) return;
                // Smooth edge autoscroll
                if (e.clientY < 56) window.scrollBy(0, -14);
                else if (e.clientY > window.innerHeight - 56) window.scrollBy(0, 14);

                const targetEl = e.target.closest('[data-cms-block-id]');
                if (!targetEl) {
                    clearDropIndicator();
                    return;
                }
                const targetId = targetEl.getAttribute('data-cms-block-id');
                if (!targetId || targetId === draggingBlockId) {
                    clearDropIndicator();
                    return;
                }
                e.preventDefault();

                const rect = targetEl.getBoundingClientRect();
                if (!e.altKey && dragSnapTargets) {
                    const gx = [rect.left, rect.right, rect.left + rect.width / 2].filter((x) =>
                        dragSnapTargets.xs.some((tx) => Math.abs(x - tx) <= 6)
                    );
                    const gy = [rect.top, rect.bottom].filter((y) =>
                        dragSnapTargets.ys.some((ty) => Math.abs(y - ty) <= 6)
                    );
                    renderGuides(gx.slice(0, 3), gy.slice(0, 2));
                    if (guidesLayer) {
                        const draggedEl = Array.from(document.querySelectorAll('[data-cms-block-id]')).find((n) => n.getAttribute('data-cms-block-id') === draggingBlockId);
                        if (draggedEl) {
                            const dr = draggedEl.getBoundingClientRect();
                            const distY = Math.round(Math.max(0, dr.top >= rect.bottom ? dr.top - rect.bottom : rect.top - dr.bottom));
                            const badge = document.createElement('div');
                            badge.className = 'cms-guide-badge';
                            badge.textContent = distY + 'px';
                            badge.style.left = Math.round(rect.left + rect.width / 2) + 'px';
                            badge.style.top = Math.round(dr.top >= rect.bottom ? (rect.bottom + dr.top) / 2 : (dr.bottom + rect.top) / 2) + 'px';
                            guidesLayer.appendChild(badge);
                        }
                    }
                } else {
                    clearGuides();
                }
                const relX = (e.clientX - rect.left) / Math.max(1, rect.width);
                const relY = (e.clientY - rect.top) / Math.max(1, rect.height);
                const targetType = targetEl.getAttribute('data-cms-block-type') || '';
                const parentCs = targetEl.parentElement ? window.getComputedStyle(targetEl.parentElement) : null;
                const isHorizontalFlex = Boolean(
                    parentCs &&
                    (parentCs.display === 'flex' || parentCs.display === 'inline-flex') &&
                    parentCs.flexDirection.startsWith('row')
                );
                const isGridParent = Boolean(
                    parentCs && (parentCs.display === 'grid' || parentCs.display === 'inline-grid')
                );

                let position = (isHorizontalFlex ? relX : relY) < 0.5 ? 'before' : 'after';
                let gridCell = null;
                if (targetType === 'grid' && relY >= 0.15 && relY <= 0.85) {
                    const tcs = window.getComputedStyle(targetEl);
                    const innerGrid = targetEl.firstElementChild ? window.getComputedStyle(targetEl.firstElementChild) : null;
                    const tplCols = (tcs.display === 'grid' ? tcs.gridTemplateColumns : (innerGrid?.gridTemplateColumns || '')).trim();
                    const colCount = tplCols && tplCols !== 'none' ? Math.max(1, Math.min(6, tplCols.split(/\s+/).length)) : 2;
                    const col = Math.min(colCount, Math.max(1, Math.floor(relX * colCount) + 1));
                    position = 'grid-cell';
                    gridCell = { col, row: 1, colCount };
                } else if (CONTAINER_TYPES.has(targetType) && relY >= 0.25 && relY <= 0.75) {
                    position = 'inside';
                } else if (!isHorizontalFlex && !CONTAINER_TYPES.has(targetType) && relY >= 0.2 && relY <= 0.8) {
                    if (relX < 0.18) position = 'left';
                    else if (relX > 0.82) position = 'right';
                }

                dropTargetInfo = gridCell
                    ? { targetId, position: 'grid-cell', col: gridCell.col, row: gridCell.row }
                    : { targetId, position };
                if (dropIndicator) {
                    const isVerticalLine = isHorizontalFlex || position === 'left' || position === 'right';
                    dropIndicator.setAttribute('data-mode', position === 'inside' || position === 'grid-cell' ? 'inside' : (isGridParent ? 'grid-cell' : (isVerticalLine ? 'vertical' : 'horizontal')));
                    dropIndicator.style.display = 'block';
                    if (position === 'grid-cell' && gridCell) {
                        const cellW = rect.width / gridCell.colCount;
                        dropIndicator.style.left = Math.round(rect.left + (gridCell.col - 1) * cellW) + 'px';
                        dropIndicator.style.top = Math.round(rect.top) + 'px';
                        dropIndicator.style.width = Math.round(cellW) + 'px';
                        dropIndicator.style.height = Math.round(rect.height) + 'px';
                    } else if (position === 'inside') {
                        dropIndicator.style.left = rect.left + 'px';
                        dropIndicator.style.top = rect.top + 'px';
                        dropIndicator.style.width = rect.width + 'px';
                        dropIndicator.style.height = rect.height + 'px';
                    } else if (isVerticalLine) {
                        const onLeft = position === 'before' || position === 'left';
                        dropIndicator.style.left = (onLeft ? rect.left - 2 : rect.right - 1) + 'px';
                        dropIndicator.style.top = rect.top + 'px';
                        dropIndicator.style.width = '3px';
                        dropIndicator.style.height = rect.height + 'px';
                    } else {
                        dropIndicator.style.left = rect.left + 'px';
                        dropIndicator.style.top = (position === 'before' ? rect.top - 2 : rect.bottom - 1) + 'px';
                        dropIndicator.style.width = rect.width + 'px';
                        dropIndicator.style.height = '3px';
                    }
                }
            });

            document.addEventListener('drop', (e) => {
                if (!draggingBlockId || !dropTargetInfo) {
                    draggingBlockId = null;
                    clearDropIndicator();
                    return;
                }
                e.preventDefault();
                postToParent('drop-block', {
                    draggedId: draggingBlockId,
                    targetId: dropTargetInfo.targetId,
                    position: dropTargetInfo.position,
                    col: dropTargetInfo.col,
                    row: dropTargetInfo.row,
                    duplicate: Boolean(e.altKey),
                });
                draggingBlockId = null;
                clearDropIndicator();
            });

            window.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && draggingBlockId) {
                    draggingBlockId = null;
                    clearDropIndicator();
                }
            }, true);

            const layoutSelect = document.getElementById('cms-builder-layout-select');
            if (layoutSelect) {
                layoutSelect.addEventListener('click', (e) => e.stopPropagation());
                layoutSelect.addEventListener('change', (e) => {
                    e.stopPropagation();
                    const mode = layoutSelect.value;
                    if (mode && selectedBlockId) {
                        postToParent('convert-layout', { blockId: selectedBlockId, mode });
                    }
                    layoutSelect.value = '';
                });
            }

            const blockBar = document.getElementById('cms-builder-block-bar');
            if (blockBar) {
                blockBar.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const styleBtn = e.target.closest('button[data-style-prop]');
                    if (styleBtn && selectedBlockId) {
                        const prop = styleBtn.getAttribute('data-style-prop');
                        const val = styleBtn.getAttribute('data-style-val');
                        if (prop && val) {
                            const styles = {};
                            styles[prop] = val;
                            postToParent('update-styles-batch', { blockId: selectedBlockId, styles });
                        }
                        return;
                    }
                    const btn = e.target.closest('button[data-block-act]');
                    if (!btn || !selectedBlockId) return;
                    const act = btn.getAttribute('data-block-act');
                    if (act === 'delete') postToParent('delete-block', { blockId: selectedBlockId });
                    else if (act === 'duplicate') postToParent('duplicate-block', { blockId: selectedBlockId });
                    else if (act === 'replace') postToParent('replace-block', { blockId: selectedBlockId });
                    else if (act === 'hide') postToParent('toggle-hide-block', { blockId: selectedBlockId });
                    else if (act === 'z-forward') postToParent('z-index-action', { blockId: selectedBlockId, action: 'forward' });
                    else if (act === 'z-backward') postToParent('z-index-action', { blockId: selectedBlockId, action: 'backward' });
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
                } else if (mod && !inEditable && event.key === ']') {
                    event.preventDefault();
                    if (selectedBlockId) postToParent('layer-order', { blockId: selectedBlockId, action: 'forward' });
                } else if (mod && !inEditable && event.key === '[') {
                    event.preventDefault();
                    if (selectedBlockId) postToParent('layer-order', { blockId: selectedBlockId, action: 'backward' });
                } else if (mod && !inEditable && event.key.toLowerCase() === 'a') {
                    event.preventDefault();
                    const allRootIds = Array.from(document.querySelectorAll('[data-cms-canvas-root="true"] > [data-cms-block-id]'))
                        .map((el) => el.getAttribute('data-cms-block-id'))
                        .filter(Boolean);
                    if (allRootIds.length > 0) postToParent('marquee-select', { ids: allRootIds, mode: 'replace' });
                } else if (mod && !inEditable && event.shiftKey && event.key.toLowerCase() === 'z') {
                    event.preventDefault();
                    postToParent('shortcut', { action: 'redo' });
                } else if (mod && !inEditable && event.key.toLowerCase() === 'z') {
                    event.preventDefault();
                    postToParent('shortcut', { action: 'undo' });
                } else if (!inEditable && currentMode === 'edit' && selectedBlockId && (event.key === 'ArrowUp' || event.key === 'ArrowDown' || event.key === 'ArrowLeft' || event.key === 'ArrowRight')) {
                    const tag = (document.activeElement?.tagName || '').toLowerCase();
                    if (tag !== 'input' && tag !== 'textarea' && tag !== 'select' && !document.activeElement?.classList.contains('cms-col-divider')) {
                        const el = Array.from(document.querySelectorAll('[data-cms-block-id]')).find((n) => n.getAttribute('data-cms-block-id') === selectedBlockId);
                        if (el) {
                            const cs = window.getComputedStyle(el);
                            if (cs.position !== 'static') {
                                event.preventDefault();
                                const step = event.shiftKey ? 10 : 1;
                                const curLeft = Number.parseFloat(el.style.left || cs.left || '0') || 0;
                                const curTop = Number.parseFloat(el.style.top || cs.top || '0') || 0;
                                const nextLeft = Math.round(curLeft + (event.key === 'ArrowRight' ? step : event.key === 'ArrowLeft' ? -step : 0));
                                const nextTop = Math.round(curTop + (event.key === 'ArrowDown' ? step : event.key === 'ArrowUp' ? -step : 0));
                                el.style.left = nextLeft + 'px';
                                el.style.top = nextTop + 'px';
                                positionBlockBar();
                                if (resizeHud) {
                                    const r = el.getBoundingClientRect();
                                    resizeHud.textContent = 'X: ' + nextLeft + 'px, Y: ' + nextTop + 'px';
                                    resizeHud.style.display = 'block';
                                    resizeHud.style.left = Math.min(window.innerWidth - 130, Math.max(8, r.left + 8)) + 'px';
                                    resizeHud.style.top = Math.min(window.innerHeight - 32, Math.max(8, r.top + 8)) + 'px';
                                    clearTimeout(resizeHud._nudgeTimer);
                                    resizeHud._nudgeTimer = setTimeout(() => { resizeHud.style.display = 'none'; }, 1200);
                                }
                                postToParent('update-styles-batch', {
                                    blockId: selectedBlockId,
                                    styles: { left: nextLeft + 'px', top: nextTop + 'px' },
                                });
                            }
                        }
                    }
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
