<?php

declare(strict_types=1);

namespace App\Extensions;

use App\Extensions\Exceptions\ExtensionInstallException;
use App\Extensions\Models\Extension;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use ZipArchive;

class RemotePackageInstaller
{
    public function __construct(
        private readonly PackageVerifier $verifier,
        private readonly StagedExtensionInstaller $installer,
    ) {}

    public function install(
        string $slug,
        User $actor,
        string $licenseKey,
        ?string $bearerToken = null,
        ?string $targetBasePath = null,
        ?string $stagingBasePath = null,
        ?string $backupsBasePath = null,
    ): Extension {
        $tempDirectory = storage_path('app/tmp/remote-'.Str::uuid()->toString());
        File::ensureDirectoryExists($tempDirectory);

        try {
            $release = $this->fetchRelease($slug, $licenseKey, $bearerToken);
            $archivePath = $this->downloadArchive($release, $tempDirectory);
            $extractPath = $tempDirectory.DIRECTORY_SEPARATOR.'package';
            File::ensureDirectoryExists($extractPath);

            try {
                $this->verifier->verify(
                    $archivePath,
                    $release['sha256'],
                    $release['ed25519_sig'],
                    $release['kid'],
                    $release['slug'],
                    $release['version'],
                    $release['min_cms_version'],
                );
            } catch (RuntimeException $exception) {
                throw new ExtensionInstallException(
                    'Package verification failed: '.$exception->getMessage(),
                    0,
                    $exception,
                );
            }

            $this->extractSafely($archivePath, $extractPath);

            return $this->installer->install(
                $extractPath,
                $actor,
                $targetBasePath,
                $stagingBasePath,
                $backupsBasePath,
            );
        } catch (ExtensionInstallException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw new ExtensionInstallException(
                'Remote package install failed: '.$exception->getMessage(),
                0,
                $exception,
            );
        } finally {
            if (File::isDirectory($tempDirectory)) {
                File::deleteDirectory($tempDirectory);
            }
        }
    }

    /**
     * @return array{slug: string, version: string, sha256: string, ed25519_sig: string, kid: string, min_cms_version: string, download_url: string}
     */
    private function fetchRelease(string $slug, string $licenseKey, ?string $bearerToken): array
    {
        $baseUrl = rtrim((string) config('cms.marketplace_url'), '/');
        $request = Http::acceptJson()->timeout(15);

        if ($licenseKey !== '') {
            $request = $request->withHeaders(['X-License-Key' => $licenseKey]);
        }

        $token = trim((string) ($bearerToken ?? config('cms.marketplace_token', '')));
        if ($token !== '') {
            $request = $request->withToken($token);
        }

        $response = $request->get($baseUrl.'/api/v1/releases/'.rawurlencode($slug).'/latest');

        if (! $response->successful()) {
            $message = is_string($response->json('error')) ? $response->json('error') : 'HTTP '.$response->status();

            throw new ExtensionInstallException("Marketplace release request failed: {$message}");
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            throw new ExtensionInstallException('Marketplace returned an invalid release response.');
        }

        foreach (['slug', 'version', 'sha256', 'ed25519_sig', 'kid', 'download_url'] as $field) {
            if (! isset($payload[$field]) || ! is_string($payload[$field]) || trim($payload[$field]) === '') {
                throw new ExtensionInstallException("Marketplace release response is missing \"{$field}\".");
            }
        }

        if ($payload['slug'] !== $slug) {
            throw new ExtensionInstallException('Marketplace returned a release for a different product.');
        }

        return [
            'slug' => $payload['slug'],
            'version' => $payload['version'],
            'sha256' => $payload['sha256'],
            'ed25519_sig' => $payload['ed25519_sig'],
            'kid' => $payload['kid'],
            'min_cms_version' => is_string($payload['min_cms_version'] ?? null) ? $payload['min_cms_version'] : '1.0.0',
            'download_url' => $payload['download_url'],
        ];
    }

    /**
     * @param  array{slug: string, version: string, sha256: string, ed25519_sig: string, kid: string, min_cms_version: string, download_url: string}  $release
     */
    private function downloadArchive(array $release, string $tempDirectory): string
    {
        $response = Http::timeout(120)
            ->withOptions(['stream' => true])
            ->get($release['download_url']);

        if (! $response->successful()) {
            throw new ExtensionInstallException('Marketplace package download failed (HTTP '.$response->status().').');
        }

        $archivePath = $tempDirectory.DIRECTORY_SEPARATOR.'package.zip';
        $output = fopen($archivePath, 'wb');
        if ($output === false) {
            throw new ExtensionInstallException('Unable to create a temporary package file.');
        }

        $body = $response->toPsrResponse()->getBody();

        try {
            while (! $body->eof()) {
                $chunk = $body->read(8192);
                if ($chunk === '' && $body->eof()) {
                    break;
                }
                if (fwrite($output, $chunk) === false) {
                    throw new ExtensionInstallException('Unable to write the downloaded package.');
                }
            }
        } finally {
            fclose($output);
        }

        if (! is_file($archivePath) || filesize($archivePath) === 0) {
            throw new ExtensionInstallException('Marketplace returned an empty package archive.');
        }

        return $archivePath;
    }

    private function extractSafely(string $archivePath, string $destination): void
    {
        $zip = new ZipArchive();
        $opened = $zip->open($archivePath);

        if ($opened !== true) {
            throw new ExtensionInstallException('Downloaded package is not a valid ZIP archive.');
        }

        try {
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $name = $zip->getNameIndex($index);
                if (! is_string($name) || $name === '') {
                    throw new ExtensionInstallException('Package archive contains an unnamed entry.');
                }

                $this->assertSafeEntry($zip, $index, $name);

                $relative = str_replace('\\', '/', $name);
                $target = $destination.DIRECTORY_SEPARATOR.$relative;

                if (str_ends_with($relative, '/')) {
                    File::ensureDirectoryExists($target);

                    continue;
                }

                File::ensureDirectoryExists(dirname($target));

                $contents = $zip->getFromIndex($index);
                if ($contents === false) {
                    throw new ExtensionInstallException("Unable to extract package entry \"{$name}\".");
                }

                if (file_put_contents($target, $contents) === false) {
                    throw new ExtensionInstallException("Unable to write package entry \"{$name}\".");
                }
            }
        } finally {
            $zip->close();
        }
    }

    private function assertSafeEntry(ZipArchive $zip, int $index, string $name): void
    {
        if (str_contains($name, "\0")) {
            throw new ExtensionInstallException('Package archive contains an invalid entry name.');
        }

        $normalized = str_replace('\\', '/', $name);

        if (
            str_starts_with($normalized, '/')
            || preg_match('/^[A-Za-z]:/', $normalized) === 1
            || in_array('..', explode('/', $normalized), true)
        ) {
            throw new ExtensionInstallException("Package archive contains an unsafe path: {$name}");
        }

        $operatingSystem = 0;
        $attributes = 0;

        if ($zip->getExternalAttributesIndex($index, $operatingSystem, $attributes)) {
            $mode = ($attributes >> 16) & 0170000;
            $isSymlink = $operatingSystem === ZipArchive::OPSYS_UNIX && $mode === 0120000;

            if ($isSymlink) {
                throw new ExtensionInstallException("Package archive contains a symbolic link: {$name}");
            }
        }
    }
}
