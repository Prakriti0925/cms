<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class MakeExtensionCommand extends Command
{
    protected $signature = 'cms:make-extension {slug : Lowercase kebab-case extension slug} {--type=blocks : Extension type (theme|blocks)} {--path= : Optional target base directory}';

    protected $description = 'Scaffold a modular CMS extension (manifest.json, ServiceProvider, BlockMigrator stub, and test template)';

    public function handle(): int
    {
        $slug = Str::slug((string) $this->argument('slug'));
        $type = strtolower((string) $this->option('type'));

        if ($slug === '' || ! in_array($type, ['theme', 'blocks'], true)) {
            $this->error('Provide a valid slug and --type=theme or --type=blocks.');

            return self::FAILURE;
        }

        $studly = Str::studly($slug);
        $baseDir = $this->option('path')
            ? rtrim((string) $this->option('path'), '/\\').DIRECTORY_SEPARATOR.$slug
            : storage_path('app/staging/extensions/'.$slug);

        File::ensureDirectoryExists($baseDir.'/src');
        File::ensureDirectoryExists($baseDir.'/tests');

        $manifest = [
            'name' => $studly,
            'slug' => $slug,
            'type' => $type,
            'version' => '1.0.0',
            'requires' => ['cms' => '^1.0', 'php' => '^8.3'],
            'dependencies' => [],
            'capabilities' => $type === 'theme' ? ['theme_tokens', 'layout_slots'] : ['blocks', 'hooks'],
            'asset_budget' => ['max_css_kb' => 50, 'max_js_kb' => 50],
            'entry_points' => ['provider' => "{$studly}\\Providers\\{$studly}ServiceProvider"],
            'preview' => ['fixture' => 'preview/fixture.json'],
            'permissions' => [],
            'integrity' => ['algorithm' => 'ed25519+sha256'],
        ];

        File::put($baseDir.'/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        File::put($baseDir."/src/{$studly}ServiceProvider.php", <<<PHP
<?php

declare(strict_types=1);

namespace {$studly}\\Providers;

use Illuminate\\Support\\ServiceProvider;

class {$studly}ServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void {}
}

PHP);

        File::put($baseDir."/src/{$studly}BlockMigrator.php", <<<PHP
<?php

declare(strict_types=1);

namespace {$studly};

class {$studly}BlockMigrator
{
    /**
     * @param  array<string, mixed>  \$data
     * @return array<string, mixed>
     */
    public function migrate(array \$data, int \$fromVersion): array
    {
        return \$data;
    }
}

PHP);

        File::put($baseDir."/tests/{$studly}Test.php", <<<PHP
<?php

declare(strict_types=1);

test('{$slug} manifest is valid', function (): void {
    expect(is_file(__DIR__.'/../manifest.json'))->toBeTrue();
});

PHP);

        $this->info("Scaffolded {$type} extension [{$slug}] at {$baseDir}");

        return self::SUCCESS;
    }
}
