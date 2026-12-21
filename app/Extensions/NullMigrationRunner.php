<?php

namespace App\Extensions;

use App\Extensions\Contracts\MigrationRunner;

class NullMigrationRunner implements MigrationRunner
{
    public function migrate(ExtensionManifest $manifest, string $packagePath): void {}

    public function rollback(ExtensionManifest $manifest, string $packagePath): void {}
}
