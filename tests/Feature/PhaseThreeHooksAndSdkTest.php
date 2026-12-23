<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Extensions\HookRegistry;
use App\PageBuilder\DynamicFieldResolver;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PhaseThreeHooksAndSdkTest extends TestCase
{
    public function test_hook_registry_actions_filters_and_dynamic_field_extension(): void
    {
        $hooks = app(HookRegistry::class);
        $hooks->reset();

        $order = [];
        $hooks->addAction('cms.test', function () use (&$order): void {
            $order[] = 'second';
        }, 20);
        $hooks->addAction('cms.test', function () use (&$order): void {
            $order[] = 'first';
        }, 5);
        $hooks->doAction('cms.test');
        $this->assertSame(['first', 'second'], $order);

        // Custom dynamic field via cms.dynamic_fields.resolve filter
        $hooks->addFilter('cms.dynamic_fields.resolve', function ($val, string $tag) {
            return $tag === 'ext.version' ? '2.5.0' : $val;
        });

        $resolved = app(DynamicFieldResolver::class)->resolveString('Version {{ ext.version | "1.0" }}');
        $this->assertSame('Version 2.5.0', $resolved);

        $hooks->reset();
    }

    public function test_make_extension_command_scaffolds_valid_manifest_provider_migrator_and_test(): void
    {
        $tmpBase = storage_path('app/staging/test-ext-'.uniqid());

        $exitCode = Artisan::call('cms:make-extension', [
            'slug' => 'acme-slider',
            '--type' => 'blocks',
            '--path' => $tmpBase,
        ]);

        $this->assertSame(0, $exitCode);
        $extDir = $tmpBase.DIRECTORY_SEPARATOR.'acme-slider';
        $this->assertFileExists($extDir.'/manifest.json');
        $this->assertFileExists($extDir.'/src/AcmeSliderServiceProvider.php');
        $this->assertFileExists($extDir.'/src/AcmeSliderBlockMigrator.php');
        $this->assertFileExists($extDir.'/tests/AcmeSliderTest.php');

        $manifest = json_decode((string) File::get($extDir.'/manifest.json'), true);
        $this->assertSame('acme-slider', $manifest['slug']);
        $this->assertSame('blocks', $manifest['type']);
        $this->assertArrayHasKey('asset_budget', $manifest);
        $this->assertArrayHasKey('capabilities', $manifest);

        File::deleteDirectory($tmpBase);
    }
}
