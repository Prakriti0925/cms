<?php

namespace App\Preview;

use App\Content\Models\Menu;
use App\Content\Models\Page;
use App\Content\Services\MenuNormalizer;
use App\PageBuilder\DocumentSchema;
use App\PageBuilder\PageRenderer;
use App\Preview\Models\PreviewSession;

class PreviewRenderer
{
    public function __construct(
        private readonly PageRenderer $pageRenderer,
    ) {}

    /**
     * Render a preview strictly from isolated HTML/Blade/JSON fixtures (never executing unverified PHP).
     */
    public function render(PreviewSession $session): string
    {
        $config = $session->configuration;
        $themeTokens = is_array($config?->theme_tokens) ? $config->theme_tokens : [];
        $fixturePayload = is_array($config?->fixture_payload) ? $config->fixture_payload : [];
        $overrides = is_array($config?->overrides) ? $config->overrides : [];

        $menuVariantOverride = is_string($overrides['primary_menu_variant'] ?? null)
            ? $overrides['primary_menu_variant']
            : null;
        $primaryMenu = Menu::query()->where('location', 'primary')->latest('updated_at')->first();
        $primaryMenuData = app(MenuNormalizer::class)->normalizeMenu($primaryMenu, 'primary', $menuVariantOverride);

        if (! empty($fixturePayload['blocks']) && is_array($fixturePayload['blocks'])) {
            $document = [
                'schema_version' => DocumentSchema::CURRENT_VERSION,
                'blocks' => $fixturePayload['blocks'],
            ];
            $title = (string) ($fixturePayload['title'] ?? 'Preview Fixture');
        } elseif ($session->mode === 'live') {
            $page = Page::query()->published()->where('slug', 'home')->first();
            $title = $page?->title ?? 'Live Preview';
            $document = $page?->document ?? $this->demoDocument();
        } else {
            $title = 'Sample Demo Preview';
            $document = $this->demoDocument();
        }

        $renderedBlocks = $this->pageRenderer->render($document);

        return view('theme::page', [
            'page' => new Page([
                'title' => $title,
                'slug' => 'preview',
            ]),
            'renderedBlocks' => $renderedBlocks,
            'themeTokens' => $themeTokens,
            'primaryMenu' => $primaryMenu,
            'primaryMenuData' => $primaryMenuData,
        ])->render();
    }

    /**
     * @return array{schema_version: int, blocks: array<int, array<string, mixed>>}
     */
    private function demoDocument(): array
    {
        return [
            'schema_version' => DocumentSchema::CURRENT_VERSION,
            'blocks' => [
                [
                    'type' => 'hero',
                    'schema_version' => 1,
                    'data' => [
                        'eyebrow' => 'Preview Studio',
                        'heading' => 'Sample Demo Content',
                        'subheading' => 'Rendered in an isolated, stateless preview context without mutating live data.',
                        'cta_label' => 'Explore',
                        'cta_url' => '#main-content',
                    ],
                ],
                [
                    'type' => 'text',
                    'schema_version' => 1,
                    'data' => [
                        'heading' => 'Isolated Preview',
                        'body' => 'Theme tokens and fixture overrides are ephemeral and scoped to this preview session.',
                    ],
                ],
            ],
        ];
    }
}
