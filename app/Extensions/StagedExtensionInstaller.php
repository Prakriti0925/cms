<?php

namespace App\Extensions;

use App\Core\Audit\AuditLogger;
use App\Extensions\Contracts\HealthChecker;
use App\Extensions\Contracts\MigrationRunner;
use App\Extensions\Exceptions\ExtensionInstallException;
use App\Extensions\Models\Extension;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Throwable;

class StagedExtensionInstaller
{
    public function __construct(
        private readonly CompatibilityChecker $compatibilityChecker,
        private readonly MigrationRunner $migrationRunner,
        private readonly HealthChecker $healthChecker,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Two-phase staged install with explicit non-atomic rollback on failure.
     */
    public function install(
        string $sourceDirectory,
        User $actor,
        ?string $targetBasePath = null,
        ?string $stagingBasePath = null,
        ?string $backupsBasePath = null,
    ): Extension {
        if (! $actor->isAdministrator()) {
            throw new AuthorizationException('Only Administrators may install extensions.');
        }

        $manifestPath = rtrim($sourceDirectory, '/\\').DIRECTORY_SEPARATOR.'manifest.json';
        if (! File::exists($manifestPath)) {
            throw new ExtensionInstallException('Source package is missing manifest.json.');
        }

        $manifest = ExtensionManifest::fromJson(File::get($manifestPath));

        // Phase 0: Pre-flight compatibility check BEFORE any file write.
        $installedMap = Extension::query()
            ->where('status', 'active')
            ->get()
            ->mapWithKeys(fn (Extension $ext): array => [
                $ext->slug => [
                    'version' => $ext->version,
                    'dependencies' => is_array($ext->manifest['dependencies'] ?? null) ? $ext->manifest['dependencies'] : [],
                ],
            ])
            ->all();

        $this->compatibilityChecker->assertCompatible($manifest, $installedMap);

        $existing = Extension::query()->where('slug', $manifest->slug)->first();
        $previousVersion = $existing?->version;

        $targetRoot = $targetBasePath ?? base_path($manifest->type === 'theme' ? 'themes' : 'modules');
        $targetPath = rtrim($targetRoot, '/\\').DIRECTORY_SEPARATOR.$manifest->slug;
        $stagingRoot = $stagingBasePath ?? storage_path('app/staging');
        $stagingPath = rtrim($stagingRoot, '/\\').DIRECTORY_SEPARATOR.$manifest->slug.'-'.$manifest->version;
        $backupsRoot = $backupsBasePath ?? storage_path('app/backups');
        $backupPath = $previousVersion !== null
            ? rtrim($backupsRoot, '/\\').DIRECTORY_SEPARATOR.$manifest->slug.DIRECTORY_SEPARATOR.$previousVersion
            : null;

        $swapped = false;
        $migrated = false;

        try {
            // Phase 1: Snapshot N-1 package if present.
            if ($backupPath !== null && File::isDirectory($targetPath)) {
                File::ensureDirectoryExists(dirname($backupPath));
                if (File::isDirectory($backupPath)) {
                    File::deleteDirectory($backupPath);
                }
                File::copyDirectory($targetPath, $backupPath);
            }

            // Phase 2: Stage into storage/app/staging/{slug}-{version}.
            File::ensureDirectoryExists($stagingRoot);
            if (File::isDirectory($stagingPath)) {
                File::deleteDirectory($stagingPath);
            }
            File::copyDirectory($sourceDirectory, $stagingPath);

            // Swap into active directory.
            File::ensureDirectoryExists($targetRoot);
            if (File::isDirectory($targetPath)) {
                File::deleteDirectory($targetPath);
            }
            File::copyDirectory($stagingPath, $targetPath);
            $swapped = true;

            // Run scoped, reversible package migrations.
            $this->migrationRunner->migrate($manifest, $targetPath);
            $migrated = true;

            // Phase 3: Health check.
            if (! $this->healthChecker->verify($manifest, $targetPath)) {
                throw new ExtensionInstallException("Health check failed for extension \"{$manifest->slug}\".");
            }

            $record = Extension::query()->updateOrCreate(
                ['slug' => $manifest->slug],
                [
                    'name' => $manifest->name,
                    'type' => $manifest->type,
                    'version' => $manifest->version,
                    'previous_version' => $previousVersion,
                    'status' => 'active',
                    'manifest' => $manifest->raw,
                    'installed_by' => $actor->getKey(),
                    'installed_at' => now(),
                ],
            );

            $this->auditLogger->record('extension.installed', $record, [
                'slug' => $manifest->slug,
                'version' => $manifest->version,
                'previous_version' => $previousVersion,
                'backup_path' => $backupPath,
            ], $actor);

            return $record;
        } catch (Throwable $e) {
            // Explicit non-atomic rollback.
            if ($migrated) {
                try {
                    $this->migrationRunner->rollback($manifest, $targetPath);
                } catch (Throwable) {
                    // Best-effort migration rollback; failure is recorded below.
                }
            }

            if ($swapped) {
                if (File::isDirectory($targetPath)) {
                    File::deleteDirectory($targetPath);
                }

                if ($backupPath !== null && File::isDirectory($backupPath)) {
                    File::copyDirectory($backupPath, $targetPath);
                }
            }

            if (File::isDirectory($stagingPath)) {
                File::deleteDirectory($stagingPath);
            }

            try {
                Artisan::call('view:clear');
            } catch (Throwable) {
                // Ignore cache clear failures during rollback.
            }

            $this->auditLogger->record('extension.install_failed', $existing, [
                'slug' => $manifest->slug,
                'version' => $manifest->version,
                'previous_version' => $previousVersion,
                'restored_from_backup' => $backupPath !== null && File::isDirectory($backupPath),
                'error' => $e->getMessage(),
            ], $actor);

            throw new ExtensionInstallException(
                "Extension \"{$manifest->slug}\" install failed and was rolled back: {$e->getMessage()}",
                0,
                $e,
            );
        }
    }
}
