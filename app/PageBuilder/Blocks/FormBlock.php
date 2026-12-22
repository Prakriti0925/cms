<?php

namespace App\PageBuilder\Blocks;

use App\PageBuilder\BlockDefinition;

class FormBlock extends BlockDefinition
{
    public function type(): string
    {
        return 'form';
    }

    public function label(): string
    {
        return 'Form';
    }

    public function view(): string
    {
        return 'theme::blocks.form';
    }

    public function category(): string
    {
        return 'Embeds';
    }

    public function icon(): string
    {
        return '✉';
    }

    public function keywords(): array
    {
        return ['contact', 'lead', 'subscribe', 'email'];
    }

    public function inspectorFields(): array
    {
        return [
            ['name' => 'form_key', 'label' => 'Form Key', 'type' => 'text', 'default' => 'contact'],
            ['name' => 'heading', 'label' => 'Heading', 'type' => 'text', 'dynamic_tags' => true],
            ['name' => 'description', 'label' => 'Description', 'type' => 'textarea'],
            ['name' => 'submit_label', 'label' => 'Submit Button Label', 'type' => 'text', 'default' => 'Send Message'],
        ];
    }

    public function defaultData(): array
    {
        return [
            'form_key' => 'contact',
            'heading' => 'Get in Touch',
            'description' => '',
            'submit_label' => 'Send Message',
        ];
    }
}
