<?php

namespace App\Extensions\Contracts;

use App\Extensions\ExtensionManifest;

interface HealthChecker
{
    public function verify(ExtensionManifest $manifest, string $packagePath): bool;
}
