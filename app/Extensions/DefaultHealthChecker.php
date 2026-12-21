<?php

namespace App\Extensions;

use App\Extensions\Contracts\HealthChecker;
use Illuminate\Support\Facades\File;

class DefaultHealthChecker implements HealthChecker
{
    public function verify(ExtensionManifest $manifest, string $packagePath): bool
    {
        return File::isDirectory($packagePath) && File::exists($packagePath.DIRECTORY_SEPARATOR.'manifest.json');
    }
}
