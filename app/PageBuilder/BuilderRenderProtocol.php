<?php

namespace App\PageBuilder;

/**
 * Shared contract for server-rendered builder HTML and the iframe bridge.
 *
 * The HTTP endpoints and the postMessage channel use the same envelope so the
 * editor can correlate responses, compare document revisions, and surface
 * structured errors instead of parsing arbitrary strings.
 */
final class BuilderRenderProtocol
{
    public const CHANNEL = 'cms-builder';

    public const VERSION = 1;

    /**
     * @param  array<string, mixed>  $payload
     * @param  array{code: string, message: string}|null  $error
     * @return array<string, mixed>
     */
    public static function envelope(
        string $type,
        string $requestId,
        int $documentRevision,
        array $payload = [],
        ?array $error = null,
    ): array {
        return [
            'channel' => self::CHANNEL,
            'protocolVersion' => self::VERSION,
            'type' => $type,
            'requestId' => $requestId,
            'documentRevision' => $documentRevision,
            'payload' => $payload,
            'error' => $error,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function error(
        string $requestId,
        int $documentRevision,
        string $code,
        string $message,
    ): array {
        return self::envelope('error', $requestId, $documentRevision, [], [
            'code' => $code,
            'message' => $message,
        ]);
    }
}
