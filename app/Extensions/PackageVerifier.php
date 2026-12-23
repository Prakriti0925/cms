<?php

declare(strict_types=1);

namespace App\Extensions;

use RuntimeException;

final class PackageVerifier
{
    /**
     * @param  array<string, string|array<int, string>>  $trustedPublicKeys  Map of kid => base64 Ed25519 public key (or array of rotated keys)
     */
    public function __construct(
        private readonly array $trustedPublicKeys = [],
    ) {}

    public function verify(
        string $zipPath,
        string $expectedSha256,
        string $signatureBase64,
        string $kid,
        string $slug,
        string $version,
        string $minCmsVersion,
        ?string $secondarySignatureBase64 = null,
        ?string $secondaryKid = null,
    ): void {
        if (! is_file($zipPath)) {
            throw new RuntimeException('Downloaded package archive is missing.');
        }

        $actualSha256 = hash_file('sha256', $zipPath);
        if (! is_string($actualSha256) || ! hash_equals(strtolower($expectedSha256), strtolower($actualSha256))) {
            throw new RuntimeException('Package SHA-256 checksum mismatch.');
        }

        $candidates = [
            ['kid' => $kid, 'sig' => $signatureBase64],
        ];

        if ($secondarySignatureBase64 !== null && $secondarySignatureBase64 !== '' && $secondaryKid !== null && $secondaryKid !== '') {
            $candidates[] = ['kid' => $secondaryKid, 'sig' => $secondarySignatureBase64];
        }

        $foundAnyKey = false;

        foreach ($candidates as $candidate) {
            $entry = $this->trustedPublicKeys[$candidate['kid']] ?? null;
            if ($entry === null) {
                continue;
            }

            $foundAnyKey = true;
            $keys = is_array($entry) ? $entry : [$entry];
            $signature = base64_decode($candidate['sig'], true);
            if ($signature === false) {
                throw new RuntimeException('Malformed Ed25519 key or signature encoding.');
            }

            $payload = "{$slug}|{$version}|{$actualSha256}|{$minCmsVersion}|{$candidate['kid']}";

            foreach ($keys as $publicKeyB64) {
                $publicKey = base64_decode($publicKeyB64, true);
                if ($publicKey === false) {
                    throw new RuntimeException('Malformed Ed25519 key or signature encoding.');
                }

                if (sodium_crypto_sign_verify_detached($signature, $payload, $publicKey)) {
                    return;
                }
            }
        }

        if (! $foundAnyKey) {
            throw new RuntimeException("Unknown signing key ID: {$kid}");
        }

        throw new RuntimeException('Ed25519 package signature verification failed.');
    }
}
