<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Enums\Role;
use App\Extensions\Exceptions\ExtensionInstallException;
use App\Extensions\Models\Extension;
use App\Extensions\PackageVerifier;
use App\Extensions\RemotePackageInstaller;
use App\Filament\Pages\MarketplaceBrowser;
use App\Licensing\Models\LicenseCache;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;
use ZipArchive;

class RemotePackageInstallTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @var array<int, string>
     */
    private array $archives = [];

    /**
     * @var array<int, string>
     */
    private array $tempRoots = [];

    protected function tearDown(): void
    {
        foreach ($this->archives as $archive) {
            if (is_file($archive)) {
                File::delete($archive);
            }
        }

        foreach ($this->tempRoots as $root) {
            if (File::isDirectory($root)) {
                File::deleteDirectory($root);
            }
        }

        parent::tearDown();
    }

    public function test_remote_release_installs_and_updates_with_backup_and_cleanup(): void
    {
        config()->set('cms.marketplace_url', 'http://marketplace.test');
        $admin = User::factory()->create(['role' => Role::Administrator]);
        $keypair = sodium_crypto_sign_keypair();
        $publicKey = base64_encode(sodium_crypto_sign_publickey($keypair));
        $secretKey = sodium_crypto_sign_secretkey($keypair);
        $root = storage_path('framework/testing/remote-install-'.uniqid());
        $this->tempRoots[] = $root;
        $before = glob(storage_path('app/tmp/remote-*')) ?: [];

        $v1Archive = $this->makePackage('demo-module', '1.0.0');
        $this->fakeRelease($this->makeRelease('demo-module', '1.0.0', $v1Archive, $secretKey), $v1Archive);

        $installed = $this->installer($publicKey)->install(
            'demo-module',
            $admin,
            'KEY-DEMO',
            null,
            $root.'/modules',
            $root.'/staging',
            $root.'/backups',
        );

        $this->assertSame('1.0.0', $installed->version);
        $this->assertFileExists($root.'/modules/demo-module/payload.txt');

        $v2Archive = $this->makePackage('demo-module', '2.0.0');
        $this->fakeRelease($this->makeRelease('demo-module', '2.0.0', $v2Archive, $secretKey), $v2Archive);

        $updated = $this->installer($publicKey)->install(
            'demo-module',
            $admin,
            'KEY-DEMO',
            null,
            $root.'/modules',
            $root.'/staging',
            $root.'/backups',
        );

        $this->assertSame('2.0.0', $updated->version);
        $this->assertSame('1.0.0', $updated->previous_version);
        $this->assertFileExists($root.'/backups/demo-module/1.0.0/payload.txt');
        $this->assertSame($before, glob(storage_path('app/tmp/remote-*')) ?: []);
        $this->assertDatabaseHas('extensions', ['slug' => 'demo-module', 'version' => '2.0.0', 'status' => 'active']);
    }

    public function test_zip_slip_entry_is_rejected_before_installation(): void
    {
        config()->set('cms.marketplace_url', 'http://marketplace.test');
        $admin = User::factory()->create(['role' => Role::Administrator]);
        $keypair = sodium_crypto_sign_keypair();
        $publicKey = base64_encode(sodium_crypto_sign_publickey($keypair));
        $secretKey = sodium_crypto_sign_secretkey($keypair);
        $root = storage_path('framework/testing/remote-zip-slip-'.uniqid());
        $this->tempRoots[] = $root;

        $archive = $this->makePackage('evil-module', '1.0.0', ['../evil.txt' => 'escaped']);
        $this->fakeRelease($this->makeRelease('evil-module', '1.0.0', $archive, $secretKey), $archive);

        try {
            $this->installer($publicKey)->install(
                'evil-module',
                $admin,
                'KEY-EVIL',
                null,
                $root.'/modules',
                $root.'/staging',
                $root.'/backups',
            );
            $this->fail('The installer accepted a ZIP traversal entry.');
        } catch (ExtensionInstallException $exception) {
            $this->assertStringContainsString('unsafe path', $exception->getMessage());
        }

        $this->assertFileDoesNotExist($root.'/evil.txt');
        $this->assertDatabaseMissing('extensions', ['slug' => 'evil-module']);
    }

    public function test_sha256_and_ed25519_mismatches_are_rejected(): void
    {
        config()->set('cms.marketplace_url', 'http://marketplace.test');
        $admin = User::factory()->create(['role' => Role::Administrator]);
        $keypair = sodium_crypto_sign_keypair();
        $publicKey = base64_encode(sodium_crypto_sign_publickey($keypair));
        $secretKey = sodium_crypto_sign_secretkey($keypair);
        $root = storage_path('framework/testing/remote-verify-'.uniqid());
        $this->tempRoots[] = $root;
        $archive = $this->makePackage('verify-module', '1.0.0');

        $badHash = $this->makeRelease('verify-module', '1.0.0', $archive, $secretKey, sha256: str_repeat('a', 64));
        $this->fakeRelease($badHash, $archive);

        try {
            $this->installer($publicKey)->install('verify-module', $admin, 'KEY-VERIFY', null, $root.'/modules', $root.'/staging', $root.'/backups');
            $this->fail('The installer accepted a SHA-256 mismatch.');
        } catch (ExtensionInstallException $exception) {
            $this->assertStringContainsString('SHA-256 checksum mismatch', $exception->getMessage());
        }

        $validSha = hash_file('sha256', $archive);
        $wrongSignature = base64_encode(sodium_crypto_sign_detached('not-the-release', $secretKey));
        $badSignature = $this->makeRelease('verify-module', '1.0.0', $archive, $secretKey, sha256: (string) $validSha, signature: $wrongSignature);
        $this->fakeRelease($badSignature, $archive);

        try {
            $this->installer($publicKey)->install('verify-module', $admin, 'KEY-VERIFY', null, $root.'/modules', $root.'/staging', $root.'/backups');
            $this->fail('The installer accepted an Ed25519 signature mismatch.');
        } catch (ExtensionInstallException $exception) {
            $this->assertStringContainsString('Ed25519 package signature verification failed', $exception->getMessage());
        }

        $this->assertDatabaseMissing('extensions', ['slug' => 'verify-module']);
    }

    public function test_livewire_install_action_calls_the_remote_installer(): void
    {
        config()->set('cms.marketplace_url', 'http://marketplace.test');
        config()->set('cms.marketplace_token', '');
        $admin = User::factory()->create(['role' => Role::Administrator]);
        LicenseCache::query()->create([
            'product_slug' => 'wired-module',
            'license_key' => 'KEY-WIRED',
            'license_key_fingerprint' => hash('sha256', 'KEY-WIRED'),
            'ownership_status' => 'owned',
            'activation_status' => 'active',
            'update_entitlement_status' => 'active',
        ]);

        Http::fake([
            'http://marketplace.test/api/v1/catalog' => Http::response(['data' => [
                [
                    'slug' => 'wired-module',
                    'name' => 'Wired Module',
                    'type' => 'module',
                    'summary' => 'A test module.',
                    'price_cents' => 4900,
                    'currency' => 'USD',
                    'latest_version' => '1.0.0',
                    'checkout_url' => 'http://marketplace.test/checkout/wired-module',
                ],
            ]]),
        ]);

        $installed = new Extension([
            'slug' => 'wired-module',
            'name' => 'Wired Module',
            'version' => '1.0.0',
            'status' => 'active',
        ]);

        $installer = Mockery::mock(RemotePackageInstaller::class);
        $installer->shouldReceive('install')
            ->once()
            ->with('wired-module', Mockery::type(User::class), 'KEY-WIRED', '')
            ->andReturn($installed);
        $this->app->instance(RemotePackageInstaller::class, $installer);

        $this->actingAs($admin);

        Livewire::test(MarketplaceBrowser::class)
            ->call('installProduct', 'wired-module')
            ->assertSet('installError', null)
            ->assertSet('installStatus', 'Installed Wired Module v1.0.0.');
    }

    public function test_commercial_states_render_distinct_badges_and_actions(): void
    {
        config()->set('cms.marketplace_url', 'http://marketplace.test');
        $admin = User::factory()->create(['role' => Role::Administrator]);

        foreach (['install-product', 'update-product', 'grace-product', 'expired-product', 'revoked-product'] as $slug) {
            LicenseCache::query()->create([
                'product_slug' => $slug,
                'license_key' => 'KEY-'.strtoupper($slug),
                'license_key_fingerprint' => hash('sha256', 'KEY-'.strtoupper($slug)),
                'ownership_status' => $slug === 'revoked-product' ? 'revoked' : 'owned',
                'activation_status' => 'active',
                'update_entitlement_status' => 'active',
                'update_expires_at' => in_array($slug, ['grace-product', 'expired-product'], true) ? now()->subDay() : now()->addYear(),
                'grace_until' => match ($slug) {
                    'grace-product' => now()->addDays(5),
                    'expired-product' => now()->subDay(),
                    default => null,
                },
            ]);
        }

        foreach (['update-product', 'revoked-product'] as $slug) {
            Extension::query()->create([
                'slug' => $slug,
                'name' => ucfirst($slug),
                'type' => 'module',
                'version' => '1.0.0',
                'status' => 'active',
                'manifest' => [],
                'installed_by' => $admin->id,
                'installed_at' => now(),
            ]);
        }

        $items = [];
        foreach ([
            'purchase-product' => '1.0.0',
            'confirming-product' => '1.0.0',
            'install-product' => '1.0.0',
            'update-product' => '1.1.0',
            'grace-product' => '1.0.0',
            'expired-product' => '1.0.0',
            'revoked-product' => '1.0.0',
        ] as $slug => $latest) {
            $items[] = [
                'slug' => $slug,
                'name' => ucfirst($slug),
                'type' => 'module',
                'summary' => 'State fixture.',
                'price_cents' => 4900,
                'currency' => 'USD',
                'latest_version' => $latest,
                'checkout_url' => 'http://marketplace.test/checkout/'.$slug,
            ];
        }

        Http::fake([
            'http://marketplace.test/api/v1/catalog' => Http::response(['data' => $items]),
        ]);

        $this->actingAs($admin);

        Livewire::test(MarketplaceBrowser::class)
            ->set('purchasedSlug', 'confirming-product')
            ->assertSee('Purchase')
            ->assertSee('Confirming Payment (Refresh)')
            ->assertSee('Install')
            ->assertSee('Update Available')
            ->assertSee('Update to v1.1.0')
            ->assertSee('Grace / Renewal Needed')
            ->assertSee('Expired')
            ->assertSee('Revoked')
            ->assertSee('Repurchase');

        $this->assertSame('active', Extension::query()->where('slug', 'revoked-product')->first()?->status);
    }

    /**
     * @param  array<string, string>  $extraEntries
     */
    private function makePackage(string $slug, string $version, array $extraEntries = []): string
    {
        $manifest = [
            'name' => ucfirst(str_replace('-', ' ', $slug)),
            'slug' => $slug,
            'type' => 'module',
            'version' => $version,
            'requires' => ['cms' => '^1.0', 'php' => '^8.3'],
            'dependencies' => [],
            'entry_points' => [],
            'preview' => [],
            'permissions' => [],
            'integrity' => ['algorithm' => 'ed25519+sha256'],
        ];

        $archive = storage_path('framework/testing/remote-'.uniqid().'.zip');
        File::ensureDirectoryExists(dirname($archive));
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($archive, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true);
        $zip->addFromString('manifest.json', json_encode($manifest, JSON_THROW_ON_ERROR));
        $zip->addFromString('payload.txt', "version {$version}");

        foreach ($extraEntries as $name => $contents) {
            $zip->addFromString($name, $contents);
        }

        $zip->close();
        $this->archives[] = $archive;

        return $archive;
    }

    /**
     * @return array<string, string>
     */
    private function makeRelease(
        string $slug,
        string $version,
        string $archive,
        string $secretKey,
        ?string $sha256 = null,
        ?string $signature = null,
    ): array {
        $kid = 'mkt-2026-01';
        $minCmsVersion = '^1.0';
        $sha256 = $sha256 ?? (string) hash_file('sha256', $archive);
        $signature = $signature ?? base64_encode(sodium_crypto_sign_detached(
            "{$slug}|{$version}|{$sha256}|{$minCmsVersion}|{$kid}",
            $secretKey,
        ));

        return [
            'slug' => $slug,
            'version' => $version,
            'sha256' => $sha256,
            'ed25519_sig' => $signature,
            'kid' => $kid,
            'min_cms_version' => $minCmsVersion,
            'download_url' => 'http://marketplace.test/downloads/package.zip',
        ];
    }

    /**
     * @param  array<string, string>  $release
     */
    private function fakeRelease(array $release, string $archive): void
    {
        Http::fake([
            'http://marketplace.test/api/v1/releases/'.$release['slug'].'/latest' => Http::response($release),
            'http://marketplace.test/downloads/package.zip' => Http::response(File::get($archive), 200, ['Content-Type' => 'application/zip']),
        ]);
    }

    private function installer(string $publicKey): RemotePackageInstaller
    {
        $this->app->instance(PackageVerifier::class, new PackageVerifier(['mkt-2026-01' => $publicKey]));

        return app(RemotePackageInstaller::class);
    }
}
