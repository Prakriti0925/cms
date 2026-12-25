<?php

namespace App\Content\Models;

use App\Content\Concerns\HasPublishingStatus;
use App\Content\Concerns\HasUniqueSlug;
use App\Models\User;
use App\PageBuilder\DocumentSchema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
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
        'draft',
        'draft_version',
        'draft_saved_at',
        'draft_saved_by',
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
            'draft' => 'array',
            'draft_version' => 'integer',
            'draft_saved_at' => 'datetime',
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

    public function editLock(): HasOne
    {
        return $this->hasOne(PageEditLock::class);
    }

    public function draftSaver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'draft_saved_by');
    }

    /**
     * @return array{schema_version: int, blocks: array<int, array<string, mixed>>}
     */
    public function liveDocument(): array
    {
        return $this->normalizeDocument($this->document);
    }

    /**
     * The document currently being edited. It falls back to the published
     * document when no draft has been saved yet.
     *
     * @return array{schema_version: int, blocks: array<int, array<string, mixed>>}
     */
    public function draftDocument(): array
    {
        $draft = is_array($this->draft) ? $this->draft : [];

        return $this->normalizeDocument($draft['document'] ?? $this->document);
    }

    public function draftTitle(): string
    {
        $draft = is_array($this->draft) ? $this->draft : [];

        return isset($draft['title']) && is_string($draft['title']) && $draft['title'] !== ''
            ? $draft['title']
            : (string) $this->title;
    }

    /**
     * @return array{title: string, metadata: array<string, mixed>, document: array<string, mixed>}
     */
    public function draftPayload(): array
    {
        return [
            'title' => $this->draftTitle(),
            'metadata' => $this->draftMetadata(),
            'document' => $this->draftDocument(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function liveMetadata(): array
    {
        return [
            'slug' => (string) $this->slug,
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
            'hide_header' => (bool) $this->hide_header,
            'hide_footer' => (bool) $this->hide_footer,
            'hide_announcement_bar' => (bool) $this->hide_announcement_bar,
            'published_at' => $this->published_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function draftMetadata(): array
    {
        $draft = is_array($this->draft) ? $this->draft : [];
        $metadata = is_array($draft['metadata'] ?? null) ? $draft['metadata'] : [];

        return array_merge($this->liveMetadata(), $metadata);
    }

    public function hasDraft(): bool
    {
        return is_array($this->draft) && $this->draft !== [];
    }

    /**
     * @param  array<string, mixed>  $document
     * @return array{schema_version: int, blocks: array<int, array<string, mixed>>}
     */
    private function normalizeDocument(?array $document): array
    {
        $document ??= [];

        return [
            'schema_version' => is_int($document['schema_version'] ?? null)
                ? $document['schema_version']
                : ($this->schema_version ?? DocumentSchema::CURRENT_VERSION),
            'blocks' => is_array($document['blocks'] ?? null) ? array_values($document['blocks']) : [],
        ];
    }

    /**
     * Snapshot a revision. By default the working draft (or the live document
     * when no draft exists) is captured, together with the matching metadata.
     *
     * @param  array<string, mixed>|null  $document
     * @param  array<string, mixed>|null  $metadata
     */
    public function createRevision(
        ?User $creator = null,
        ?string $notes = null,
        bool $isAutosave = false,
        ?array $document = null,
        ?array $metadata = null,
        ?string $title = null,
        ?bool $isPublished = null,
    ): PageRevision {
        return DB::transaction(function () use ($creator, $notes, $isAutosave, $document, $metadata, $title, $isPublished): PageRevision {
            $lockedPage = static::query()->lockForUpdate()->findOrFail($this->getKey());
            $nextVersion = ((int) $lockedPage->revisions()->max('version')) + 1;

            $validated = app(DocumentSchema::class)->validate(
                $document ?? $lockedPage->draftDocument()
            );

            $revision = $lockedPage->revisions()->create([
                'version' => $nextVersion,
                'title' => $title ?? $lockedPage->draftTitle(),
                'metadata' => $metadata ?? $lockedPage->draftMetadata(),
                'document' => $validated,
                'schema_version' => $validated['schema_version'],
                'is_autosave' => $isAutosave,
                'is_published' => $isPublished ?? ($lockedPage->status === self::STATUS_PUBLISHED),
                'created_by' => $creator?->getKey(),
                'notes' => $notes,
            ]);

            $lockedPage->forceFill(['current_revision_id' => $revision->getKey()])->save();
            $this->setAttribute('current_revision_id', $revision->getKey());

            return $revision;
        });
    }
}
