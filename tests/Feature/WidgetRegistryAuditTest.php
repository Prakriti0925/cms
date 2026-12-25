<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\PageBuilder\BlockRegistry;
use App\PageBuilder\PageRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class WidgetRegistryAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_registered_widget_has_valid_view_exposed_arrays_and_renders_without_page_context(): void
    {
        $registry = app(BlockRegistry::class);
        $renderer = app(PageRenderer::class);
        $supportedTypes = ['text', 'textarea', 'richtext', 'select', 'url', 'media', 'toggle', 'number', 'repeater'];

        $all = $registry->all();
        $this->assertGreaterThanOrEqual(40, count($all));

        foreach ($all as $definition) {
            $type = $definition->type();

            $this->assertTrue(
                View::exists($definition->view()),
                "Widget [{$type}] references missing view [{$definition->view()}]."
            );

            $fields = $definition->inspectorFields();
            $fieldNames = array_column($fields, 'name');

            foreach ($fields as $field) {
                $fieldType = (string) ($field['type'] ?? '');
                $this->assertContains(
                    $fieldType,
                    $supportedTypes,
                    "Widget [{$type}] has unsupported inspector field type [{$fieldType}]."
                );
                if ($fieldType === 'repeater') {
                    $this->assertNotEmpty(
                        $field['schema'] ?? [],
                        "Widget [{$type}] repeater [{$field['name']}] must define a non-empty schema."
                    );
                }
            }

            foreach ($definition->defaultData() as $key => $value) {
                if (is_array($value) && ! in_array($key, ['blocks', 'columns'], true)) {
                    $this->assertContains(
                        $key,
                        $fieldNames,
                        "Widget [{$type}] has unexposed array default [{$key}] missing from inspectorFields()."
                    );
                }
            }

            $document = [
                'schema_version' => 1,
                'blocks' => [[
                    'id' => 'audit-'.$type,
                    'type' => $type,
                    'schema_version' => $definition->schemaVersion(),
                    'data' => $definition->defaultData(),
                ]],
            ];

            // Render without $context['page'] (e.g. DesignStudio / template part)
            $publishedHtml = $renderer->render($document, ['editor_mode' => false]);
            $editorHtml = $renderer->render($document, ['editor_mode' => true]);

            $this->assertNotSame('', trim($publishedHtml), "Widget [{$type}] rendered empty published HTML.");
            $this->assertNotSame('', trim($editorHtml), "Widget [{$type}] rendered empty editor HTML.");
            $this->assertStringNotContainsString('cms:block-unavailable', $publishedHtml);
        }
    }

    public function test_tabs_and_accordion_render_sanitized_inspector_content_and_legacy_blocks(): void
    {
        $renderer = app(PageRenderer::class);

        $html = $renderer->render([
            'schema_version' => 1,
            'blocks' => [
                [
                    'id' => 'tabs-1',
                    'type' => 'tabs',
                    'schema_version' => 1,
                    'data' => [
                        'tabs' => [
                            ['title' => 'Inspector Tab', 'content' => '<p>Hello <strong>Tab</strong><script>alert(1)</script></p>'],
                            ['title' => 'Legacy Tab', 'blocks' => [['type' => 'text', 'data' => ['body' => '<p>Legacy block body</p>']]]],
                        ],
                    ],
                ],
                [
                    'id' => 'acc-1',
                    'type' => 'accordion',
                    'schema_version' => 1,
                    'data' => [
                        'items' => [
                            ['title' => 'FAQ 1', 'open' => true, 'content' => '<p>Sanitized <em>answer</em><script>alert(2)</script></p>'],
                            ['title' => 'FAQ 2', 'open' => false, 'blocks' => [['type' => 'text', 'data' => ['body' => '<p>Legacy FAQ</p>']]]],
                        ],
                    ],
                ],
            ],
        ], ['editor_mode' => false]);

        $this->assertStringContainsString('Hello <strong>Tab</strong>', $html);
        $this->assertStringContainsString('Legacy block body', $html);
        $this->assertStringContainsString('Sanitized <em>answer</em>', $html);
        $this->assertStringContainsString('Legacy FAQ', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }

    public function test_carousel_and_pricing_table_render_all_inspector_fields_safely(): void
    {
        $carouselHtml = View::make('theme::blocks.carousel', [
            'data' => [
                'autoplay' => true,
                'loop' => true,
                'show_arrows' => true,
                'show_dots' => true,
                'slides' => [
                    [
                        'image_url' => '/storage/slide1.jpg',
                        'heading' => 'Launch Offer',
                        'caption' => 'Fast modular CMS',
                        'cta_label' => 'Buy Now',
                        'cta_url' => 'https://example.com/buy',
                    ],
                    [
                        'image_url' => 'javascript:alert(1)',
                        'heading' => 'Unsafe URL Slide',
                        'cta_label' => 'Blocked',
                        'cta_url' => 'javascript:alert(2)',
                    ],
                ],
            ],
            'editorMode' => false,
            'blockId' => 'car-1',
        ])->render();

        $this->assertStringContainsString('/storage/slide1.jpg', $carouselHtml);
        $this->assertStringContainsString('Launch Offer', $carouselHtml);
        $this->assertStringContainsString('https://example.com/buy', $carouselHtml);
        $this->assertStringNotContainsString('javascript:alert', $carouselHtml);
        $this->assertStringContainsString('prefers-reduced-motion', $carouselHtml);

        $pricingHtml = View::make('theme::blocks.pricing-table', [
            'data' => [
                'show_billing_toggle' => true,
                'currency' => '$',
                'plans' => [
                    [
                        'name' => 'Pro',
                        'monthly_price' => "49's",
                        'annual_price' => '39',
                        'popular' => true,
                        'features' => "Feature One\nFeature Two",
                        'cta_label' => 'Start',
                        'cta_url' => 'javascript:alert(3)',
                    ],
                ],
            ],
            'editorMode' => false,
            'blockId' => 'price-1',
        ])->render();

        $this->assertStringContainsString('Feature One', $pricingHtml);
        $this->assertStringContainsString('Feature Two', $pricingHtml);
        $this->assertStringNotContainsString('javascript:alert', $pricingHtml);
    }
}
