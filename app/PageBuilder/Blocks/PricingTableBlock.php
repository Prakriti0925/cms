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
                ['name' => 'Starter', 'monthly_price' => '29', 'annual_price' => '24', 'popular' => false, 'features' => ['1 Site', 'Core Blocks'], 'cta_label' => 'Get Started', 'cta_url' => '/pricing'],
                ['name' => 'Agency', 'monthly_price' => '79', 'annual_price' => '64', 'popular' => true, 'features' => ['Unlimited Sites', 'Pro Blocks Pack', 'Priority Support'], 'cta_label' => 'Choose Agency', 'cta_url' => '/pricing'],
            ],
        ];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'show_billing_toggle', 'label' => 'Show Monthly/Annual Toggle', 'type' => 'toggle'],
            ['name' => 'currency', 'label' => 'Currency Symbol', 'type' => 'text'],
        ];
    }
}
