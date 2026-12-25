const FOCUSABLE_SELECTOR = [
    'a[href]',
    'button:not([disabled])',
    'input:not([disabled]):not([type="hidden"])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    '[tabindex]:not([tabindex="-1"])',
].join(', ');

export function getFocusableElements(container: HTMLElement | null): HTMLElement[] {
    if (!container) return [];
    return Array.from(container.querySelectorAll<HTMLElement>(FOCUSABLE_SELECTOR)).filter(
        (el) => el.offsetParent !== null && !el.hasAttribute('aria-hidden'),
    );
}

export function focusFirstIn(container: HTMLElement | null): void {
    const items = getFocusableElements(container);
    if (items.length > 0) {
        items[0].focus();
    } else if (container) {
        container.focus();
    }
}

export function trapFocusKeydown(event: KeyboardEvent, container: HTMLElement | null): void {
    if (event.key !== 'Tab' || !container) return;

    const items = getFocusableElements(container);
    if (items.length === 0) {
        event.preventDefault();
        return;
    }

    const first = items[0];
    const last = items[items.length - 1];
    const active = document.activeElement as HTMLElement | null;

    if (event.shiftKey) {
        if (!active || active === first || !container.contains(active)) {
            event.preventDefault();
            last.focus();
        }
    } else if (!active || active === last || !container.contains(active)) {
        event.preventDefault();
        first.focus();
    }
}
