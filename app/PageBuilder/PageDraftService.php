<?php

namespace App\PageBuilder;

use App\Content\Models\Page;
use App\Content\Models\PageRevision;
use App\PageBuilder\Exceptions\InvalidDocumentSchemaException;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class PageDraftService
{
    public function __construct(
        private readonly DocumentSchema $schema,
        private readonly PageEditLockService $locks,
    ) {}

    /**
     * Save the working draft without touching the published document.
     *
     * @param  array{title?: string, metadata?: array<string, mixed>, document?: array<string, mixed>}  $payload
     * @return array{ok: bool, reason: string, message: string, page: Page|null, revision: PageRevision|null}
     */
    public function save(
        Page $page,
        array $payload,
        User $user,
        int $expectedVersion,
        ?string $lockToken = null,
        bool $isAutosave = true,
        string $notes = 'Saved draft from Visual Page Builder',
        ?string $status = null,
    ): array {
        try {
            return DB::transaction(function () use ($page, $payload, $user, $expectedVersion, $lockToken, $isAutosave, $notes, $status): array {
                $lockedPage = Page::query()->lockForUpdate()->findOrFail($page->getKey());

                $lockError = $this->authorizeLock($lockedPage, $user, $lockToken);

                if ($lockError !== null) {
                    return $this->result(false, 'locked', $lockError, $lockedPage);
                }

                if ((int) $lockedPage->draft_version !== $expectedVersion) {
                    return $this->result(
                        false,
                        'conflict',
                        'This page was saved in another tab. Reload the latest draft before saving again.',
                        $lockedPage,
                    );
                }

                $normalized = $this->normalizePayload($lockedPage, $payload);

                $attributes = [
                    'draft' => $normalized,
                    'draft_version' => $expectedVersion + 1,
                    'draft_saved_at' => now(),
                    'draft_saved_by' => $user->getKey(),
                ];

                if ($status !== null && in_array($status, [Page::STATUS_DRAFT, Page::STATUS_SCHEDULED, Page::STATUS_ARCHIVED], true)) {
                    if ($lockedPage->status !== Page::STATUS_PUBLISHED) {
                        $attributes['status'] = $status;

                        $publishedAt = $this->parsePublishedAt($normalized['metadata']['published_at'] ?? null);

                        if ($publishedAt !== null) {
                            $attributes['published_at'] = $publishedAt;
                        }
                    }
                }

                $lockedPage->forceFill($attributes)->save();

                $revision = $lockedPage->createRevision(
                    $user,
                    $notes,
                    $isAutosave,
                    $normalized['document'],
                    $normalized['metadata'],
                    $normalized['title'],
                    false,
                );

                return [
                    'ok' => true,
                    'reason' => 'saved',
                    'message' => "Draft revision v{$revision->version} saved",
                    'page' => $lockedPage->fresh(),
                    'revision' => $revision,
                ];
            });
        } catch (InvalidDocumentSchemaException $exception) {
            return $this->result(false, 'invalid', $exception->getMessage(), null);
        }
    }

    /**
     * Publish the supplied working payload as the live document.
     *
     * @param  array{title?: string, metadata?: array<string, mixed>, document?: array<string, mixed>}  $payload
     * @return array{ok: bool, reason: string, message: string, page: Page|null, revision: PageRevision|null}
     */
    public function publish(
        Page $page,
        array $payload,
        User $user,
        int $expectedVersion,
        ?string $lockToken = null,
        string $notes = 'Published from Visual Page Builder',
    ): array {
        try {
            return DB::transaction(function () use ($page, $payload, $user, $expectedVersion, $lockToken, $notes): array {
                $lockedPage = Page::query()->lockForUpdate()->findOrFail($page->getKey());

                $lockError = $this->authorizeLock($lockedPage, $user, $lockToken);

                if ($lockError !== null) {
                    return $this->result(false, 'locked', $lockError, $lockedPage);
                }

                if ((int) $lockedPage->draft_version !== $expectedVersion) {
                    return $this->result(
                        false,
                        'conflict',
                        'This page was saved in another tab. Reload the latest draft before publishing.',
                        $lockedPage,
                    );
                }

                $normalized = $this->normalizePayload($lockedPage, $payload);
                $metadata = $normalized['metadata'];

                if ($this->slugIsTaken($lockedPage, $metadata['slug'])) {
                    return $this->result(false, 'invalid', 'That URL slug is already used by another page.', $lockedPage);
                }

                $publishedAt = $this->parsePublishedAt($metadata['published_at'])
                    ?? $lockedPage->published_at
                    ?? now();

                $lockedPage->forceFill([
                    'title' => $normalized['title'],
                    'slug' => $metadata['slug'],
                    'meta_title' => $metadata['meta_title'],
                    'meta_description' => $metadata['meta_description'],
                    'hide_header' => $metadata['hide_header'],
                    'hide_footer' => $metadata['hide_footer'],
                    'hide_announcement_bar' => $metadata['hide_announcement_bar'],
                    'document' => $normalized['document'],
                    'schema_version' => $normalized['document']['schema_version'],
                    'status' => Page::STATUS_PUBLISHED,
                    'published_at' => $publishedAt,
                    'draft' => null,
                    'draft_version' => $expectedVersion + 1,
                    'draft_saved_at' => null,
                    'draft_saved_by' => null,
                ])->save();

                $revision = $lockedPage->createRevision(
                    $user,
                    $notes,
                    false,
                    $normalized['document'],
                    $metadata,
                    $normalized['title'],
                    true,
                );

                return [
                    'ok' => true,
                    'reason' => 'published',
                    'message' => "Published revision v{$revision->version}",
                    'page' => $lockedPage->fresh(),
                    'revision' => $revision,
                ];
            });
        } catch (InvalidDocumentSchemaException $exception) {
            return $this->result(false, 'invalid', $exception->getMessage(), null);
        }
    }

    /**
     * Normalize the supplied payload into the persisted draft shape.
     *
     * @param  array{title?: string, metadata?: array<string, mixed>, document?: array<string, mixed>}  $payload
     * @return array{title: string, metadata: array<string, mixed>, document: array<string, mixed>}
     */
    public function normalizePayload(Page $page, array $payload): array
    {
        $title = is_string($payload['title'] ?? null) ? trim($payload['title']) : '';
        $title = $title !== '' ? $title : (string) $page->title;

        $suppliedMetadata = is_array($payload['metadata'] ?? null) ? $payload['metadata'] : [];
        $metadata = array_merge($page->liveMetadata(), $suppliedMetadata);

        $slug = is_string($metadata['slug'] ?? null) ? Str::slug($metadata['slug']) : '';
        $slug = $slug !== '' ? $slug : (string) $page->slug;

        $normalizedMetadata = [
            'slug' => $slug,
            'meta_title' => $this->nullableString($metadata['meta_title'] ?? null),
            'meta_description' => $this->nullableString($metadata['meta_description'] ?? null),
            'hide_header' => (bool) ($metadata['hide_header'] ?? false),
            'hide_footer' => (bool) ($metadata['hide_footer'] ?? false),
            'hide_announcement_bar' => (bool) ($metadata['hide_announcement_bar'] ?? false),
            'published_at' => $this->nullableString($metadata['published_at'] ?? null),
        ];

        $document = $this->schema->validate(
            is_array($payload['document'] ?? null)
                ? $payload['document']
                : $page->draftDocument()
        );

        return [
            'title' => $title,
            'metadata' => $normalizedMetadata,
            'document' => $document,
        ];
    }

    /**
     * @return array{ok: false, reason: string, message: string, page: Page|null, revision: null}
     */
    private function result(bool $ok, string $reason, string $message, ?Page $page): array
    {
        return [
            'ok' => $ok,
            'reason' => $reason,
            'message' => $message,
            'page' => $page?->fresh(),
            'revision' => null,
        ];
    }

    private function authorizeLock(Page $page, User $user, ?string $token): ?string
    {
        if ($token !== null && $token !== '') {
            if ($this->locks->owns($page, $user, $token)) {
                return null;
            }
        } else {
            $lock = $this->locks->current($page);

            if ($lock === null || $lock->isExpired() || $lock->user_id === null || (int) $lock->user_id === (int) $user->getKey()) {
                return null;
            }
        }

        $lock = $this->locks->current($page);
        $owner = $lock?->user?->name ?? 'another editor';

        return "This page is currently being edited by {$owner}. Try again after their edit lock expires.";
    }

    private function slugIsTaken(Page $page, string $slug): bool
    {
        return Page::withTrashed()
            ->where('slug', $slug)
            ->whereKeyNot($page->getKey())
            ->exists();
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (! is_scalar($value)) {
            return null;
        }

        $string = trim((string) $value);

        return $string === '' ? null : $string;
    }

    private function parsePublishedAt(mixed $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Carbon::parse((string) $value);
        } catch (Throwable) {
            return null;
        }
    }
}
