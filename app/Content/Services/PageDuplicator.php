<?php

declare(strict_types=1);

namespace App\Content\Services;

use App\Content\Models\Page;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PageDuplicator
{
    /**
     * Duplicate a Page inside a database transaction with independent deep-copied
     * block trees, collision-safe unique slug, and clean lifecycle defaults.
     */
    public function duplicate(
        Page $source,
        ?string $title = null,
        ?string $slug = null,
        string $status = 'draft',
        ?User $actor = null,
    ): Page {
        $targetTitle = trim((string) ($title ?: ($source->title.' (Copy)')));
        $baseSlug = Str::slug($slug ?: $targetTitle);
        if ($baseSlug === '') {
            $baseSlug = 'page-copy';
        }
        $targetStatus = in_array($status, ['draft', 'published'], true) ? $status : 'draft';

        return DB::transaction(function () use ($source, $targetTitle, $baseSlug, $targetStatus, $actor): Page {
            $uniqueSlug = $this->resolveUniqueSlug($baseSlug);

            $clone = new Page;
            $clone->title = $targetTitle;
            $clone->slug = $uniqueSlug;
            $clone->status = $targetStatus;
            $clone->published_at = $targetStatus === 'published' ? now() : null;
            $clone->meta_title = $source->meta_title;
            $clone->meta_description = $source->meta_description;
            $clone->hide_header = (bool) $source->hide_header;
            $clone->hide_footer = (bool) $source->hide_footer;
            $clone->hide_announcement_bar = (bool) $source->hide_announcement_bar;

            $clone->schema_version = $source->schema_version ?? 1;
            $clone->document = $source->document !== null
                ? json_decode((string) json_encode($source->document), true)
                : null;
            $clone->draft = $source->draft !== null
                ? json_decode((string) json_encode($source->draft), true)
                : null;

            if ($actor !== null && array_key_exists('author_id', $source->getAttributes())) {
                $clone->setAttribute('author_id', $actor->getKey());
            }

            $clone->save();

            return $clone;
        });
    }

    private function resolveUniqueSlug(string $baseSlug): string
    {
        $candidate = $baseSlug;
        $suffix = 2;

        while (Page::withTrashed()->where('slug', $candidate)->exists()) {
            $candidate = "{$baseSlug}-{$suffix}";
            $suffix++;
        }

        return $candidate;
    }
}
