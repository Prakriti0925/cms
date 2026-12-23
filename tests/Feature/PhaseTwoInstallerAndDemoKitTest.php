<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Content\Models\Page;
use App\Content\Services\DemoKitImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PhaseTwoInstallerAndDemoKitTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_kit_importer_creates_rollback_snapshot_and_sanitizes_xss(): void
    {
        $kit = DemoKitImporter::defaultStarterKit();
        $kit['pages'][0]['document']['blocks'][0]['data']['subheading'] = '<script>alert(1)</script><p>Safe intro</p>';

        $result = app(DemoKitImporter::class)->import($kit);

        $this->assertFileExists($result['snapshot_path']);
        $this->assertSame(1, $result['pages']);
        $this->assertSame(1, $result['menus']);
        $this->assertSame(1, $result['global_classes']);

        $page = Page::query()->where('slug', 'home')->firstOrFail();
        $subheading = (string) ($page->document['blocks'][0]['data']['subheading'] ?? '');
        $this->assertStringNotContainsString('<script', $subheading);
        $this->assertStringContainsString('Safe intro', $subheading);

        File::delete($result['snapshot_path']);
    }
}
