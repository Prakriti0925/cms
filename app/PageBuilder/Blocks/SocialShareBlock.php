<?php

declare(strict_types=1);

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class SocialShareBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'social_share';
    }

    public function label(): string
    {
        return 'Social Share';
    }

    public function view(): string
    {
        return 'theme::blocks.social-share';
    }

    public function category(): string
    {
        return 'Theme';
    }

    public function icon(): string
    {
        return 'heroicon-o-share';
    }

    public function keywords(): array
    {
        return ['share', 'social', 'x', 'linkedin', 'facebook', 'whatsapp', 'copy'];
    }

    public function defaultData(): array
    {
        return [
            'label' => 'Share:',
            'show_x' => true,
            'show_linkedin' => true,
            'show_facebook' => true,
            'show_whatsapp' => true,
            'show_email' => true,
            'show_copy' => true,
        ];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'label', 'label' => 'Label', 'type' => 'text'],
            ['name' => 'show_x', 'label' => 'X (Twitter)', 'type' => 'toggle'],
            ['name' => 'show_linkedin', 'label' => 'LinkedIn', 'type' => 'toggle'],
            ['name' => 'show_facebook', 'label' => 'Facebook', 'type' => 'toggle'],
            ['name' => 'show_whatsapp', 'label' => 'WhatsApp', 'type' => 'toggle'],
            ['name' => 'show_email', 'label' => 'Email', 'type' => 'toggle'],
            ['name' => 'show_copy', 'label' => 'Copy Link Button', 'type' => 'toggle'],
        ];
    }
}
