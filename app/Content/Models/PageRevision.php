<?php

namespace App\Content\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PageRevision extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'page_id',
        'version',
        'title',
        'metadata',
        'document',
        'schema_version',
        'is_autosave',
        'is_published',
        'created_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'metadata' => 'array',
            'document' => 'array',
            'schema_version' => 'integer',
            'is_autosave' => 'boolean',
            'is_published' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
