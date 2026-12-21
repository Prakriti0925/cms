<?php

namespace App\Preview\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PreviewConfiguration extends Model
{
    protected $fillable = [
        'preview_session_id',
        'theme_tokens',
        'fixture_payload',
        'overrides',
    ];

    protected function casts(): array
    {
        return [
            'theme_tokens' => 'array',
            'fixture_payload' => 'array',
            'overrides' => 'array',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(PreviewSession::class, 'preview_session_id');
    }
}
