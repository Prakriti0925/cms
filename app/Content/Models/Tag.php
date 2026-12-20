<?php

namespace App\Content\Models;

use App\Content\Concerns\HasUniqueSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Tag extends Model
{
    use HasUniqueSlug;

    protected $fillable = [
        'name',
        'slug',
    ];

    public function getSlugSourceColumn(): string
    {
        return 'name';
    }

    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class, 'post_tag');
    }
}
