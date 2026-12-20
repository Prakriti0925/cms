<?php

namespace App\Content\Models;

use App\Content\Concerns\HasUniqueSlug;
use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    use HasUniqueSlug;

    protected $fillable = [
        'name',
        'slug',
        'location',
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
}
