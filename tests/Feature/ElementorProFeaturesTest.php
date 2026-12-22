<?php

namespace Tests\Feature;

use App\Content\Models\FormSubmission;
use App\Content\Models\Page;
use App\Content\Models\Post;
use App\Core\Enums\Role;
use App\Core\Models\SiteSetting;
use App\Models\User;
use App\PageBuilder\DynamicFieldResolver;
use App\PageBuilder\Models\BlockPreset;
use App\PageBuilder\PageRenderer;
use App\Themes\Models\TemplateAssignment;
use App\Themes\TemplateResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ElementorProFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_template_resolver_precedence_exact_pattern_scope_global_and_default_fallback(): void
    {
        $resolver = app(TemplateResolver::class);

        // No assignments -> null (default theme fallback).
        $this->assertNull($resolver->resolve('header', 'page', 1, 'about'));

        $global = TemplateAssignment::query()->create([
            'name' => 'Global Header',
            'location' => 'header',
            'scope' => 'global',
            'priority' => 10,
            'is_active' => true,
        ]);

        $this->assertSame($global->id, $resolver->resolve('header', 'page', 1, 'about')?->id);

        $scopeDefault = TemplateAssignment::query()->create([
            'name' => 'Page Scope Default',
            'location' => 'header',
            'scope' => 'page',
            'priority' => 10,
            'is_active' => true,
        ]);

        $this->assertSame($scopeDefault->id, $resolver->resolve('header', 'page', 1, 'about')?->id);

        $pattern = TemplateAssignment::query()->create([
            'name' => 'Landing Pattern',
            'location' => 'header',
            'scope' => 'page',
            'slug_pattern' => 'landing-*',
            'priority' => 10,
            'is_active' => true,
        ]);

        $this->assertSame($pattern->id, $resolver->resolve('header', 'page', 99, 'landing-promo')?->id);
        $this->assertSame($scopeDefault->id, $resolver->resolve('header', 'page', 99, 'about')?->id);

        $exact = TemplateAssignment::query()->create([
            'name' => 'Exact Target Header',
            'location' => 'header',
            'scope' => 'page',
            'target_id' => 99,
            'priority' => 1,
            'is_active' => true,
        ]);

        $this->assertSame($exact->id, $resolver->resolve('header', 'page', 99, 'landing-promo')?->id);
    }

    public function test_block_presets_detached_vs_linked_and_deleted_linked_preset_fallback(): void
    {
        $preset = BlockPreset::query()->create([
            'name' => 'Global CTA',
            'block_type' => 'cta',
            'schema_version' => 1,
            'sync_mode' => BlockPreset::SYNC_LINKED,
            'data' => [
                'heading' => 'Live Linked Heading',
                'button_label' => 'Click Me',
                'button_url' => '/go',
            ],
        ]);

        $renderer = app(PageRenderer::class);

        // Linked preset resolves live data from BlockPreset.
        $linkedHtml = $renderer->render([
            'schema_version' => 1,
            'blocks' => [
                [
                    'type' => 'cta',
                    'schema_version' => 1,
                    'preset_id' => $preset->id,
                    'sync_mode' => BlockPreset::SYNC_LINKED,
                    'data' => ['heading' => 'Stale Snapshot'],
                ],
            ],
        ]);
        $this->assertStringContainsString('Live Linked Heading', $linkedHtml);

        // Detached preset uses its own snapshot data.
        $detachedHtml = $renderer->render([
            'schema_version' => 1,
            'blocks' => [
                [
                    'type' => 'cta',
                    'schema_version' => 1,
                    'preset_id' => $preset->id,
                    'sync_mode' => BlockPreset::SYNC_DETACHED,
                    'data' => [
                        'heading' => 'Detached Snapshot Heading',
                        'button_label' => 'Go',
                        'button_url' => '/detached',
                    ],
                ],
            ],
        ]);
        $this->assertStringContainsString('Detached Snapshot Heading', $detachedHtml);

        // Deleting a linked preset falls back safely to missing.blade.php.
        $preset->delete();
        $fallbackHtml = $renderer->render([
            'schema_version' => 1,
            'blocks' => [
                [
                    'type' => 'cta',
                    'schema_version' => 1,
                    'preset_id' => $preset->id,
                    'sync_mode' => BlockPreset::SYNC_LINKED,
                    'data' => [],
                ],
            ],
        ]);
        $this->assertStringContainsString('data-fallback-reason="missing_preset"', $fallbackHtml);
    }

    public function test_dynamic_field_resolver_resolves_tags_defaults_and_sanitizes_unsafe_urls(): void
    {
        SiteSetting::setValue('site.name', 'Acme CMS');
        $author = User::factory()->create(['name' => 'Jane Doe']);
        $post = Post::query()->create([
            'title' => 'Launch Day',
            'slug' => 'launch-day',
            'excerpt' => 'Big release',
            'author_id' => $author->id,
        ]);

        $resolver = app(DynamicFieldResolver::class);

        $resolved = $resolver->resolve([
            'heading' => '{{ post.title | "Untitled" }} — {{ site.name }}',
            'subheading' => 'By {{ author.name }} | {{ page.title | "Default Page" }}',
            'cta_url' => 'javascript:alert(1)',
            'button_url' => '/valid-path',
        ], ['post' => $post]);

        $this->assertSame('Launch Day — Acme CMS', $resolved['heading']);
        $this->assertSame('By Jane Doe | Default Page', $resolved['subheading']);
        $this->assertSame('#', $resolved['cta_url']);
        $this->assertSame('/valid-path', $resolved['button_url']);
    }

    public function test_public_form_submission_validation_honeypot_and_persistence(): void
    {
        $page = Page::query()->create([
            'title' => 'Contact',
            'slug' => 'contact',
            'status' => Page::STATUS_PUBLISHED,
        ]);

        // Honeypot filled -> rejected with 422 and not stored.
        $this->postJson('/forms/contact/submit', [
            '_hp_website' => 'http://spam.bot',
            'name' => 'Bot',
            'email' => 'bot@spam.test',
            'message' => 'Buy now',
        ])->assertStatus(422);

        $this->assertSame(0, FormSubmission::query()->count());

        // Valid submission persists to form_submissions.
        $this->postJson('/forms/contact/submit', [
            'name' => 'Alice',
            'email' => 'alice@example.com',
            'message' => 'Hello from the form block!',
            'page_id' => $page->id,
        ])->assertCreated()->assertJson(['status' => 'submitted']);

        $this->assertDatabaseHas('form_submissions', [
            'form_key' => 'contact',
            'page_id' => $page->id,
        ]);
    }

    public function test_rbac_enforcement_on_template_assignments_block_presets_and_form_submissions(): void
    {
        $admin = User::factory()->create(['role' => Role::Administrator]);
        $editor = User::factory()->create(['role' => Role::Editor]);
        $author = User::factory()->create(['role' => Role::Author]);

        foreach (['/admin/template-assignments', '/admin/block-presets', '/admin/form-submissions'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
            $this->actingAs($editor)->get($url)->assertOk();
            $this->actingAs($author)->get($url)->assertForbidden();
        }
    }
}
