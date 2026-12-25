<?php

declare(strict_types=1);

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class PricingTableBlock extends BlockDefinition
{
    public function type(): string { return 'pricing_table'; }
    public function label(): string { return 'Pricing Table'; }
    public function view(): string { return 'theme::blocks.pricing-table'; }
    public function category(): string { return 'Pro'; }
    public function icon(): string { return 'heroicon-o-currency-dollar'; }
    public function requiresProduct(): ?string { return 'pro-blocks-pack'; }

    public function defaultData(): array
    {
        return [
            'show_billing_toggle' => true,
            'currency' => '$',
            'plans' => [
                ['name' => 'Starter', 'monthly_price' => '29', 'annual_price' => '24', 'popular' => false, 'features' => "1 Site\nCore Blocks", 'cta_label' => 'Get Started', 'cta_url' => '/pricing'],
                ['name' => 'Agency', 'monthly_price' => '79', 'annual_price' => '64', 'popular' => true, 'features' => "Unlimited Sites\nPro Blocks Pack\nPriority Support", 'cta_label' => 'Choose Agency', 'cta_url' => '/pricing'],
            ],
        ];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'show_billing_toggle', 'label' => 'Show Monthly/Annual Toggle', 'type' => 'toggle'],
            ['name' => 'currency', 'label' => 'Currency Symbol', 'type' => 'text'],
            [
                'name' => 'plans',
                'label' => 'Plans',
                'type' => 'repeater',
                'schema' => [
                    ['name' => 'name', 'label' => 'Plan Name', 'type' => 'text', 'placeholder' => 'Starter'],
                    ['name' => 'monthly_price', 'label' => 'Monthly Price', 'type' => 'text', 'placeholder' => '29'],
                    ['name' => 'annual_price', 'label' => 'Annual Price', 'type' => 'text', 'placeholder' => '24'],
                    ['name' => 'popular', 'label' => 'Highlight / Popular', 'type' => 'toggle'],
                    ['name' => 'features', 'label' => 'Features (one per line)', 'type' => 'textarea', 'placeholder' => "Unlimited Sites\nPriority Support"],
                    ['name' => 'cta_label', 'label' => 'CTA Label', 'type' => 'text', 'placeholder' => 'Get Started'],
                    ['name' => 'cta_url', 'label' => 'CTA URL', 'type' => 'url', 'placeholder' => '/pricing'],
                ],
            ],
        ];
    }
}
