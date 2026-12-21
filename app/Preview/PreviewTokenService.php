<?php

namespace App\Preview;

use App\Models\User;
use App\Preview\Models\PreviewConfiguration;
use App\Preview\Models\PreviewSession;
use Illuminate\Support\Str;

class PreviewTokenService
{
    /**
     * Issue a short-lived, single-session preview token and ephemeral configuration.
     *
     * @param  array<string, mixed>  $themeTokens
     * @param  array<string, mixed>  $fixturePayload
     * @param  array<string, mixed>  $overrides
     * @return array{token: string, session: PreviewSession, configuration: PreviewConfiguration}
     */
    public function issue(
        User $creator,
        string $mode = 'demo',
        string $viewport = 'desktop',
        ?string $extensionSlug = null,
        array $themeTokens = [],
        array $fixturePayload = [],
        array $overrides = [],
        int $ttlSeconds = 300,
    ): array {
        $plainToken = Str::random(64);
        $nonce = Str::random(32);

        $session = PreviewSession::query()->create([
            'token_hash' => hash('sha256', $plainToken),
            'nonce' => $nonce,
            'created_by' => $creator->getKey(),
            'extension_slug' => $extensionSlug,
            'mode' => in_array($mode, ['live', 'demo'], true) ? $mode : 'demo',
            'viewport' => in_array($viewport, ['desktop', 'tablet', 'mobile'], true) ? $viewport : 'desktop',
            'expires_at' => now()->addSeconds($ttlSeconds),
        ]);

        $configuration = $session->configuration()->create([
            'theme_tokens' => $themeTokens,
            'fixture_payload' => $fixturePayload,
            'overrides' => $overrides,
        ]);

        return [
            'token' => $plainToken,
            'session' => $session,
            'configuration' => $configuration,
        ];
    }

    /**
     * Validate and atomically consume a single-use preview token.
     */
    public function consume(string $plainToken): ?PreviewSession
    {
        if ($plainToken === '') {
            return null;
        }

        $hash = hash('sha256', $plainToken);

        $session = PreviewSession::query()
            ->with('configuration')
            ->where('token_hash', $hash)
            ->first();

        if ($session === null || $session->isExpired() || $session->isConsumed()) {
            return null;
        }

        $updated = PreviewSession::query()
            ->whereKey($session->getKey())
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        if ($updated !== 1) {
            return null;
        }

        return $session->fresh(['configuration']);
    }
}
