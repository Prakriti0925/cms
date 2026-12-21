<?php

namespace App\Extensions\Contracts;

use App\Extensions\ExtensionManifest;

interface MigrationRunner
{
    public function migrate(ExtensionManifest $manifest, string $packagePath): void;

    public function rollback(ExtensionManifest $manifest, string $packagePath): void;
}
