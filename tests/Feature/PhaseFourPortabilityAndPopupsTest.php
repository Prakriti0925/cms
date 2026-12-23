<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\PageBuilder\BuilderPortabilityService;
use App\PageBuilder\Models\GlobalClass;
use App\Themes\Models\TemplateAssignment;
use App\Themes\TemplateResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseFourPortabilityAndPopupsTest extends TestCase
{
    use RefreshDatabase;

    public function test_block_export_and_sanitized_import_strips_xss_and_unsafe_urls(): void
    {
        $service = app(BuilderPortabilityService::class);

        $exported = $service->exportBlock([
            'id' => 'orig-uuid',
            'type' => 'cta',
            'schema_version' => 1,
            'locks' => ['delete' => true],
            'data' => [
                'heading' => 'Join Us',
                'description' => '<script>alert(1)</script><p>Clean copy</p>',
                'button_url' => 'javascript:alert(1)',
            ],
        ]);

        $imported = $service->importBlock($exported);

        $this->assertNotSame('orig-uuid', $imported['id']);
        $this->assertArrayNotHasKey('locks', $imported);
        $this->assertSame('#', $imported['data']['button_url']);
        $this->assertStringNotContainsString('<script', $imported['data']['description']);
        $this->assertStringContainsString('Clean copy', $imported['data']['description']);
    }

    public function test_global_classes_json_import_handles_skip_rename_and_overwrite(): void
    {
        $service = app(BuilderPortabilityService::class);

        GlobalClass::query()->create([
            'name' => 'Brand Card',
            'slug' => 'brand-card',
            'styles' => ['base' => ['normal' => ['padding' => '1rem']]],
        ]);

        $json = json_encode([
            'global_classes' => [
                ['name' => 'Brand Card', 'slug' => 'brand-card', 'styles' => ['padding' => '2rem']],
            ],
        ]);

        // Skip mode
        $skip = $service->importGlobalClasses($json, 'skip');
        $this->assertSame(0, $skip['imported']);
        $this->assertSame(1, $skip['skipped']);

        // Rename mode
        $rename = $service->importGlobalClasses($json, 'rename');
        $this->assertSame(1, $rename['imported']);
        $this->assertSame(2, GlobalClass::query()->count());

        // Overwrite mode
        $overwrite = $service->importGlobalClasses($json, 'overwrite');
        $this->assertSame(1, $overwrite['imported']);
        $updated = GlobalClass::query()->where('slug', 'brand-card')->firstOrFail();
        $this->assertSame('2rem', $updated->styles['base']['normal']['padding']);
    }

    public function test_template_resolver_supports_popup_and_slide_in_locations(): void
    {
        $popup = TemplateAssignment::query()->create([
            'name' => 'Exit Intent Promo',
            'location' => 'popup',
            'scope' => 'global',
            'is_active' => true,
            'priority' => 10,
            'document' => ['schema_version' => 1, 'blocks' => []],
        ]);

        $resolved = app(TemplateResolver::class)->resolve('popup', 'global');
        $this->assertNotNull($resolved);
        $this->assertSame($popup->id, $resolved->id);
    }
}
