export type ShortcutAction =
    | 'close_modal'
    | 'save'
    | 'undo'
    | 'redo'
    | 'duplicate'
    | 'copy'
    | 'paste'
    | 'delete'
    | null;

export interface ShortcutKeyEvent {
    key: string;
    ctrlKey?: boolean;
    metaKey?: boolean;
    shiftKey?: boolean;
    altKey?: boolean;
}

export interface ShortcutContext {
    isEditableTarget: boolean;
    hasOpenModal: boolean;
    hasSelection: boolean;
}

export const KEYBOARD_SHORTCUTS_REFERENCE: Array<{ keys: string; action: string }> = [
    { keys: 'Ctrl/Cmd + Z', action: 'Undo' },
    { keys: 'Ctrl/Cmd + Shift + Z / Ctrl/Cmd + Y', action: 'Redo' },
    { keys: 'Ctrl/Cmd + S', action: 'Save draft' },
    { keys: 'Ctrl/Cmd + D', action: 'Duplicate selected block' },
    { keys: 'Ctrl/Cmd + C', action: 'Copy selected block' },
    { keys: 'Ctrl/Cmd + V', action: 'Paste copied block' },
    { keys: 'Delete / Backspace', action: 'Delete selected block' },
    { keys: 'Escape', action: 'Close active modal or cancel operation' },
];

export function isEditableElement(target: { tagName?: string; isContentEditable?: boolean } | null): boolean {
    if (!target) return false;
    const tag = (target.tagName ?? '').toUpperCase();
    return tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || Boolean(target.isContentEditable);
}

/**
 * Pure centralized keyboard shortcut resolver.
 * - Escape always closes the topmost open modal first.
 * - Ctrl/Cmd + S works even inside editable inputs.
 * - All other shortcuts are suppressed when typing in inputs or when a modal is open.
 */
export function resolveShortcutAction(e: ShortcutKeyEvent, ctx: ShortcutContext): ShortcutAction {
    const key = e.key.toLowerCase();
    const mod = Boolean(e.ctrlKey || e.metaKey);

    if (key === 'escape' && ctx.hasOpenModal) {
        return 'close_modal';
    }
    if (mod && key === 's') {
        return 'save';
    }
    if (ctx.isEditableTarget || ctx.hasOpenModal) {
        return null;
    }
    if (mod && key === 'z' && !e.shiftKey) return 'undo';
    if ((mod && key === 'z' && e.shiftKey) || (mod && key === 'y')) return 'redo';
    if (mod && key === 'd' && ctx.hasSelection) return 'duplicate';
    if (mod && key === 'c' && ctx.hasSelection) return 'copy';
    if (mod && key === 'v') return 'paste';
    if ((key === 'delete' || key === 'backspace') && ctx.hasSelection) return 'delete';
    return null;
}

/**
 * Resolves the topmost open modal name from a priority-ordered stack.
 */
export function getTopmostOpenModal(modals: Array<{ name: string; open: boolean }>): string | null {
    for (const m of modals) {
        if (m.open) return m.name;
    }
    return null;
}
