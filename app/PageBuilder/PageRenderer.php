<?php

namespace App\PageBuilder;

use App\Filament\Pages\VisualPageBuilder;
use App\PageBuilder\Exceptions\InvalidDocumentSchemaException;
use App\PageBuilder\Models\BlockPreset;
use Illuminate\Support\Facades\View;

class PageRenderer
{
    public function __construct(
        private readonly BlockRegistry $registry,
        private readonly BlockMigrator $migrator,
        private readonly DocumentSchema $schema,
        private readonly ?DynamicFieldResolver $dynamicFields = null,
        private readonly string $missingBlockView = 'theme::blocks.missing',
    ) {}

    /**
     * Render a page builder document to HTML.
     *
     * @param  array<string, mixed>  $document
     * @param  array<string, mixed>  $context
     */
    public function render(array $document, array $context = []): string
    {
        $validated = $this->schema->validate($document);
        $dynamicResolver = $this->dynamicFields ?? app(DynamicFieldResolver::class);
        $rendered = [];
        $usedAnchors = [];

        // Batch-load all linked BlockPresets in a single query to eliminate N+1 queries.
        $linkedPresetIds = [];
        foreach ($validated['blocks'] as $block) {
            $presetId = $block['preset_id'] ?? null;
            $syncMode = (string) ($block['sync_mode'] ?? BlockPreset::SYNC_DETACHED);
            if ($presetId !== null && $syncMode === BlockPreset::SYNC_LINKED) {
                $linkedPresetIds[] = (int) $presetId;
            }
        }

        $linkedPresets = $linkedPresetIds !== []
            ? BlockPreset::query()->whereIn('id', array_values(array_unique($linkedPresetIds)))->get()->keyBy('id')
            : collect();

        foreach ($validated['blocks'] as $index => $block) {
            $type = $block['type'];
            $blockVersion = $block['schema_version'] ?? 1;
            $data = is_array($block['data'] ?? null) ? $block['data'] : [];
            $style = is_array($data['style'] ?? ($block['style'] ?? null)) ? ($data['style'] ?? $block['style']) : [];
            $motion = is_string($data['motion'] ?? ($block['motion'] ?? null)) && in_array($data['motion'] ?? $block['motion'], ['none', 'fade_up', 'fade_in'], true)
                ? (string) ($data['motion'] ?? $block['motion'])
                : 'none';

            if (! empty($block['preset_id'])) {
                $syncMode = (string) ($block['sync_mode'] ?? BlockPreset::SYNC_DETACHED);
                if ($syncMode === BlockPreset::SYNC_LINKED) {
                    $preset = $linkedPresets->get((int) $block['preset_id']);
                    if ($preset === null || $preset->block_type !== $type) {
                        $rendered[] = View::make($this->missingBlockView, [
                            'type' => $type,
                            'schemaVersion' => $blockVersion,
                            'reason' => 'missing_preset',
                        ])->render();

                        continue;
                    }

                    $data = is_array($preset->data) ? $preset->data : [];
                    $blockVersion = $preset->schema_version;
                }
            }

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

            $resolvedData = $dynamicResolver->resolve($migratedData, $context);

            foreach (['body', 'description', 'subheading'] as $richKey) {
                if (isset($resolvedData[$richKey]) && (is_string($resolvedData[$richKey]) || is_array($resolvedData[$richKey]))) {
                    $resolvedData[$richKey] = VisualPageBuilder::sanitizeRichText($resolvedData[$richKey]);
                }
            }

            $html = View::make($definition->view(), [
                'block' => $definition,
                'data' => $resolvedData,
                'context' => $context,
            ])->render();

            $inlineCss = BlockStyleHelper::toInlineCss($style);
            $classes = array_merge(['cms-block-wrapper'], BlockStyleHelper::toWrapperClasses($style));
            if ($motion !== 'none') {
                $classes[] = 'cms-motion';
                $classes[] = 'cms-motion--'.$motion;
            }

            $styleAttr = $inlineCss !== '' ? ' style="'.e($inlineCss).'"' : '';
            $motionAttr = $motion !== 'none' ? ' data-cms-motion="'.e($motion).'"' : '';

            $anchorAttr = '';
            $rawAnchor = is_string($data['anchor'] ?? ($block['anchor'] ?? null))
                ? trim((string) ($data['anchor'] ?? $block['anchor']))
                : '';
            if ($rawAnchor !== '' && preg_match('/^[a-z][a-z0-9-]*$/i', $rawAnchor)) {
                $anchorKey = strtolower($rawAnchor);
                if (! isset($usedAnchors[$anchorKey])) {
                    $usedAnchors[$anchorKey] = true;
                    $anchorAttr = ' id="'.e($rawAnchor).'"';
                }
            }

            $rendered[] = sprintf(
                '<div%s class="%s" data-block-index="%d"%s%s>%s</div>',
                $anchorAttr,
                e(implode(' ', $classes)),
                $index,
                $motionAttr,
                $styleAttr,
                $html,
            );
        }

        return implode("\n", $rendered);
    }
}
