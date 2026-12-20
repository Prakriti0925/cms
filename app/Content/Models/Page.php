<?php

namespace App\Content\Models;

use App\Content\Concerns\HasPublishingStatus;
use App\Content\Concerns\HasUniqueSlug;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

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
        'meta_title',
        'meta_description',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'document' => 'array',
            'schema_version' => 'integer',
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

    public function createRevision(?User $creator = null, ?string $notes = null): PageRevision
    {
        $nextVersion = ((int) $this->revisions()->max('version')) + 1;

        $revision = $this->revisions()->create([
            'version' => $nextVersion,
            'title' => $this->title,
            'document' => $this->document ?? ['schema_version' => $this->schema_version ?? 1, 'blocks' => []],
            'schema_version' => $this->schema_version ?? 1,
            'created_by' => $creator?->getKey(),
            'notes' => $notes,
        ]);

        $this->forceFill(['current_revision_id' => $revision->getKey()])->save();

        return $revision;
    }
}
