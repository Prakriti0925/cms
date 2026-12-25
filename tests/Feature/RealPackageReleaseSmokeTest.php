<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Enums\Role;
use App\Extensions\Exceptions\ExtensionInstallException;
use App\Extensions\Models\Extension;
use App\Extensions\PackageVerifier;
use App\Extensions\RemotePackageInstaller;
use App\Extensions\StagedExtensionInstaller;
use App\Models\User;
use FilesystemIterator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;
use ZipArchive;

class RealPackageReleaseSmokeTest extends TestCase
{
    use RefreshDatabase;

    private string $sandboxDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sandboxDir = storage_path('app/tmp/real-release-smoke-'.uniqid('', true));
        File::ensureDirectoryExists($this->sandboxDir);
    }

    protected function tearDown(): void
    {
        if (File::isDirectory($this->sandboxDir)) {
            File::deleteDirectory($this->sandboxDir);
        }

        parent::tearDown();
    }

    public function test_real_commercial_packages_sign_verify_and_install_end_to_end(): void
    {
        if (! extension_loaded('sodium')) {
            $this->markTestSkipped('ext-sodium is required for Ed25519 package verification.');
        }

        config()->set('cms.marketplace_url', 'http://127.0.0.1:8001');

        $admin = User::factory()->create(['role' => Role::Administrator]);
        $keyPair = sodium_crypto_sign_keypair();
        $secretKey = sodium_crypto_sign_secretkey($keyPair);
        $publicKeyB64 = base64_encode(sodium_crypto_sign_publickey($keyPair));
        $kid = 'mkt-2026-01';

        $verifier = new PackageVerifier([$kid => $publicKeyB64]);
        $remoteInstaller = new RemotePackageInstaller($verifier, app(StagedExtensionInstaller::class));

        $packages = [
            'apex-agency-theme' => base_path('product-packages/apex-agency-theme'),
            'pro-blocks-pack' => base_path('product-packages/pro-blocks-pack'),
        ];

        $httpResponses = [];
        foreach ($packages as $slug => $sourceDir) {
            $zipPath = $this->buildDeterministicZip($sourceDir, $this->sandboxDir.DIRECTORY_SEPARATOR."{$slug}-1.0.0.zip");
            $sha256 = (string) hash_file('sha256', $zipPath);
            $payload = "{$slug}|1.0.0|{$sha256}|1.0.0|{$kid}";
            $sigB64 = base64_encode(sodium_crypto_sign_detached($payload, $secretKey));
            $downloadUrl = "http://127.0.0.1:8001/api/v1/releases/download/1/{$slug}";

            $httpResponses["http://127.0.0.1:8001/api/v1/releases/{$slug}/latest"] = Http::response([
                'slug' => $slug,
                'version' => '1.0.0',
                'sha256' => $sha256,
                'ed25519_sig' => $sigB64,
                'kid' => $kid,
                'min_cms_version' => '1.0.0',
                'download_url' => $downloadUrl,
            ], 200);

            $httpResponses[$downloadUrl] = Http::response((string) file_get_contents($zipPath), 200, [
                'Content-Type' => 'application/zip',
            ]);
        }

        Http::fake($httpResponses);

        $targetDir = $this->sandboxDir.DIRECTORY_SEPARATOR.'installed';
        $stagingDir = $this->sandboxDir.DIRECTORY_SEPARATOR.'staging';
        $backupsDir = $this->sandboxDir.DIRECTORY_SEPARATOR.'backups';

        foreach (array_keys($packages) as $slug) {
            $extension = $remoteInstaller->install(
                $slug,
                $admin,
                'KEY-TEST-1234',
                null,
                $targetDir,
                $stagingDir,
                $backupsDir,
            );

            $this->assertSame($slug, $extension->slug);
            $this->assertSame('1.0.0', $extension->version);
            $this->assertSame('active', $extension->status);
            $this->assertFileExists($targetDir.DIRECTORY_SEPARATOR.$slug.DIRECTORY_SEPARATOR.'manifest.json');
        }
    }

    public function test_corrupted_archive_is_rejected_without_overwriting_existing_installation(): void
    {
        if (! extension_loaded('sodium')) {
            $this->markTestSkipped('ext-sodium is required for Ed25519 package verification.');
        }

        config()->set('cms.marketplace_url', 'http://127.0.0.1:8001');

        $admin = User::factory()->create(['role' => Role::Administrator]);
        $keyPair = sodium_crypto_sign_keypair();
        $publicKeyB64 = base64_encode(sodium_crypto_sign_publickey($keyPair));
        $kid = 'mkt-2026-01';

        Extension::query()->create([
            'slug' => 'apex-agency-theme',
            'name' => 'Apex Agency Theme',
            'type' => 'theme',
            'version' => '1.0.0',
            'status' => 'active',
            'manifest' => ['slug' => 'apex-agency-theme', 'version' => '1.0.0'],
            'installed_by' => $admin->getKey(),
            'installed_at' => now(),
        ]);

        Http::fake([
            'http://127.0.0.1:8001/api/v1/releases/apex-agency-theme/latest' => Http::response([
                'slug' => 'apex-agency-theme',
                'version' => '1.0.1',
                'sha256' => str_repeat('a', 64),
                'ed25519_sig' => base64_encode(str_repeat('b', SODIUM_CRYPTO_SIGN_BYTES)),
                'kid' => $kid,
                'min_cms_version' => '1.0.0',
                'download_url' => 'http://127.0.0.1:8001/api/v1/releases/download/1/corrupt',
            ], 200),
            'http://127.0.0.1:8001/api/v1/releases/download/1/corrupt' => Http::response('not-a-valid-zip', 200),
        ]);

        $verifier = new PackageVerifier([$kid => $publicKeyB64]);
        $remoteInstaller = new RemotePackageInstaller($verifier, app(StagedExtensionInstaller::class));

        $targetDir = $this->sandboxDir.DIRECTORY_SEPARATOR.'installed';
        $stagingDir = $this->sandboxDir.DIRECTORY_SEPARATOR.'staging';
        $backupsDir = $this->sandboxDir.DIRECTORY_SEPARATOR.'backups';

        try {
            $remoteInstaller->install(
                'apex-agency-theme',
                $admin,
                'KEY-TEST-1234',
                null,
                $targetDir,
                $stagingDir,
                $backupsDir,
            );
            $this->fail('Expected ExtensionInstallException for corrupted archive.');
        } catch (ExtensionInstallException $exception) {
            $this->assertStringContainsString('SHA-256', $exception->getMessage());
        }

        // Existing installed extension remains untouched at v1.0.0.
        $existing = Extension::query()->where('slug', 'apex-agency-theme')->firstOrFail();
        $this->assertSame('1.0.0', $existing->version);
        $this->assertSame('active', $existing->status);
    }

    private function buildDeterministicZip(string $sourceDir, string $zipPath): string
    {
        $zip = new ZipArchive;
        $opened = $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $this->assertTrue($opened === true, "Failed to open zip at {$zipPath}");

        $files = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($sourceDir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY,
        );

        foreach ($iterator as $file) {
            if ($file->isLink()) {
                continue;
            }
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($sourceDir) + 1));
            $files[$relative] = $file->getPathname();
        }

        ksort($files);
        foreach ($files as $relative => $absolute) {
            $zip->addFile($absolute, $relative);
        }

        $zip->close();

        return $zipPath;
    }
}
