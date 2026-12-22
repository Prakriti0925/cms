<?php

namespace App\Console\Commands;

use App\Content\Models\Page;
use App\Content\Models\Post;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class GenerateSitemapCommand extends Command
{
    protected $signature = 'cms:sitemap-generate {--output= : Output path for sitemap.xml (defaults to public/sitemap.xml)}';

    protected $description = 'Generate public/sitemap.xml from published CMS pages and posts';

    public function handle(): int
    {
        $baseUrl = rtrim((string) config('app.url', 'http://127.0.0.1:8000'), '/');
        $urls = [];

        if (Schema::hasTable('pages')) {
            Page::query()
                ->published()
                ->orderBy('slug')
                ->get()
                ->each(function (Page $page) use (&$urls, $baseUrl): void {
                    $path = $page->slug === 'home' ? '/' : '/'.ltrim($page->slug, '/');
                    $urls[] = [
                        'loc' => $baseUrl.$path,
                        'lastmod' => ($page->updated_at ?? now())->toAtomString(),
                    ];
                });
        }

        if (Schema::hasTable('posts')) {
            Post::query()
                ->published()
                ->orderBy('slug')
                ->get()
                ->each(function (Post $post) use (&$urls, $baseUrl): void {
                    $urls[] = [
                        'loc' => $baseUrl.'/posts/'.ltrim($post->slug, '/'),
                        'lastmod' => ($post->updated_at ?? now())->toAtomString(),
                    ];
                });
        }

        $xmlLines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
        ];

        foreach ($urls as $entry) {
            $xmlLines[] = '  <url>';
            $xmlLines[] = '    <loc>'.e($entry['loc']).'</loc>';
            $xmlLines[] = '    <lastmod>'.e($entry['lastmod']).'</lastmod>';
            $xmlLines[] = '  </url>';
        }

        $xmlLines[] = '</urlset>';

        $outputPath = (string) ($this->option('output') ?: public_path('sitemap.xml'));
        File::ensureDirectoryExists(dirname($outputPath));
        File::put($outputPath, implode("\n", $xmlLines)."\n");

        $this->info("Generated sitemap with ".count($urls)." URLs at {$outputPath}");

        return self::SUCCESS;
    }
}
