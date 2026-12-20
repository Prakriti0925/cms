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

        return $query->where(function (Builder $outer) use ($now): void {
            $outer->where(function (Builder $published) use ($now): void {
                $published->where('status', self::STATUS_PUBLISHED)
                    ->where(function (Builder $time) use ($now): void {
                        $time->whereNull('published_at')
                            ->orWhere('published_at', '<=', $now);
                    });
            })->orWhere(function (Builder $scheduled) use ($now): void {
                $scheduled->where('status', self::STATUS_SCHEDULED)
                    ->whereNotNull('published_at')
                    ->where('published_at', '<=', $now);
            });
        });
    }

    public function isPublished(?CarbonInterface $at = null): bool
    {
        $now = $at ?? now();

        if ($this->status === self::STATUS_PUBLISHED) {
            return $this->published_at === null || $this->published_at->lessThanOrEqualTo($now);
        }

        if ($this->status === self::STATUS_SCHEDULED) {
            return $this->published_at !== null && $this->published_at->lessThanOrEqualTo($now);
        }

        return false;
    }
}
