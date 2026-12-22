<?php

namespace App\Themes\Models;

use Illuminate\Database\Eloquent\Model;

class TemplateAssignment extends Model
{
    public const LOCATIONS = [
        'announcement_bar' => 'Announcement Bar',
        'header' => 'Header',
        'footer' => 'Footer',
        'single_page' => 'Single Page',
        'single_post' => 'Single Post',
        'archive' => 'Archive',
    ];

    public const SCOPES = [
        'global' => 'Global',
        'page' => 'Page',
        'post' => 'Post',
        'archive' => 'Archive',
        'taxonomy' => 'Taxonomy',
    ];

    protected $fillable = [
        'name',
        'location',
        'scope',
        'target_id',
        'slug_pattern',
        'theme_slug',
        'document',
        'priority',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'target_id' => 'integer',
            'document' => 'array',
            'priority' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
