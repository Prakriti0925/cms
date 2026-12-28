export const BRIDGE_CHANNEL = 'cms-builder' as const;
export const BRIDGE_PROTOCOL_VERSION = 1;

export type CanvasBridgeType =
    | 'ready'
    | 'sync'
    | 'force-sync'
    | 'select'
    | 'select-block'
    | 'clear-selection'
    | 'update-field'
    | 'open-media'
    | 'delete-block'
    | 'duplicate-block'
    | 'move-block'
    | 'reorder-block'
    | 'drop-block'
    | 'replace-block'
    | 'convert-layout'
    | 'resize-columns'
    | 'resize-block'
    | 'update-styles-batch'
    | 'z-index-action'
    | 'layer-order'
    | 'marquee-select'
    | 'move-blocks-delta'
    | 'toggle-hide-block'
    | 'add-layout'
    | 'open-add'
    | 'shortcut'
    | 'protocol-error'
    | 'error';

export interface CanvasBridgeError {
    code: string;
    message: string;
}

export interface CanvasBridgeMessage {
    channel: typeof BRIDGE_CHANNEL;
    protocolVersion: number;
    type: CanvasBridgeType;
    requestId: string;
    documentRevision: number;
    payload: Record<string, unknown>;
    error: CanvasBridgeError | null;
}

export interface CanvasBridgeMessageInit {
    channel: typeof BRIDGE_CHANNEL;
    protocolVersion: number;
    type: CanvasBridgeType;
    requestId: string;
    documentRevision: number;
    payload: Record<string, unknown>;
    error: CanvasBridgeError | null;
}

export function createBridgeMessage(init: CanvasBridgeMessageInit): CanvasBridgeMessage {
    return { ...init };
}

export function isRecord(value: unknown): value is Record<string, unknown> {
    return typeof value === 'object' && value !== null && !Array.isArray(value);
}

export function isBridgeMessage(value: unknown): value is CanvasBridgeMessage {
    if (!isRecord(value)) return false;

    return (
        value.channel === BRIDGE_CHANNEL &&
        value.protocolVersion === BRIDGE_PROTOCOL_VERSION &&
        typeof value.type === 'string' &&
        typeof value.requestId === 'string' &&
        value.requestId !== '' &&
        typeof value.documentRevision === 'number' &&
        Number.isInteger(value.documentRevision) &&
        value.documentRevision >= 0 &&
        isRecord(value.payload) &&
        (value.error === null || (isRecord(value.error) && typeof value.error.code === 'string' && typeof value.error.message === 'string'))
    );
}

export function isTrustedCanvasMessage(
    value: unknown,
    event: { origin: string; source: MessageEventSource | null },
    expectedOrigin: string,
    expectedSource: MessageEventSource | null,
): value is CanvasBridgeMessage {
    return isBridgeMessage(value) && event.origin === expectedOrigin && event.source === expectedSource;
}

/**
 * Numeric request ids are monotonically increasing for canvas updates. Ignore
 * an older response that arrives after a newer one has already been applied.
 */
export function isOlderSyncRequest(incomingRequestId: string, latestRequestId: string | null): boolean {
    if (latestRequestId === null) return false;

    const incoming = Number(incomingRequestId);
    const latest = Number(latestRequestId);

    return Number.isFinite(incoming) && Number.isFinite(latest) && incoming < latest;
}

export function responseMatchesRequest(message: CanvasBridgeMessage, requestId: string): boolean {
    return message.requestId === requestId;
}
