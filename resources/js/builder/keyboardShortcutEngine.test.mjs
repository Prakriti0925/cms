import test from 'node:test';
import assert from 'node:assert/strict';
import {
    isEditableElement,
    resolveShortcutAction,
    getTopmostOpenModal,
    KEYBOARD_SHORTCUTS_REFERENCE,
} from './keyboardShortcutEngine.ts';

test('resolveShortcutAction handles undo, redo, save, duplicate, copy, paste, and delete', () => {
    const ctx = { isEditableTarget: false, hasOpenModal: false, hasSelection: true };
    assert.equal(resolveShortcutAction({ key: 'z', ctrlKey: true }, ctx), 'undo');
    assert.equal(resolveShortcutAction({ key: 'z', metaKey: true, shiftKey: true }, ctx), 'redo');
    assert.equal(resolveShortcutAction({ key: 'y', ctrlKey: true }, ctx), 'redo');
    assert.equal(resolveShortcutAction({ key: 's', ctrlKey: true }, ctx), 'save');
    assert.equal(resolveShortcutAction({ key: 'd', ctrlKey: true }, ctx), 'duplicate');
    assert.equal(resolveShortcutAction({ key: 'c', ctrlKey: true }, ctx), 'copy');
    assert.equal(resolveShortcutAction({ key: 'v', ctrlKey: true }, ctx), 'paste');
    assert.equal(resolveShortcutAction({ key: 'Delete' }, ctx), 'delete');
    assert.ok(KEYBOARD_SHORTCUTS_REFERENCE.length >= 8);
});

test('resolveShortcutAction protects editable inputs and prioritizes Escape modal dismissal', () => {
    assert.equal(isEditableElement({ tagName: 'INPUT' }), true);
    assert.equal(isEditableElement({ tagName: 'DIV', isContentEditable: true }), true);
    assert.equal(isEditableElement({ tagName: 'DIV', isContentEditable: false }), false);

    // Inside input: Ctrl+Z and Delete must NOT hijack typing, but Ctrl+S still saves
    const inInput = { isEditableTarget: true, hasOpenModal: false, hasSelection: true };
    assert.equal(resolveShortcutAction({ key: 'z', ctrlKey: true }, inInput), null);
    assert.equal(resolveShortcutAction({ key: 'Backspace' }, inInput), null);
    assert.equal(resolveShortcutAction({ key: 's', ctrlKey: true }, inInput), 'save');

    // Open modal: Escape closes modal even when typing in modal search input; Delete is blocked
    const inModal = { isEditableTarget: true, hasOpenModal: true, hasSelection: true };
    assert.equal(resolveShortcutAction({ key: 'Escape' }, inModal), 'close_modal');
    assert.equal(resolveShortcutAction({ key: 'Delete' }, inModal), null);

    // Nested modal priority
    assert.equal(
        getTopmostOpenModal([
            { name: 'confirm', open: false },
            { name: 'styleLibrary', open: true },
            { name: 'designSystem', open: true },
        ]),
        'styleLibrary',
    );
});
