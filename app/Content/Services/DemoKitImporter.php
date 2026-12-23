<?php

declare(strict_types=1);

namespace App\Content\Services;

use App\Content\Models\Menu;
use App\Content\Models\Page;
use App\Core\Audit\AuditLogger;
use App\Core\Models\SiteSetting;
use App\PageBuilder\HtmlSanitizer;
use App\PageBuilder\Models\GlobalClass;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class DemoKitImporter
{
    public function __construct(
        private readonly HtmlSanitizer $sanitizer,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Import a bundled starter site kit inside a DB transaction with a pre-import rollback snapshot.
     *
     * @param  array<string, mixed>  $kit
     * @return array{snapshot_path: string, pages: int, menus: int, global_classes: int}
     */
    public function import(array $kit): array
    {
        $snapshotPath = $this->writeRollbackSnapshot();

        $counts = DB::transaction(function () use ($kit): array {
            $pagesCount = 0;
            $menusCount = 0;
            $classesCount = 0;

            if (is_array($kit['theme_tokens'] ?? null)) {
                $safeTokens = [];
                foreach ($kit['theme_tokens'] as $k => $v) {
                    if (is_string($k) && str_starts_with($k, '--cms-') && is_scalar($v)) {
                        $safeTokens[$k] = trim((string) $v);
                    }
                }
                if ($safeTokens !== []) {
                    SiteSetting::setValue('theme.tokens', $safeTokens);
                }
            }

            foreach (($kit['global_classes'] ?? []) as $gc) {
                if (! is_array($gc) || empty($gc['name'])) {
                    continue;
                }
                $slug = Str::slug((string) ($gc['slug'] ?? $gc['name']));
                if ($slug === '') {
                    continue;
                }
                GlobalClass::query()->updateOrCreate(
                    ['slug' => $slug],
                    [
                        'name' => (string) $gc['name'],
                        'category' => isset($gc['category']) ? (string) $gc['category'] : null,
                        'styles' => is_array($gc['styles'] ?? null) ? $gc['styles'] : [],
                        'created_by' => Auth::id(),
                    ]
                );
                $classesCount++;
            }

            foreach (($kit['pages'] ?? []) as $p) {
                if (! is_array($p) || empty($p['title'])) {
                    continue;
                }
                $slug = Str::slug((string) ($p['slug'] ?? $p['title']));
                $doc = is_array($p['document'] ?? null) ? $p['document'] : ['schema_version' => 1, 'blocks' => []];
                $doc['blocks'] = $this->sanitizeBlocks(is_array($doc['blocks'] ?? null) ? $doc['blocks'] : []);

                Page::query()->updateOrCreate(
                    ['slug' => $slug],
                    [
                        'title' => (string) $p['title'],
                        'status' => Page::STATUS_PUBLISHED,
                        'published_at' => now(),
                        'schema_version' => (int) ($doc['schema_version'] ?? 1),
                        'document' => $doc,
                        'author_id' => Auth::id(),
                    ]
                );
                $pagesCount++;
            }

            foreach (($kit['menus'] ?? []) as $m) {
                if (! is_array($m) || empty($m['name']) || empty($m['location'])) {
                    continue;
                }
                Menu::query()->updateOrCreate(
                    ['location' => (string) $m['location']],
                    [
                        'name' => (string) $m['name'],
                        'slug' => Str::slug((string) ($m['slug'] ?? $m['name'])),
                        'variant' => (string) ($m['variant'] ?? 'inline'),
                        'items' => is_array($m['items'] ?? null) ? $m['items'] : [],
                    ]
                );
                $menusCount++;
            }

            return [
                'pages' => $pagesCount,
                'menus' => $menusCount,
                'global_classes' => $classesCount,
            ];
        });

        $this->auditLogger->record('demo_kit.imported', null, [
            'snapshot_path' => $snapshotPath,
            ...$counts,
        ]);

        return ['snapshot_path' => $snapshotPath, ...$counts];
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaultStarterKit(): array
    {
        return [
            'theme_tokens' => [
                '--cms-color-primary' => '#1d4ed8',
                '--cms-color-surface' => '#f8fafc',
            ],
            'global_classes' => [
                [
                    'name' => 'Starter Card',
                    'slug' => 'starter-card',
                    'styles' => ['base' => ['normal' => ['padding' => '1.5rem', 'border_radius' => '0.75rem', 'box_shadow' => 'sm']]],
                ],
            ],
            'pages' => [
                [
                    'title' => 'Home',
                    'slug' => 'home',
                    'document' => [
                        'schema_version' => 1,
                        'blocks' => [
                            [
                                'id' => Str::uuid()->toString(),
                                'type' => 'hero',
                                'schema_version' => 1,
                                'data' => [
                                    'eyebrow' => 'Welcome',
                                    'heading' => 'Your New Modular CMS',
                                    'subheading' => 'Built with Laravel 13, Filament v5, and the Atomic Visual Page Builder.',
                                    'cta_label' => 'Open Admin',
                                    'cta_url' => '/admin',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            'menus' => [
                [
                    'name' => 'Primary Navigation',
                    'slug' => 'primary-navigation',
                    'location' => 'primary',
                    'variant' => 'inline',
                    'items' => [
                        ['label' => 'Home', 'source' => 'custom', 'url' => '/'],
                        ['label' => 'Blog', 'source' => 'custom', 'url' => '/blog'],
                    ],
                ],
            ],
        ];
    }

    private function writeRollbackSnapshot(): string
    {
        $dir = storage_path('app/backups');
        File::ensureDirectoryExists($dir);

        $path = $dir.DIRECTORY_SEPARATOR.'demo-kit-snapshot-'.now()->format('Ymd-His').'.json';
        $payload = [
            'created_at' => now()->toIso8601String(),
            'pages' => Page::query()->get(['id', 'title', 'slug', 'document'])->toArray(),
            'menus' => Menu::query()->get(['id', 'name', 'location', 'items'])->toArray(),
            'global_classes' => GlobalClass::query()->get(['id', 'name', 'slug', 'styles'])->toArray(),
        ];

        File::put($path, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return $path;
    }

    /**
     * @param  array<int, mixed>  $blocks
     * @return array<int, array<string, mixed>>
     */
    private function sanitizeBlocks(array $blocks): array
    {
        $cleaned = [];
        foreach ($blocks as $block) {
            if (! is_array($block) || empty($block['type'])) {
                continue;
            }
            $data = is_array($block['data'] ?? null) ? $block['data'] : [];
            foreach (['body', 'description', 'subheading'] as $richKey) {
                if (isset($data[$richKey]) && (is_string($data[$richKey]) || is_array($data[$richKey]))) {
                    $data[$richKey] = $this->sanitizer->sanitize($data[$richKey]);
                }
            }
            $block['id'] = is_string($block['id'] ?? null) && $block['id'] !== '' ? $block['id'] : Str::uuid()->toString();
            $block['data'] = $data;
            $cleaned[] = $block;
        }

        return $cleaned;
    }
}
