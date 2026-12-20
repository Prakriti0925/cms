<?php

namespace App\PageBuilder;

use App\PageBuilder\Exceptions\InvalidDocumentSchemaException;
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
                    'reason' => 'missing',
                ])->render();

                continue;
            }

            if (! $definition->isCompatible()) {
                $rendered[] = View::make($this->missingBlockView, [
                    'type' => $type,
                    'schemaVersion' => $blockVersion,
                    'reason' => 'incompatible',
                ])->render();

                continue;
            }

            try {
                $migratedData = $this->migrator->migrate($definition, $data, $blockVersion);
            } catch (InvalidDocumentSchemaException $e) {
                report($e);

                $rendered[] = View::make($this->missingBlockView, [
                    'type' => $type,
                    'schemaVersion' => $blockVersion,
                    'reason' => 'schema_mismatch',
                ])->render();

                continue;
            }

            $rendered[] = View::make($definition->view(), [
                'block' => $definition,
                'data' => $migratedData,
            ])->render();
        }

        return implode("\n", $rendered);
    }
}
