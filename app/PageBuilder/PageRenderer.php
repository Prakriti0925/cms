<?php

namespace App\PageBuilder;

use App\Filament\Pages\VisualPageBuilder;
use App\Licensing\LicenseManager;
use App\PageBuilder\Exceptions\InvalidDocumentSchemaException;
use App\PageBuilder\Models\BlockPreset;
use App\PageBuilder\Models\GlobalClass;
use Illuminate\Support\Facades\Schema;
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
        return implode("\n", $this->renderBlockHtml($document, $context));
    }

    /**
     * Render every top-level block separately, keyed by its document index.
     *
     * The visual builder uses this to send only the blocks that changed instead
     * of replacing the whole canvas DOM on every edit.
     *
     * @param  array<string, mixed>  $document
     * @param  array<string, mixed>  $context
     * @return array<int, string>
     */
    public function renderBlockHtml(array $document, array $context = []): array
    {
        // Rendering must remain tolerant of legacy values. Draft saves validate
        // against inspector fields, but block templates and the HTML sanitizer
        // still need to receive older data so they can sanitize or fall back
        // individually instead of failing the whole public page.
        $validated = [
            'schema_version' => is_int($document['schema_version'] ?? null)
                ? $document['schema_version']
                : DocumentSchema::CURRENT_VERSION,
            'blocks' => is_array($document['blocks'] ?? null)
                ? array_values(array_filter(
                    $document['blocks'],
                    static fn (mixed $block): bool => is_array($block)
                        && isset($block['type'])
                        && is_string($block['type']),
                ))
                : [],
        ];

        $editorMode = (bool) ($context['editor_mode'] ?? false);
        $indexOffset = is_int($context['block_index_offset'] ?? null) ? $context['block_index_offset'] : 0;
        $dynamicResolver = $this->dynamicFields ?? app(DynamicFieldResolver::class);
        $rendered = [];
        $usedAnchors = [];

        // Batch-load all linked BlockPresets and referenced GlobalClass slugs recursively to eliminate N+1 queries.
        $linkedPresetIds = [];
        $referencedSlugs = [];
        $collectBatchRefs = function (array $items) use (&$collectBatchRefs, &$linkedPresetIds, &$referencedSlugs): void {
            foreach ($items as $block) {
                if (! is_array($block)) {
                    continue;
                }
                $presetId = $block['preset_id'] ?? null;
                $syncMode = (string) ($block['sync_mode'] ?? BlockPreset::SYNC_DETACHED);
                if ($presetId !== null && $syncMode === BlockPreset::SYNC_LINKED) {
                    $linkedPresetIds[] = (int) $presetId;
                }

                $slugs = $block['global_classes'] ?? ($block['data']['global_classes'] ?? []);
                if (is_array($slugs)) {
                    foreach ($slugs as $slug) {
                        if (is_string($slug) && preg_match('/^[a-z][a-z0-9-]*$/i', $slug)) {
                            $referencedSlugs[] = $slug;
                        }
                    }
                }

                $data = is_array($block['data'] ?? null) ? $block['data'] : [];
                if (is_array($data['blocks'] ?? null) && $data['blocks'] !== []) {
                    $collectBatchRefs($data['blocks']);
                }
                if (is_array($data['columns'] ?? null)) {
                    foreach ($data['columns'] as $col) {
                        if (is_array($col['blocks'] ?? null) && $col['blocks'] !== []) {
                            $collectBatchRefs($col['blocks']);
                        }
                    }
                }
            }
        };
        $collectBatchRefs($validated['blocks']);

        $linkedPresets = $linkedPresetIds !== []
            ? BlockPreset::query()->whereIn('id', array_values(array_unique($linkedPresetIds)))->get()->keyBy('id')
            : collect();

        $assetCollector = app(PageAssetCollector::class);

        $globalClasses = ($referencedSlugs !== [] && Schema::hasTable('global_classes'))
            ? GlobalClass::query()->whereIn('slug', array_values(array_unique($referencedSlugs)))->get()
            : collect();

        $rootTokenCss = app(DesignSystemService::class)->compileRootCss();
        if ($rootTokenCss !== '') {
            $assetCollector->addCompiledCss($rootTokenCss);
        }

        $compiledCss = BlockStyleHelper::compilePageCss($validated['blocks'], $globalClasses);
        if ($compiledCss !== '') {
            $assetCollector->addCompiledCss($compiledCss);
        }

        foreach ($validated['blocks'] as $index => $block) {
            $type = $block['type'];
            $blockVersion = $block['schema_version'] ?? 1;
            $data = is_array($block['data'] ?? null) ? $block['data'] : [];
            if (! $editorMode && ! empty($data['_hidden'])) {
                continue;
            }
            $style = is_array($data['style'] ?? ($block['style'] ?? null)) ? ($data['style'] ?? $block['style']) : [];
            $motion = is_string($data['motion'] ?? ($block['motion'] ?? null)) && in_array($data['motion'] ?? $block['motion'], ['none', 'fade_up', 'fade_in'], true)
                ? (string) ($data['motion'] ?? $block['motion'])
                : 'none';

            if (! empty($block['preset_id'])) {
                $syncMode = (string) ($block['sync_mode'] ?? BlockPreset::SYNC_DETACHED);
                if ($syncMode === BlockPreset::SYNC_LINKED) {
                    $preset = $linkedPresets->get((int) $block['preset_id']);
                    if ($preset === null || $preset->block_type !== $type) {
                        $rendered[$index] = View::make($this->missingBlockView, [
                            'type' => $type,
                            'schemaVersion' => $blockVersion,
                            'reason' => 'missing_preset',
                        ])->render();

                        continue;
                    }

                    $masterData = is_array($preset->data) ? $preset->data : [];
                    $instanceOverrides = is_array($block['overrides'] ?? null) ? $block['overrides'] : [];
                    $data = array_merge($masterData, $instanceOverrides);
                    $blockVersion = $preset->schema_version;
                }
            }

            $definition = $this->registry->get($type);

            if ($definition === null || ! View::exists($definition->view())) {
                $rendered[$index] = $editorMode
                    ? View::make($this->missingBlockView, [
                        'type' => $type,
                        'schemaVersion' => $blockVersion,
                        'reason' => 'missing',
                    ])->render()
                    : '<!-- cms:block-unavailable:'.e($type).' -->';

                continue;
            }

            $requiredProduct = $definition->requiresProduct();
            if ($requiredProduct !== null && ! app(LicenseManager::class)->isProductEntitled($requiredProduct)) {
                $rendered[$index] = $editorMode
                    ? View::make($this->missingBlockView, [
                        'type' => $type,
                        'schemaVersion' => $blockVersion,
                        'reason' => 'license_required',
                        'productSlug' => $requiredProduct,
                    ])->render()
                    : '<!-- cms:block-unlicensed:'.e($type).' -->';

                continue;
            }

            if (! $definition->isCompatible()) {
                $rendered[$index] = View::make($this->missingBlockView, [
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

                $rendered[$index] = View::make($this->missingBlockView, [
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

            $blockId = is_string($block['id'] ?? null) && $block['id'] !== '' ? $block['id'] : 'block-'.$index;
            $isLinkedPreset = ! empty($block['preset_id'])
                && ((string) ($block['sync_mode'] ?? BlockPreset::SYNC_DETACHED)) === BlockPreset::SYNC_LINKED;

            $assetCollector->addAssets($definition->assets());

            $html = View::make($definition->view(), [
                'block' => $definition,
                'data' => $resolvedData,
                'context' => $context,
                'editorMode' => $editorMode,
                'blockId' => $blockId,
            ])->render();

            $inlineCss = BlockStyleHelper::toInlineCss($style);
            $safeBlockId = preg_replace('/[^a-z0-9_-]/i', '', $blockId) ?: 'block-'.$index;
            $safeBlockClass = 'cms-blk-'.$safeBlockId;
            $classes = array_merge(['cms-block-wrapper', $safeBlockClass], BlockStyleHelper::toWrapperClasses($style));
            $blockGlobalClasses = $block['global_classes'] ?? ($block['data']['global_classes'] ?? []);
            if (is_array($blockGlobalClasses)) {
                foreach ($blockGlobalClasses as $gcSlug) {
                    if (is_string($gcSlug) && preg_match('/^[a-z][a-z0-9-]*$/i', $gcSlug)) {
                        $classes[] = 'cms-cls-'.$gcSlug;
                    }
                }
            }
            if ($motion !== 'none') {
                $classes[] = 'cms-motion';
                $classes[] = 'cms-motion--'.$motion;
            }

            $styleAttr = $inlineCss !== '' ? ' style="'.e($inlineCss).'"' : '';
            $motionAttr = $motion !== 'none' ? ' data-cms-motion="'.e($motion).'"' : '';

            $displayIndex = $index + $indexOffset;
            $editorAttrs = '';
            if ($editorMode) {
                $editorAttrs .= sprintf(
                    ' data-cms-block-id="%s" data-cms-block-type="%s" data-cms-block-index="%d"',
                    e($blockId),
                    e($type),
                    $displayIndex
                );
                if (! empty($data['_hidden'])) {
                    $editorAttrs .= ' data-cms-hidden="1"';
                }
                if (! empty($data['_locked']) || ! empty($block['locks']['move'])) {
                    $editorAttrs .= ' data-cms-locked="1"';
                }

                if ($isLinkedPreset) {
                    $editorAttrs .= ' data-cms-preset-linked="1"';
                }

                $activeLocks = [];
                if (is_array($block['locks'] ?? null)) {
                    foreach (['move', 'delete', 'content_only'] as $lockKey) {
                        if (! empty($block['locks'][$lockKey])) {
                            $activeLocks[] = $lockKey;
                        }
                    }
                }
                if ($activeLocks !== []) {
                    $editorAttrs .= ' data-cms-locked="'.e(implode(',', $activeLocks)).'"';
                }

                if ($type === 'image') {
                    if (trim((string) ($resolvedData['alt'] ?? '')) === '') {
                        $editorAttrs .= ' data-cms-missing-alt="1"';
                    }
                    if (trim((string) ($resolvedData['media_url'] ?? '')) === '') {
                        $editorAttrs .= ' data-cms-empty-media="1"';
                    }
                }
            }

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

            $rendered[$index] = sprintf(
                '<div%s class="%s" data-block-index="%d" data-block-uid="%s"%s%s%s>%s</div>',
                $anchorAttr,
                e(implode(' ', $classes)),
                $index,
                e($safeBlockId),
                $editorAttrs,
                $motionAttr,
                $styleAttr,
                $html,
            );
        }

        return $rendered;
    }
}
