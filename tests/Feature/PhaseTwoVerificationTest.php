<?php

namespace Tests\Feature;

use App\Core\Audit\AuditLogger;
use App\Core\Enums\Role;
use App\Core\Models\SiteSetting;
use App\Extensions\CompatibilityChecker;
use App\Extensions\Contracts\MigrationRunner;
use App\Extensions\DefaultHealthChecker;
use App\Extensions\Exceptions\ExtensionInstallException;
use App\Extensions\Exceptions\IncompatibleExtensionException;
use App\Extensions\ExtensionManifest;
use App\Extensions\Models\Extension;
use App\Extensions\NullMigrationRunner;
use App\Extensions\StagedExtensionInstaller;
use App\Models\User;
use App\Preview\PreviewTokenService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Tests\TestCase;

class PhaseTwoVerificationTest extends TestCase
{
    use RefreshDatabase;

    private string $tempRoot;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempRoot = storage_path('framework/testing/phase2-'.uniqid());
        File::ensureDirectoryExists($this->tempRoot);
    }

    protected function tearDown(): void
    {
        if (File::isDirectory($this->tempRoot)) {
            File::deleteDirectory($this->tempRoot);
        }
        parent::tearDown();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validManifestArray(array $overrides = []): array
    {
        return array_replace_recursive([
            'name' => 'Starter Blog Module',
            'slug' => 'starter-blog',
            'type' => 'module',
            'version' => '1.0.0',
            'requires' => [
                'cms' => '^1.0',
                'php' => '^8.3',
                'theme' => '^1.0',
                'theme_contract' => '^1.0',
                'document_schema_version' => 1,
                'blocks' => ['hero' => 1],
            ],
            'dependencies' => [],
            'entry_points' => ['provider' => 'StarterBlog\\ServiceProvider'],
            'preview' => ['mode' => 'fixture'],
            'permissions' => ['posts.read'],
            'integrity' => ['sha256' => str_repeat('a', 64)],
        ], $overrides);
    }

    public function test_incompatible_manifest_is_rejected_before_touching_filesystem(): void
    {
        $admin = User::factory()->create(['role' => Role::Administrator]);

        $sourceDir = $this->tempRoot.'/src-bad';
        $targetDir = $this->tempRoot.'/modules';
        $stagingDir = $this->tempRoot.'/staging';
        $backupsDir = $this->tempRoot.'/backups';

        File::ensureDirectoryExists($sourceDir);
        File::put($sourceDir.'/manifest.json', json_encode($this->validManifestArray([
            'requires' => ['cms' => '^9.0'],
        ]), JSON_THROW_ON_ERROR));

        $installer = app(StagedExtensionInstaller::class);

        try {
            $installer->install($sourceDir, $admin, $targetDir, $stagingDir, $backupsDir);
            $this->fail('Expected IncompatibleExtensionException.');
        } catch (IncompatibleExtensionException $e) {
            $this->assertStringContainsString('CMS version', $e->getMessage());
        }

        $this->assertFalse(File::isDirectory($targetDir));
        $this->assertFalse(File::isDirectory($stagingDir));
        $this->assertFalse(File::isDirectory($backupsDir));
    }

    public function test_circular_and_missing_dependencies_are_detected(): void
    {
        $checker = app(CompatibilityChecker::class);

        $missingDep = ExtensionManifest::fromArray($this->validManifestArray([
            'dependencies' => ['missing-ext' => '^1.0'],
        ]));
        $this->assertFalse($checker->check($missingDep)->compatible);

        $circular = ExtensionManifest::fromArray($this->validManifestArray([
            'slug' => 'ext-a',
            'dependencies' => ['ext-b' => '^1.0'],
        ]));
        $report = $checker->check($circular, [
            'ext-b' => ['version' => '1.0.0', 'dependencies' => ['ext-a' => '^1.0']],
        ]);
        $this->assertFalse($report->compatible);
        $this->assertStringContainsString('Circular dependency', implode(' ', $report->errors));
    }

    public function test_non_administrator_cannot_install_extensions(): void
    {
        $author = User::factory()->create(['role' => Role::Author]);
        $sourceDir = $this->tempRoot.'/src-auth';
        File::ensureDirectoryExists($sourceDir);
        File::put($sourceDir.'/manifest.json', json_encode($this->validManifestArray(), JSON_THROW_ON_ERROR));

        $this->expectException(AuthorizationException::class);
        app(StagedExtensionInstaller::class)->install($sourceDir, $author, $this->tempRoot.'/modules');
    }

    public function test_failed_migration_restores_n_minus_1_files_and_logs_audit_failure(): void
    {
        $admin = User::factory()->create(['role' => Role::Administrator]);

        $targetDir = $this->tempRoot.'/modules';
        $stagingDir = $this->tempRoot.'/staging';
        $backupsDir = $this->tempRoot.'/backups';

        // Install v1.0.0 successfully first.
        $srcV1 = $this->tempRoot.'/src-v1';
        File::ensureDirectoryExists($srcV1);
        File::put($srcV1.'/manifest.json', json_encode($this->validManifestArray(['version' => '1.0.0']), JSON_THROW_ON_ERROR));
        File::put($srcV1.'/version.txt', 'v1.0.0');

        $installerV1 = new StagedExtensionInstaller(
            app(CompatibilityChecker::class),
            new NullMigrationRunner,
            new DefaultHealthChecker,
            app(AuditLogger::class),
        );

        $ext = $installerV1->install($srcV1, $admin, $targetDir, $stagingDir, $backupsDir);
        $this->assertSame('1.0.0', $ext->version);
        $this->assertSame('v1.0.0', File::get($targetDir.'/starter-blog/version.txt'));

        // Attempt upgrade to v2.0.0 with a failing migration.
        $srcV2 = $this->tempRoot.'/src-v2';
        File::ensureDirectoryExists($srcV2);
        File::put($srcV2.'/manifest.json', json_encode($this->validManifestArray(['version' => '2.0.0']), JSON_THROW_ON_ERROR));
        File::put($srcV2.'/version.txt', 'v2.0.0');

        $failingRunner = new class implements MigrationRunner
        {
            public function migrate(ExtensionManifest $manifest, string $packagePath): void
            {
                throw new RuntimeException('Simulated migration failure');
            }

            public function rollback(ExtensionManifest $manifest, string $packagePath): void {}
        };

        $installerV2 = new StagedExtensionInstaller(
            app(CompatibilityChecker::class),
            $failingRunner,
            new DefaultHealthChecker,
            app(AuditLogger::class),
        );

        try {
            $installerV2->install($srcV2, $admin, $targetDir, $stagingDir, $backupsDir);
            $this->fail('Expected ExtensionInstallException.');
        } catch (ExtensionInstallException $e) {
            $this->assertStringContainsString('Simulated migration failure', $e->getMessage());
        }

        // N-1 files restored and failure recorded in audit_logs.
        $this->assertSame('v1.0.0', File::get($targetDir.'/starter-blog/version.txt'));
        $this->assertSame('1.0.0', Extension::query()->where('slug', 'starter-blog')->value('version'));
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'extension.install_failed',
        ]);
    }

    public function test_preview_tokens_are_single_use_expiring_and_omit_admin_cookies(): void
    {
        $admin = User::factory()->create(['role' => Role::Administrator]);
        $tokenService = app(PreviewTokenService::class);

        $issued = $tokenService->issue(
            creator: $admin,
            mode: 'demo',
            viewport: 'mobile',
            themeTokens: ['--cms-color-primary' => '#dc2626'],
        );

        // First render succeeds with strict CSP and no Set-Cookie headers.
        $response = $this->get('/preview/render?token='.urlencode($issued['token']));
        $response->assertOk();
        $response->assertSee('Sample Demo Content');
        $response->assertSee('--cms-color-primary: #dc2626;', false);
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertStringContainsString('frame-ancestors', (string) $response->headers->get('Content-Security-Policy'));
        $this->assertEmpty($response->headers->getCookies());

        // Ephemeral preview configuration never mutates live site_settings.
        $this->assertNull(SiteSetting::getValue('theme.tokens'));

        // Replaying the same token is rejected.
        $this->get('/preview/render?token='.urlencode($issued['token']))->assertForbidden();

        // Expired token is rejected.
        $expired = $tokenService->issue(creator: $admin, ttlSeconds: -10);
        $this->get('/preview/render?token='.urlencode($expired['token']))->assertForbidden();

        // Design Studio Filament page loads for Administrator.
        $this->actingAs($admin)->get('/admin/design-studio')->assertOk();
    }
}
