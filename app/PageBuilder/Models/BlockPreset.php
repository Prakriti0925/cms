<?php

namespace App\PageBuilder\Models;

use App\Content\Concerns\HasUniqueSlug;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class BlockPreset extends Model
{
    use HasUniqueSlug;

    public const SYNC_DETACHED = 'detached';

    public const SYNC_LINKED = 'linked';

    public const PRESETS_VERSION_CACHE_KEY = 'cms:presets:version';

    protected static function booted(): void
    {
        $bump = static function (self $preset): void {
            if ($preset->sync_mode === self::SYNC_LINKED || $preset->wasChanged('sync_mode')) {
                Cache::forever(self::PRESETS_VERSION_CACHE_KEY, (string) now()->getTimestampMs().'-'.uniqid());
            }
        };

        static::saved($bump);
        static::deleted($bump);
    }

    protected $fillable = [
        'name',
        'slug',
        'block_type',
        'schema_version',
        'data',
        'sync_mode',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'schema_version' => 'integer',
            'data' => 'array',
        ];
    }

    public function getSlugSourceColumn(): string
    {
        return 'name';
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
