<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Licensing\LicenseManager;
use App\Licensing\Models\LicenseCache;
use Illuminate\Console\Command;

class VerifyLicensesCommand extends Command
{
    protected $signature = 'licenses:verify';

    protected $description = 'Re-verify cached Marketplace licenses and refresh their entitlements';

    public function handle(LicenseManager $licenses): int
    {
        $domain = $licenses->domain();
        $instanceUuid = $licenses->instanceUuid();
        $verified = 0;
        $offline = 0;
        $rejected = 0;

        foreach (LicenseCache::query()->whereNotNull('license_key')->orderBy('product_slug')->cursor() as $license) {
            if (! is_string($license->license_key) || $license->license_key === '') {
                continue;
            }

            $result = $licenses->verify($license, $license->license_key, $domain, $instanceUuid);

            if ($result['status'] === 'verified') {
                $verified++;
            } elseif ($result['status'] === 'offline_grace') {
                $offline++;
            } else {
                $rejected++;
            }
        }

        $this->info("License verification complete: {$verified} verified, {$offline} offline, {$rejected} rejected.");

        return $rejected > 0 ? self::FAILURE : self::SUCCESS;
    }
}
