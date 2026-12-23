<?php

namespace App\Content\Models;

use App\Content\Concerns\HasPublishingStatus;
use App\Content\Concerns\HasUniqueSlug;
use App\Models\User;
use App\PageBuilder\DocumentSchema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Page extends Model
{
    use HasPublishingStatus;
    use HasUniqueSlug;
    use SoftDeletes;

    protected $fillable = [
        'title',
        'slug',
        'status',
        'published_at',
        'author_id',
        'current_revision_id',
        'document',
        'schema_version',
        'hide_header',
        'hide_footer',
        'hide_announcement_bar',
        'meta_title',
        'meta_description',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'document' => 'array',
            'schema_version' => 'integer',
            'hide_header' => 'boolean',
            'hide_footer' => 'boolean',
            'hide_announcement_bar' => 'boolean',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(PageRevision::class)->orderByDesc('version');
    }

    public function currentRevision(): BelongsTo
    {
        return $this->belongsTo(PageRevision::class, 'current_revision_id');
    }

    public function createRevision(?User $creator = null, ?string $notes = null, bool $isAutosave = false): PageRevision
    {
        return DB::transaction(function () use ($creator, $notes, $isAutosave): PageRevision {
            $lockedPage = static::query()->lockForUpdate()->findOrFail($this->getKey());
            $nextVersion = ((int) $lockedPage->revisions()->max('version')) + 1;

            $document = app(DocumentSchema::class)->validate(
                $lockedPage->document ?? ['schema_version' => $lockedPage->schema_version ?? DocumentSchema::CURRENT_VERSION, 'blocks' => []]
            );

            $revision = $lockedPage->revisions()->create([
                'version' => $nextVersion,
                'title' => $lockedPage->title,
                'document' => $document,
                'schema_version' => $document['schema_version'],
                'is_autosave' => $isAutosave,
                'created_by' => $creator?->getKey(),
                'notes' => $notes,
            ]);

            $lockedPage->forceFill(['current_revision_id' => $revision->getKey()])->save();
            $this->setAttribute('current_revision_id', $revision->getKey());

            return $revision;
        });
    }
}
