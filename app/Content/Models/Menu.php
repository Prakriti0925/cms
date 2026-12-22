<?php

namespace App\Content\Models;

use App\Content\Concerns\HasUniqueSlug;
use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    use HasUniqueSlug;

    public const PRIMARY_VARIANTS = [
        'inline' => 'Inline Bar',
        'dropdown' => 'Dropdown Submenus',
        'centered' => 'Centered Brand',
        'drawer_only' => 'Drawer Only',
    ];

    public const FOOTER_VARIANTS = [
        'inline_bar' => 'Inline Bar',
        'columns' => 'Multi-Column Groups',
    ];

    protected $fillable = [
        'name',
        'slug',
        'location',
        'variant',
        'items',
    ];

    protected function casts(): array
    {
        return [
            'items' => 'array',
        ];
    }

    public function getSlugSourceColumn(): string
    {
        return 'name';
    }

    public function resolvedVariant(): string
    {
        if ($this->location === 'footer') {
            return array_key_exists((string) $this->variant, self::FOOTER_VARIANTS)
                ? (string) $this->variant
                : 'inline_bar';
        }

        return array_key_exists((string) $this->variant, self::PRIMARY_VARIANTS)
            ? (string) $this->variant
            : 'inline';
    }
}
