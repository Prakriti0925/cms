<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Content\Models\Page;
use App\Core\Enums\Role;
use App\Filament\Pages\LicensesManager;
use App\Filament\Pages\VisualPageBuilder;
use App\Licensing\LicenseManager;
use App\Licensing\Models\LicenseCache;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class LicenseActivationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function activationResponse(): array
    {
        return [
            'entitlement' => [
                'kid' => 'test-key',
                'license_id' => 'lic_test_1',
                'product_slug' => 'pro-blocks-pack',
                'domain' => 'cms.test',
                'instance_uuid' => 'installation-1',
                'ownership_status' => 'owned',
                'activation_status' => 'active',
                'update_entitlement' => [
                    'status' => 'active',
                    'expires_at' => now()->addYear()->toIso8601String(),
                ],
                'issued_at' => now()->toIso8601String(),
                'expires_at' => now()->addDays(7)->toIso8601String(),
                'grace_days' => 21,
            ],
            'signature' => 'signed-token',
            'grace_until' => now()->addDays(21)->toIso8601String(),
        ];
    }

    public function test_activation_stores_an_encrypted_key_and_grants_the_entitlement(): void
    {
        Http::fake([
            '*/api/v1/licenses/activate' => Http::response($this->activationResponse()),
        ]);

        $manager = app(LicenseManager::class);
        $installUuid = $manager->instanceUuid();
        $result = $manager->activate('KEY-PRO-TEST-1001', 'cms.test', $installUuid);

        $this->assertSame('activated', $result['status']);

        $license = LicenseCache::query()->where('product_slug', 'pro-blocks-pack')->firstOrFail();
        $this->assertSame('KEY-PRO-TEST-1001', $license->license_key);
        $this->assertSame('owned', $license->ownership_status);
        $this->assertSame('active', $license->activation_status);
        $this->assertNotSame('KEY-PRO-TEST-1001', DB::table('licenses')->value('license_key'));
        $this->assertTrue($manager->isProductEntitled('pro-blocks-pack'));
        $this->assertContains('pro-blocks-pack', $manager->entitledProductSlugs());
        $this->assertSame('cms.test', $manager->domain());
        $this->assertSame($installUuid, $manager->instanceUuid());
    }

    public function test_rejected_activation_does_not_create_a_license(): void
    {
        Http::fake([
            '*/api/v1/licenses/activate' => Http::response(['error' => 'Invalid license key.'], 422),
        ]);

        $result = app(LicenseManager::class)->activate('KEY-WRONG', 'cms.test', 'installation-1');

        $this->assertSame('rejected', $result['status']);
        $this->assertSame('Invalid license key.', $result['message']);
        $this->assertDatabaseCount('licenses', 0);
    }

    public function test_admin_can_activate_a_license_from_the_licenses_page(): void
    {
        Http::fake([
            '*/api/v1/licenses/activate' => Http::response($this->activationResponse()),
        ]);

        $admin = User::factory()->create(['role' => Role::Administrator]);

        Livewire::actingAs($admin)
            ->test(LicensesManager::class)
            ->set('licenseKey', 'KEY-PRO-TEST-1001')
            ->call('activateLicense')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('licenses', [
            'product_slug' => 'pro-blocks-pack',
            'ownership_status' => 'owned',
            'activation_status' => 'active',
        ]);
    }

    public function test_admin_can_reverify_a_cached_license(): void
    {
        $license = LicenseCache::query()->create([
            'product_slug' => 'pro-blocks-pack',
            'license_key' => 'KEY-PRO-TEST-1001',
            'license_key_fingerprint' => hash('sha256', 'KEY-PRO-TEST-1001'),
            'ownership_status' => 'owned',
            'update_entitlement_status' => 'active',
            'update_expires_at' => now()->addYear(),
            'activation_status' => 'active',
            'verified_at' => now()->subDay(),
            'grace_until' => now()->addDays(21),
        ]);

        Http::fake([
            '*/api/v1/licenses/verify' => Http::response($this->activationResponse()),
        ]);

        $admin = User::factory()->create(['role' => Role::Administrator]);

        Livewire::actingAs($admin)
            ->test(LicensesManager::class)
            ->call('verifyLicense', $license->id)
            ->assertHasNoErrors();

        $this->assertTrue($license->fresh()->verified_at->isToday());
    }

    public function test_legacy_builder_marks_and_blocks_unlicensed_pro_widgets(): void
    {
        $admin = User::factory()->create(['role' => Role::Administrator]);
        $page = Page::query()->create([
            'title' => 'Licensing test page',
            'slug' => 'licensing-test-'.uniqid(),
            'status' => Page::STATUS_DRAFT,
            'schema_version' => 1,
            'document' => ['schema_version' => 1, 'blocks' => []],
        ]);

        $component = Livewire::actingAs($admin)
            ->test(VisualPageBuilder::class, ['record' => $page]);

        $carousel = collect($component->instance()->availableWidgets())->firstWhere('type', 'carousel');
        $this->assertTrue($carousel['locked']);
        $this->assertSame('pro-blocks-pack', $carousel['requires_product']);

        $component->call('addBlock', 'carousel');
        $this->assertCount(0, $component->get('blocks'));
    }

    public function test_verification_command_refreshes_cached_licenses(): void
    {
        LicenseCache::query()->create([
            'product_slug' => 'pro-blocks-pack',
            'license_key' => 'KEY-PRO-TEST-1001',
            'license_key_fingerprint' => hash('sha256', 'KEY-PRO-TEST-1001'),
            'ownership_status' => 'owned',
            'update_entitlement_status' => 'active',
            'activation_status' => 'active',
            'verified_at' => now()->subDays(3),
            'grace_until' => now()->addDays(21),
        ]);

        Http::fake([
            '*/api/v1/licenses/verify' => Http::response($this->activationResponse()),
        ]);

        $this->artisan('licenses:verify')
            ->expectsOutputToContain('1 verified')
            ->assertExitCode(0);

        $this->assertTrue(LicenseCache::query()->firstOrFail()->verified_at->isToday());
    }
}
