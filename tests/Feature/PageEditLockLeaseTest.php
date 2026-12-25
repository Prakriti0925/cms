<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Content\Models\Page;
use App\Content\Models\PageEditLockLease;
use App\Core\Enums\Role;
use App\Models\User;
use App\PageBuilder\PageEditLockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageEditLockLeaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_same_user_two_tabs_get_independent_leases_and_closing_one_keeps_page_locked(): void
    {
        $userA = User::factory()->create(['role' => Role::Administrator]);
        $userB = User::factory()->create(['role' => Role::Editor]);
        $page = Page::query()->create([
            'author_id' => $userA->id,
            'title' => 'Multi-Tab Lock Page',
            'slug' => 'multi-tab-lock-'.uniqid(),
            'status' => Page::STATUS_DRAFT,
            'document' => ['schema_version' => 1, 'blocks' => []],
            'schema_version' => 1,
        ]);

        $locks = app(PageEditLockService::class);

        $tab1 = $locks->acquire($page, $userA);
        $tab2 = $locks->acquire($page, $userA);

        $this->assertTrue($tab1['acquired']);
        $this->assertTrue($tab2['acquired']);
        $this->assertNotSame($tab1['token'], $tab2['token']);

        // User B receives 423 while both tabs are open
        $this->actingAs($userB)
            ->postJson(route('builder.api.lock-heartbeat', ['page' => $page->id]))
            ->assertStatus(423);

        // Invalid token cannot release any lease
        $locks->release($page, $userA, 'invalid-token-value');
        $this->assertTrue($locks->owns($page, $userA, $tab1['token']));
        $this->assertTrue($locks->owns($page, $userA, $tab2['token']));

        // Close Tab 2 -> Tab 1 remains active, User B still gets 423
        $locks->release($page, $userA, $tab2['token']);
        $this->assertTrue($locks->owns($page, $userA, $tab1['token']));
        $this->assertFalse($locks->owns($page, $userA, $tab2['token']));

        $this->actingAs($userB)
            ->postJson(route('builder.api.lock-heartbeat', ['page' => $page->id]))
            ->assertStatus(423);

        // Close Tab 1 -> All leases released, User B can now acquire
        $locks->release($page, $userA, $tab1['token']);
        $this->assertNull($locks->current($page));

        $this->actingAs($userB)
            ->postJson(route('builder.api.lock-heartbeat', ['page' => $page->id]))
            ->assertOk()
            ->assertJsonPath('acquired', true);
    }

    public function test_expired_leases_are_pruned_and_allow_another_user_to_acquire(): void
    {
        $userA = User::factory()->create(['role' => Role::Administrator]);
        $userB = User::factory()->create(['role' => Role::Editor]);
        $page = Page::query()->create([
            'author_id' => $userA->id,
            'title' => 'Expired Lease Page',
            'slug' => 'expired-lease-'.uniqid(),
            'status' => Page::STATUS_DRAFT,
            'document' => ['schema_version' => 1, 'blocks' => []],
            'schema_version' => 1,
        ]);

        $locks = app(PageEditLockService::class);
        $tab1 = $locks->acquire($page, $userA);
        $this->assertTrue($tab1['acquired']);

        // Expire all leases + parent lock
        PageEditLockLease::query()->update(['expires_at' => now()->subMinute()]);
        $locks->current($page)?->forceFill(['expires_at' => now()->subMinute()])->save();

        $userBAcquire = $locks->acquire($page, $userB);
        $this->assertTrue($userBAcquire['acquired']);
        $this->assertTrue($locks->owns($page, $userB, $userBAcquire['token']));
        $this->assertFalse($locks->owns($page, $userA, $tab1['token']));
    }
}
