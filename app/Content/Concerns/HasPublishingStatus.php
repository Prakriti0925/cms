<?php

namespace App\Content\Concerns;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

trait HasPublishingStatus
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_ARCHIVED = 'archived';

    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_DRAFT);
    }

    public function scopeScheduled(Builder $query, ?CarbonInterface $at = null): Builder
    {
        $now = $at ?? now();

        return $query
            ->where('status', self::STATUS_SCHEDULED)
            ->whereNotNull('published_at')
            ->where('published_at', '>', $now);
    }

    public function scopeDueForPublishing(Builder $query, ?CarbonInterface $at = null): Builder
    {
        $now = $at ?? now();

        return $query
            ->where('status', self::STATUS_SCHEDULED)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', $now);
    }

    public function scopePublished(Builder $query, ?CarbonInterface $at = null): Builder
    {
        $now = $at ?? now();

        return $query
            ->whereIn('status', [self::STATUS_PUBLISHED, self::STATUS_SCHEDULED])
            ->where(function (Builder $inner) use ($now): void {
                $inner->whereNull('published_at')
                    ->orWhere('published_at', '<=', $now);
            });
    }

    public function isPublished(?CarbonInterface $at = null): bool
    {
        $now = $at ?? now();

        if (! in_array($this->status, [self::STATUS_PUBLISHED, self::STATUS_SCHEDULED], true)) {
            return false;
        }

        return $this->published_at === null || $this->published_at->lessThanOrEqualTo($now);
    }
}
