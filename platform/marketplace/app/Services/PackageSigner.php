<?php

namespace App\Services;

use RuntimeException;

class PackageSigner
{
    /**
     * Sign a canonical release payload using an Ed25519 private key.
     *
     * @return array{sha256: string, signature: string, kid: string}
     */
    public function signArchive(
        string $zipPath,
        string $slug,
        string $version,
        string $minCmsVersion,
        string $kid,
        string $privateKeyBase64,
    ): array {
        if (! is_file($zipPath)) {
            throw new RuntimeException('Package archive not found for signing.');
        }

        $sha256 = hash_file('sha256', $zipPath);
        if (! is_string($sha256)) {
            throw new RuntimeException('Failed to compute SHA-256 digest.');
        }

        $privateKey = base64_decode($privateKeyBase64, true);
        if ($privateKey === false || strlen($privateKey) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
            throw new RuntimeException('Invalid Ed25519 private key.');
        }

        $canonical = "{$slug}|{$version}|{$sha256}|{$minCmsVersion}|{$kid}";
        $signature = sodium_crypto_sign_detached($canonical, $privateKey);

        return [
            'sha256' => $sha256,
            'signature' => base64_encode($signature),
            'kid' => $kid,
        ];
    }
}
