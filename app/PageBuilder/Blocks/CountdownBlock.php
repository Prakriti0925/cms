<?php

declare(strict_types=1);

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class CountdownBlock extends BlockDefinition
{
    public function type(): string { return 'countdown'; }
    public function label(): string { return 'Countdown Timer'; }
    public function view(): string { return 'theme::blocks.countdown'; }
    public function category(): string { return 'Pro'; }
    public function icon(): string { return 'heroicon-o-clock'; }
    public function requiresProduct(): ?string { return 'pro-blocks-pack'; }

    public function defaultData(): array
    {
        return [
            'mode' => 'fixed',
            'target_datetime' => now()->addDays(7)->toIso8601String(),
            'evergreen_minutes' => 60,
            'on_expire' => 'show_message',
            'expired_message' => 'This offer has ended.',
        ];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'mode', 'label' => 'Mode', 'type' => 'select', 'options' => ['fixed' => 'Fixed Date/Time', 'evergreen' => 'Evergreen (Visitor)']],
            ['name' => 'target_datetime', 'label' => 'Target ISO Date/Time', 'type' => 'text'],
            ['name' => 'evergreen_minutes', 'label' => 'Evergreen Minutes', 'type' => 'number'],
            ['name' => 'on_expire', 'label' => 'On Expire', 'type' => 'select', 'options' => ['show_message' => 'Show Message', 'hide' => 'Hide Timer']],
            ['name' => 'expired_message', 'label' => 'Expired Message', 'type' => 'text'],
        ];
    }
}
