<?php

namespace App\PageBuilder\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class GlobalClass extends Model
{
    public const GLOBAL_CLASSES_VERSION_CACHE_KEY = 'cms:global_classes:version';

    protected $fillable = [
        'name',
        'slug',
        'category',
        'styles',
        'is_system',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'styles' => 'array',
            'is_system' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if (empty($model->slug) && ! empty($model->name)) {
                $model->slug = Str::slug($model->name);
            }
        });

        $bump = static function (): void {
            Cache::forever(self::GLOBAL_CLASSES_VERSION_CACHE_KEY, (string) now()->getTimestampMs());
        };

        static::saved($bump);
        static::deleted($bump);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
