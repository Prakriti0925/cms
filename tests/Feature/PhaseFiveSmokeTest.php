<?php

namespace Tests\Feature;

use App\Core\Enums\Role;
use App\Extensions\CompatibilityChecker;
use App\Extensions\ExtensionManifest;
use App\Extensions\PackageVerifier;
use App\Extensions\StagedExtensionInstaller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PhaseFiveSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_flagship_packages_pass_manifest_validation_compatibility_and_staged_install(): void
    {
        $admin = User::factory()->create(['role' => Role::Administrator]);
        $checker = app(CompatibilityChecker::class);

        $themePath = base_path('product-packages/apex-agency-theme');
        $blocksPath = base_path('product-packages/pro-blocks-pack');

        $themeManifest = ExtensionManifest::fromJson(File::get($themePath.'/manifest.json'));
        $blocksManifest = ExtensionManifest::fromJson(File::get($blocksPath.'/manifest.json'));

        $this->assertTrue($checker->check($themeManifest)->compatible);
        $this->assertTrue($checker->check($blocksManifest)->compatible);

        // Verify Ed25519 + SHA-256 signing & verification round-trip on flagship theme manifest.
        $keypair = sodium_crypto_sign_keypair();
        $publicKeyB64 = base64_encode(sodium_crypto_sign_publickey($keypair));
        $secretKey = sodium_crypto_sign_secretkey($keypair);

        $archive = storage_path('framework/testing/apex-smoke-'.uniqid().'.zip');
        File::ensureDirectoryExists(dirname($archive));
        File::put($archive, File::get($themePath.'/manifest.json'));

        $sha256 = hash_file('sha256', $archive);
        $canonical = "apex-agency-theme|1.0.0|{$sha256}|^1.0|mkt-2026-01";
        $sigB64 = base64_encode(sodium_crypto_sign_detached($canonical, $secretKey));

        (new PackageVerifier(['mkt-2026-01' => $publicKeyB64]))
            ->verify($archive, $sha256, $sigB64, 'mkt-2026-01', 'apex-agency-theme', '1.0.0', '^1.0');
        File::delete($archive);

        // Install flagship theme into isolated temp directories via StagedExtensionInstaller.
        $tempRoot = storage_path('framework/testing/phase5-'.uniqid());
        try {
            $ext = app(StagedExtensionInstaller::class)->install(
                $themePath,
                $admin,
                $tempRoot.'/themes',
                $tempRoot.'/staging',
                $tempRoot.'/backups',
            );

            $this->assertSame('apex-agency-theme', $ext->slug);
            $this->assertSame('active', $ext->status);
            $this->assertFileExists($tempRoot.'/themes/apex-agency-theme/views/layouts/app.blade.php');
        } finally {
            if (File::isDirectory($tempRoot)) {
                File::deleteDirectory($tempRoot);
            }
        }
    }
}
