import assert from 'node:assert/strict';
import test from 'node:test';
import {
    BRIDGE_CHANNEL,
    BRIDGE_PROTOCOL_VERSION,
    createBridgeMessage,
    isBridgeMessage,
    isOlderSyncRequest,
    isTrustedCanvasMessage,
    responseMatchesRequest,
} from './protocol.ts';

const source = { name: 'canvas-window' };

function validMessage(overrides = {}) {
    return createBridgeMessage({
        channel: BRIDGE_CHANNEL,
        protocolVersion: BRIDGE_PROTOCOL_VERSION,
        type: 'sync',
        requestId: '2',
        documentRevision: 3,
        payload: { html: '<div>safe</div>', full: true },
        error: null,
        ...overrides,
    });
}

test('accepts a complete versioned bridge message from the expected source and origin', () => {
    const message = validMessage();

    assert.equal(isBridgeMessage(message), true);
    assert.equal(isTrustedCanvasMessage(message, { origin: 'https://cms.test', source }, 'https://cms.test', source), true);
});

test('rejects the wrong origin, source, protocol version, and malformed payloads', () => {
    const message = validMessage();

    assert.equal(isTrustedCanvasMessage(message, { origin: 'https://evil.test', source }, 'https://cms.test', source), false);
    assert.equal(isTrustedCanvasMessage(message, { origin: 'https://cms.test', source: {} }, 'https://cms.test', source), false);
    assert.equal(isBridgeMessage({ ...message, protocolVersion: 999 }), false);
    assert.equal(isBridgeMessage({ ...message, requestId: '' }), false);
    assert.equal(isBridgeMessage({ ...message, documentRevision: -1 }), false);
    assert.equal(isBridgeMessage({ ...message, payload: [] }), false);
    assert.equal(isBridgeMessage({ ...message, error: { code: 12 } }), false);
});

test('rejects stale sync responses and mismatched request ids', () => {
    assert.equal(isOlderSyncRequest('2', '3'), true);
    assert.equal(isOlderSyncRequest('3', '3'), false);
    assert.equal(isOlderSyncRequest('4', '3'), false);
    assert.equal(isOlderSyncRequest('not-a-number', '3'), false);

    assert.equal(responseMatchesRequest(validMessage({ requestId: '8' }), '8'), true);
    assert.equal(responseMatchesRequest(validMessage({ requestId: '7' }), '8'), false);
});
