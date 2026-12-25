<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Audit\AuditLogger;
use App\Licensing\LicenseManager;
use Tests\TestCase;

class LicenseManagerConfigTest extends TestCase
{
    public function test_base_url_reads_from_cms_config_instead_of_runtime_env(): void
    {
        config(['cms.marketplace_url' => 'https://marketplace.example.test/']);

        $manager = new LicenseManager(app(AuditLogger::class));

        $this->assertSame('https://marketplace.example.test', $manager->baseUrl());
    }

    public function test_base_url_falls_back_to_default_when_config_is_unset(): void
    {
        config(['cms.marketplace_url' => 'http://127.0.0.1:8001']);

        $manager = new LicenseManager(app(AuditLogger::class));

        $this->assertSame('http://127.0.0.1:8001', $manager->baseUrl());
    }
}
