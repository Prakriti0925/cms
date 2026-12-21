<?php

namespace App\Extensions;

use RuntimeException;

final class PackageVerifier
{
    /**
     * @param  array<string, string>  $trustedPublicKeys  Map of kid => base64-encoded Ed25519 public key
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
    ): void {
        if (! is_file($zipPath)) {
            throw new RuntimeException('Downloaded package archive is missing.');
        }

        $actualSha256 = hash_file('sha256', $zipPath);
        if (! is_string($actualSha256) || ! hash_equals(strtolower($expectedSha256), strtolower($actualSha256))) {
            throw new RuntimeException('Package SHA-256 checksum mismatch.');
        }

        $publicKeyB64 = $this->trustedPublicKeys[$kid] ?? null;
        if ($publicKeyB64 === null) {
            throw new RuntimeException("Unknown signing key ID: {$kid}");
        }

        $publicKey = base64_decode($publicKeyB64, true);
        $signature = base64_decode($signatureBase64, true);
        if ($publicKey === false || $signature === false) {
            throw new RuntimeException('Malformed Ed25519 key or signature encoding.');
        }

        $payload = "{$slug}|{$version}|{$actualSha256}|{$minCmsVersion}|{$kid}";
        if (! sodium_crypto_sign_verify_detached($signature, $payload, $publicKey)) {
            throw new RuntimeException('Ed25519 package signature verification failed.');
        }
    }
}
