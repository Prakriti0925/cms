<?php

namespace App\PageBuilder;

use Illuminate\Support\Facades\View;

class PageRenderer
{
    public function __construct(
        private readonly BlockRegistry $registry,
        private readonly BlockMigrator $migrator,
        private readonly DocumentSchema $schema,
        private readonly string $missingBlockView = 'theme::blocks.missing',
    ) {}

    /**
     * Render a page builder document to HTML.
     *
     * @param  array<string, mixed>  $document
     */
    public function render(array $document): string
    {
        $validated = $this->schema->validate($document);
        $rendered = [];

        foreach ($validated['blocks'] as $block) {
            $type = $block['type'];
            $blockVersion = $block['schema_version'] ?? 1;
            $data = is_array($block['data'] ?? null) ? $block['data'] : [];

            $definition = $this->registry->get($type);

            if ($definition === null || ! View::exists($definition->view())) {
                $rendered[] = View::make($this->missingBlockView, [
                    'type' => $type,
                    'schemaVersion' => $blockVersion,
                ])->render();

                continue;
            }

            $migratedData = $this->migrator->migrate($definition, $data, $blockVersion);

            $rendered[] = View::make($definition->view(), [
                'block' => $definition,
                'data' => $migratedData,
            ])->render();
        }

        return implode("\n", $rendered);
    }
}
