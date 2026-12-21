<?php

namespace App\Extensions;

use App\Extensions\Exceptions\IncompatibleExtensionException;
use App\PageBuilder\BlockRegistry;
use App\PageBuilder\DocumentSchema;
use Composer\Semver\Semver;

class CompatibilityChecker
{
    public const CMS_VERSION = '1.0.0';

    public const ACTIVE_THEME_VERSION = '1.0.0';

    public const THEME_CONTRACT_VERSION = '1.0.0';

    public function __construct(
        private readonly BlockRegistry $blockRegistry,
    ) {}

    /**
     * Evaluate manifest compatibility before any file write occurs.
     *
     * @param  array<string, array{version: string, dependencies?: array<string, string>}>  $installedExtensions
     */
    public function check(
        ExtensionManifest $manifest,
        array $installedExtensions = [],
        ?string $cmsVersion = null,
        ?string $phpVersion = null,
        ?string $activeThemeVersion = null,
        ?string $themeContractVersion = null,
    ): CompatibilityReport {
        $errors = [];

        $cms = $cmsVersion ?? self::CMS_VERSION;
        $php = $phpVersion ?? PHP_VERSION;
        $theme = $activeThemeVersion ?? self::ACTIVE_THEME_VERSION;
        $themeContract = $themeContractVersion ?? self::THEME_CONTRACT_VERSION;

        $requires = $manifest->requires;

        if (! empty($requires['cms']) && ! Semver::satisfies($cms, (string) $requires['cms'])) {
            $errors[] = "CMS version {$cms} does not satisfy required constraint {$requires['cms']}.";
        }

        if (! empty($requires['php']) && ! Semver::satisfies($php, (string) $requires['php'])) {
            $errors[] = "PHP version {$php} does not satisfy required constraint {$requires['php']}.";
        }

        if (! empty($requires['theme']) && ! Semver::satisfies($theme, (string) $requires['theme'])) {
            $errors[] = "Active theme version {$theme} does not satisfy required constraint {$requires['theme']}.";
        }

        if (! empty($requires['theme_contract']) && ! Semver::satisfies($themeContract, (string) $requires['theme_contract'])) {
            $errors[] = "ThemeContract version {$themeContract} does not satisfy required constraint {$requires['theme_contract']}.";
        }

        if (isset($requires['document_schema_version'])) {
            $requiredDocVersion = (int) $requires['document_schema_version'];
            if ($requiredDocVersion > DocumentSchema::CURRENT_VERSION || $requiredDocVersion < 1) {
                $errors[] = "Document schema version {$requiredDocVersion} is incompatible with supported version ".DocumentSchema::CURRENT_VERSION.'.';
            }
        }

        if (! empty($requires['blocks']) && is_array($requires['blocks'])) {
            foreach ($requires['blocks'] as $blockType => $requiredSchemaVersion) {
                $definition = $this->blockRegistry->get((string) $blockType);
                if ($definition === null) {
                    $errors[] = "Required block \"{$blockType}\" is not registered.";
                } elseif ((int) $requiredSchemaVersion > $definition->schemaVersion()) {
                    $errors[] = "Block \"{$blockType}\" requires schema v{$requiredSchemaVersion}, but installed version is v{$definition->schemaVersion()}.";
                }
            }
        }

        // Check missing, version-mismatched, and circular dependencies.
        foreach ($manifest->dependencies as $depSlug => $constraint) {
            if ($depSlug === $manifest->slug) {
                $errors[] = "Circular dependency detected: \"{$manifest->slug}\" cannot depend on itself.";

                continue;
            }

            if (! isset($installedExtensions[$depSlug])) {
                $errors[] = "Missing required dependency \"{$depSlug}\" ({$constraint}).";

                continue;
            }

            $installedVersion = $installedExtensions[$depSlug]['version'];
            if (! Semver::satisfies($installedVersion, (string) $constraint)) {
                $errors[] = "Dependency \"{$depSlug}\" version {$installedVersion} does not satisfy {$constraint}.";
            }

            if ($this->hasCircularDependency($manifest->slug, $depSlug, $installedExtensions)) {
                $errors[] = "Circular dependency detected between \"{$manifest->slug}\" and \"{$depSlug}\".";
            }
        }

        return $errors === []
            ? CompatibilityReport::pass()
            : CompatibilityReport::fail($errors);
    }

    /**
     * @param  array<string, array{version: string, dependencies?: array<string, string>}>  $installedExtensions
     */
    public function assertCompatible(ExtensionManifest $manifest, array $installedExtensions = []): void
    {
        $report = $this->check($manifest, $installedExtensions);

        if (! $report->compatible) {
            throw new IncompatibleExtensionException(implode(' ', $report->errors));
        }
    }

    /**
     * @param  array<string, array{version: string, dependencies?: array<string, string>}>  $installedExtensions
     * @param  array<string, bool>  $visited
     */
    private function hasCircularDependency(
        string $targetSlug,
        string $currentSlug,
        array $installedExtensions,
        array $visited = [],
    ): bool {
        if (isset($visited[$currentSlug])) {
            return false;
        }

        $visited[$currentSlug] = true;
        $deps = $installedExtensions[$currentSlug]['dependencies'] ?? [];

        foreach (array_keys($deps) as $nextSlug) {
            if ($nextSlug === $targetSlug) {
                return true;
            }

            if (isset($installedExtensions[$nextSlug]) && $this->hasCircularDependency($targetSlug, $nextSlug, $installedExtensions, $visited)) {
                return true;
            }
        }

        return false;
    }
}
