<?php

declare(strict_types=1);

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class StatCounterBlock extends BlockDefinition
{
    public function type(): string { return 'stat_counter'; }
    public function label(): string { return 'Stat Counter / Progress'; }
    public function view(): string { return 'theme::blocks.stat-counter'; }
    public function category(): string { return 'Pro'; }
    public function icon(): string { return 'heroicon-o-chart-bar'; }
    public function requiresProduct(): ?string { return 'pro-blocks-pack'; }

    public function defaultData(): array
    {
        return [
            'mode' => 'counter',
            'prefix' => '',
            'target' => 100,
            'suffix' => '+',
            'label' => 'Happy Clients',
            'percentage' => 85,
            'bar_height' => '10px',
        ];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'mode', 'label' => 'Display Mode', 'type' => 'select', 'options' => ['counter' => 'Number Counter', 'progress' => 'Progress Bar']],
            ['name' => 'label', 'label' => 'Label', 'type' => 'text'],
            ['name' => 'prefix', 'label' => 'Prefix', 'type' => 'text'],
            ['name' => 'target', 'label' => 'Target Number', 'type' => 'number'],
            ['name' => 'suffix', 'label' => 'Suffix', 'type' => 'text'],
            ['name' => 'percentage', 'label' => 'Progress % (0-100)', 'type' => 'number'],
        ];
    }
}
