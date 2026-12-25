<?php

declare(strict_types=1);

namespace App\Content\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PageEditLockLease extends Model
{
    protected $fillable = [
        'page_edit_lock_id',
        'token_hash',
        'last_heartbeat_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'last_heartbeat_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function lock(): BelongsTo
    {
        return $this->belongsTo(PageEditLock::class, 'page_edit_lock_id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at === null || $this->expires_at->isPast();
    }
}
