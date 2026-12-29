<?php

namespace App\PageBuilder\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StylePreset extends Model
{
    public const VISIBILITY_PERSONAL = 'personal';
    public const VISIBILITY_SHARED = 'shared';

    protected $fillable = [
        'name',
        'description',
        'category',
        'scope',
        'visibility',
        'preview_bg',
        'preview_fg',
        'style',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'style' => 'array',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function toBuilderArray(): array
    {
        return [
            'id' => 'db-' . $this->id,
            'db_id' => $this->id,
            'name' => $this->name,
            'description' => $this->description ?? '',
            'category' => $this->category,
            'scope' => $this->scope,
            'visibility' => $this->visibility,
            'previewBg' => $this->preview_bg ?: '#f8fafc',
            'previewFg' => $this->preview_fg ?: '#0f172a',
            'custom' => true,
            'created_by' => $this->created_by,
            'style' => $this->style ?? [],
        ];
    }
}
