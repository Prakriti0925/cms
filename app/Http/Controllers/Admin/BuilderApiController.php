<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Content\Models\Media;
use App\Content\Models\Page;
use App\Core\Audit\AuditLogger;
use App\Filament\Pages\LicensesManager;
use App\Filament\Pages\MarketplaceBrowser;
use App\Filament\Pages\VisualPageBuilder;
use App\Http\Controllers\Controller;
use App\Licensing\LicenseManager;
use App\PageBuilder\BlockDefinition;
use App\PageBuilder\BlockIdNormalizer;
use App\PageBuilder\BlockRegistry;
use App\PageBuilder\BlockStyleHelper;
use App\PageBuilder\BrandKit;
use App\PageBuilder\BuilderRenderProtocol;
use App\PageBuilder\DesignSystemService;
use App\PageBuilder\DocumentSchema;
use App\PageBuilder\Exceptions\InvalidDocumentSchemaException;
use App\PageBuilder\HtmlSanitizer;
use App\PageBuilder\Models\BlockPreset;
use App\PageBuilder\Models\GlobalClass;
use App\PageBuilder\PageAssetCollector;
use App\PageBuilder\PageDraftService;
use App\PageBuilder\PageEditLockService;
use App\PageBuilder\PageHealthChecker;
use App\PageBuilder\PageRenderer;
use App\PageBuilder\PatternRegistry;
use App\PageBuilder\ProTemplateLibrary;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class BuilderApiController extends Controller
{
    public function blank(
        BlockRegistry $blocks,
        PatternRegistry $patterns,
        BrandKit $brandKit,
    ): JsonResponse {
        Gate::authorize('create', Page::class);

        $widgets = [];
        foreach ($blocks->all() as $def) {
            $widgets[] = [
                'type' => $def->type(),
                'label' => $def->label(),
                'category' => $def->category(),
                'icon' => $def->icon(),
                'keywords' => $def->keywords(),
                'schema_version' => $def->schemaVersion(),
                'default_data' => $def->defaultData(),
                'inspector_fields' => $def->inspectorFields(),
                'requires_product' => $def->requiresProduct(),
            ];
        }

        $globalClasses = Schema::hasTable('global_classes')
            ? GlobalClass::query()->orderBy('name')->limit(100)->get(['id', 'name', 'slug', 'styles'])->toArray()
            : [];

        $presets = BlockPreset::query()->orderBy('name')->limit(50)->get(['id', 'name', 'block_type', 'sync_mode', 'data', 'schema_version'])->toArray();

        return response()->json([
            'page' => [
                'id' => 0,
                'title' => 'Untitled Page',
                'slug' => '',
                'status' => Page::STATUS_DRAFT,
                'meta_title' => '',
                'meta_description' => '',
                'hide_header' => false,
                'hide_footer' => false,
                'hide_announcement_bar' => false,
            ],
            'document' => [
                'schema_version' => DocumentSchema::CURRENT_VERSION,
                'blocks' => [],
            ],
            'document_revision' => 0,
            'lock' => [
                'acquired' => true,
                'token' => null,
                'owner_name' => null,
                'ttl_seconds' => 0,
            ],
            'widgets' => $widgets,
            'entitlements' => app(LicenseManager::class)->entitledProductSlugs(),
            'patterns' => array_values($patterns->all()),
            'templates' => app(ProTemplateLibrary::class)->all(),
            'presets' => $presets,
            'global_classes' => $globalClasses,
            'brand_swatches' => $brandKit->swatches(),
            'revisions' => [],
            'permissions' => [
                'canLock' => Gate::allows('lockBlocks', Page::class),
                'canManageCustomCode' => Gate::allows('manageCustomCode', Page::class),
                'canPublish' => false,
            ],
            'urls' => [
                'canvas' => route('builder.canvas.blank', [], false),
                'draft_preview' => '',
                'render' => route('builder.api.blank.render', [], false),
                'draft' => '',
                'publish' => '',
                'presets' => '',
                'restore_base' => '',
                'media' => route('builder.api.media', [], false),
                'pages_index' => '/admin/pages',
                'licenses' => LicensesManager::getUrl(),
                'marketplace' => app(LicenseManager::class)->baseUrl(),
                'marketplace_browser' => MarketplaceBrowser::getUrl(),
            ],
        ]);
    }

    public function renderBlank(
        Request $request,
        PageRenderer $renderer,
        PageAssetCollector $collector,
    ): JsonResponse {
        Gate::authorize('create', Page::class);

        $validated = $request->validate([
            'document' => ['required', 'array'],
            'document.schema_version' => ['sometimes', 'integer', 'min:1'],
            'document.blocks' => ['present', 'array'],
            'editor_mode' => ['sometimes', 'boolean'],
            'request_id' => ['sometimes', 'string', 'max:100'],
        ]);

        $requestId = $this->requestId($request);
        $tempPage = new Page(['title' => 'Untitled Page', 'slug' => 'untitled', 'status' => Page::STATUS_DRAFT]);
        $sanitized = $this->sanitizeIncomingDocument($validated['document'], $tempPage);
        $collector->reset();

        $html = $renderer->render($sanitized, [
            'page' => $tempPage,
            'editor_mode' => (bool) ($validated['editor_mode'] ?? true),
        ]);

        $payload = [
            'html' => $html,
            'css' => $collector->compiledCss(),
            'assets' => $collector->manifest(),
            'schemaVersion' => $sanitized['schema_version'],
        ];

        return response()->json([
            ...BuilderRenderProtocol::envelope('render', $requestId, 0, $payload),
            // Backwards compatibility for callers that consumed the original
            // flat response before protocol versioning was introduced.
            'html' => $html,
            'css' => $payload['css'],
            'assets' => $payload['assets'],
        ]);
    }

    public function show(
        Page $page,
        BlockRegistry $blocks,
        PatternRegistry $patterns,
        BrandKit $brandKit,
        PageEditLockService $locks,
    ): JsonResponse {
        Gate::authorize('update', $page);

        $lockResult = $locks->acquire($page, Auth::user());
        $lock = $lockResult['lock'];
        $lockAcquired = (bool) $lockResult['acquired'];

        $document = BlockIdNormalizer::normalize($page->draftDocument(), $page->getKey());
        $draftMetadata = $page->draftMetadata();
        $normalizedBlocks = $document['blocks'] ?? [];

        $widgets = [];
        foreach ($blocks->all() as $def) {
            $widgets[] = [
                'type' => $def->type(),
                'label' => $def->label(),
                'category' => $def->category(),
                'icon' => $def->icon(),
                'keywords' => $def->keywords(),
                'schema_version' => $def->schemaVersion(),
                'default_data' => $def->defaultData(),
                'inspector_fields' => $def->inspectorFields(),
                'requires_product' => $def->requiresProduct(),
            ];
        }

        $globalClasses = Schema::hasTable('global_classes')
            ? GlobalClass::query()->orderBy('name')->limit(100)->get(['id', 'name', 'slug', 'styles'])->toArray()
            : [];

        $presets = BlockPreset::query()->orderBy('name')->limit(50)->get(['id', 'name', 'block_type', 'sync_mode', 'data', 'schema_version'])->toArray();

        $revisions = $page->revisions()->limit(15)->get()->map(fn ($rev): array => [
            'id' => $rev->id,
            'version' => $rev->version,
            'title' => $rev->title,
            'created_at' => $rev->created_at?->diffForHumans(),
        ])->all();

        $params = ['page' => $page->getKey()];
        if ($page->current_revision_id) {
            $params['revision'] = $page->current_revision_id;
        }

        return response()->json([
            'page' => [
                'id' => $page->getKey(),
                'title' => $page->draftTitle(),
                'slug' => (string) ($draftMetadata['slug'] ?? $page->slug),
                'status' => (string) ($page->status ?? Page::STATUS_DRAFT),
                'meta_title' => (string) ($draftMetadata['meta_title'] ?? ''),
                'meta_description' => (string) ($draftMetadata['meta_description'] ?? ''),
                'hide_header' => (bool) ($draftMetadata['hide_header'] ?? false),
                'hide_footer' => (bool) ($draftMetadata['hide_footer'] ?? false),
                'hide_announcement_bar' => (bool) ($draftMetadata['hide_announcement_bar'] ?? false),
            ],
            'lock' => [
                'acquired' => $lockAcquired,
                'token' => $lockAcquired ? $lock?->token : null,
                'owner_name' => $lock?->user?->name,
                'expires_at' => $lock?->expires_at?->toIso8601String(),
                'ttl_seconds' => PageEditLockService::TTL_SECONDS,
            ],
            'document' => [
                'schema_version' => (int) ($document['schema_version'] ?? DocumentSchema::CURRENT_VERSION),
                'blocks' => $normalizedBlocks,
            ],
            'document_revision' => (int) ($page->draft_version ?? 0),
            'protocol_version' => BuilderRenderProtocol::VERSION,
            'widgets' => $widgets,
            'entitlements' => app(LicenseManager::class)->entitledProductSlugs(),
            'patterns' => array_values($patterns->all()),
            'templates' => app(ProTemplateLibrary::class)->all(),
            'presets' => $presets,
            'global_classes' => $globalClasses,
            'brand_swatches' => $brandKit->swatches(),
            'revisions' => $revisions,
            'permissions' => [
                'canLock' => Gate::allows('lockBlocks', Page::class),
                'canManageCustomCode' => Gate::allows('manageCustomCode', Page::class),
                'canPublish' => Gate::allows('publish', $page),
            ],
            'urls' => [
                'canvas' => route('builder.canvas', ['page' => $page->getKey()], false),
                'draft_preview' => URL::temporarySignedRoute('pages.draft-preview', now()->addHours(24), $params),
                'render' => route('builder.api.render', ['page' => $page->getKey()], false),
                'render_fragment' => route('builder.api.render-fragment', ['page' => $page->getKey()], false),
                'draft' => route('builder.api.draft', ['page' => $page->getKey()], false),
                'publish' => route('builder.api.publish', ['page' => $page->getKey()], false),
                'lock_heartbeat' => route('builder.api.lock-heartbeat', ['page' => $page->getKey()], false),
                'lock_release' => route('builder.api.lock-release', ['page' => $page->getKey()], false),
                'presets' => route('builder.api.presets', ['page' => $page->getKey()], false),
                'restore_base' => '/admin/api/builder/pages/'.$page->getKey().'/revisions',
                'media' => route('builder.api.media', [], false),
                'pages_index' => '/admin/pages',
                'licenses' => LicensesManager::getUrl(),
                'marketplace' => app(LicenseManager::class)->baseUrl(),
                'marketplace_browser' => MarketplaceBrowser::getUrl(),
            ],
        ]);
    }

    public function lockHeartbeat(
        Request $request,
        Page $page,
        PageEditLockService $locks,
    ): JsonResponse {
        Gate::authorize('update', $page);

        $validated = $request->validate([
            'lock_token' => ['sometimes', 'nullable', 'string', 'max:128'],
        ]);

        $result = $locks->heartbeat(
            $page,
            Auth::user(),
            $validated['lock_token'] ?? null,
        );
        $lock = $result['lock'];

        if (! $result['acquired'] || $lock === null) {
            return response()->json([
                'acquired' => false,
                'token' => null,
                'owner_name' => $lock?->user?->name ?? 'another editor',
                'expires_at' => $lock?->expires_at?->toIso8601String(),
                'message' => 'This page is currently locked by another editor.',
            ], 423);
        }

        return response()->json([
            'acquired' => true,
            'token' => $result['token'],
            'owner_name' => $lock->user?->name,
            'expires_at' => $lock->expires_at?->toIso8601String(),
            'ttl_seconds' => PageEditLockService::TTL_SECONDS,
        ]);
    }

    public function releaseLock(
        Request $request,
        Page $page,
        PageEditLockService $locks,
    ): JsonResponse {
        Gate::authorize('update', $page);

        $validated = $request->validate([
            'lock_token' => ['sometimes', 'nullable', 'string', 'max:128'],
        ]);

        $locks->release($page, Auth::user(), $validated['lock_token'] ?? null);

        return response()->json(['released' => true]);
    }

    public function render(
        Request $request,
        Page $page,
        PageRenderer $renderer,
        PageAssetCollector $collector,
        DocumentSchema $schema,
    ): JsonResponse {
        Gate::authorize('update', $page);

        $validated = $request->validate([
            'document' => ['required', 'array'],
            'document.schema_version' => ['sometimes', 'integer', 'min:1'],
            'document.blocks' => ['present', 'array'],
            'editor_mode' => ['sometimes', 'boolean'],
            'include_fragments' => ['sometimes', 'boolean'],
            'request_id' => ['sometimes', 'string', 'max:100'],
        ]);

        $requestId = $this->requestId($request);
        $documentRevision = (int) ($page->draft_version ?? 0);

        try {
            $sanitized = $this->sanitizeAndValidateDocument($validated['document'], $page, $schema);
        } catch (InvalidDocumentSchemaException $exception) {
            return $this->protocolError($requestId, $documentRevision, 'invalid_document', $exception->getMessage(), 422);
        }

        $collector->reset();
        $fragments = $renderer->renderBlockHtml($sanitized, [
            'page' => $page,
            'editor_mode' => (bool) ($validated['editor_mode'] ?? true),
        ]);
        $html = implode("\n", $fragments);

        $payload = [
            'html' => $html,
            'css' => $collector->compiledCss(),
            'assets' => $collector->manifest(),
            'schemaVersion' => $sanitized['schema_version'],
        ];

        if ((bool) ($validated['include_fragments'] ?? false)) {
            $payload['fragments'] = [];

            foreach ($sanitized['blocks'] as $index => $block) {
                if (isset($block['id'], $fragments[$index])) {
                    $payload['fragments'][(string) $block['id']] = $fragments[$index];
                }
            }
        }

        return response()->json([
            ...BuilderRenderProtocol::envelope('render', $requestId, $documentRevision, $payload),
            // Backwards compatibility for callers that consumed the original
            // flat response before protocol versioning was introduced.
            'html' => $html,
            'css' => $payload['css'],
            'assets' => $payload['assets'],
        ]);
    }

    /**
     * Render one top-level block fragment through the same schema, sanitizer,
     * renderer, and asset compiler as the whole-page endpoint.
     */
    public function renderFragment(
        Request $request,
        Page $page,
        PageRenderer $renderer,
        PageAssetCollector $collector,
        DocumentSchema $schema,
    ): JsonResponse {
        Gate::authorize('update', $page);

        $validated = $request->validate([
            'document' => ['required', 'array'],
            'document.schema_version' => ['sometimes', 'integer', 'min:1'],
            'document.blocks' => ['present', 'array'],
            'editor_mode' => ['sometimes', 'boolean'],
            'block_id' => ['required', 'string', 'max:255'],
            'request_id' => ['sometimes', 'string', 'max:100'],
        ]);

        $requestId = $this->requestId($request);
        $documentRevision = (int) ($page->draft_version ?? 0);

        try {
            $sanitized = $this->sanitizeAndValidateDocument($validated['document'], $page, $schema);
        } catch (InvalidDocumentSchemaException $exception) {
            return $this->protocolError($requestId, $documentRevision, 'invalid_document', $exception->getMessage(), 422);
        }

        $blockId = (string) $validated['block_id'];
        $targetIndex = null;

        foreach ($sanitized['blocks'] as $index => $block) {
            if (($block['id'] ?? null) === $blockId) {
                $targetIndex = $index;
                break;
            }
        }

        if ($targetIndex === null) {
            return $this->protocolError($requestId, $documentRevision, 'block_not_found', "Block \"{$blockId}\" was not found in the document.", 404);
        }

        $collector->reset();
        $hasCrossBlockDependency = false;
        foreach ($sanitized['blocks'] as $blk) {
            if (($blk['type'] ?? null) === 'table_of_contents') {
                $hasCrossBlockDependency = true;
                break;
            }
        }

        if ($hasCrossBlockDependency) {
            $fragments = $renderer->renderBlockHtml($sanitized, [
                'page' => $page,
                'editor_mode' => (bool) ($validated['editor_mode'] ?? true),
            ]);
            $fragmentHtml = $fragments[$targetIndex] ?? '';
        } else {
            // Render ONLY the target root block subtree while compiling full-page CSS so sibling styles stay intact.
            $singleDoc = [
                'schema_version' => $sanitized['schema_version'],
                'blocks' => [$sanitized['blocks'][$targetIndex]],
            ];
            $fragments = $renderer->renderBlockHtml($singleDoc, [
                'page' => $page,
                'editor_mode' => (bool) ($validated['editor_mode'] ?? true),
                'block_index_offset' => $targetIndex,
            ]);
            $fragmentHtml = $fragments[0] ?? '';

            // Ensure compiled CSS covers all document blocks + referenced GlobalClasses.
            $referencedSlugs = [];
            $collectSlugs = static function (array $items) use (&$collectSlugs, &$referencedSlugs): void {
                foreach ($items as $item) {
                    if (! is_array($item)) {
                        continue;
                    }
                    $slugs = $item['global_classes'] ?? ($item['data']['global_classes'] ?? []);
                    if (is_array($slugs)) {
                        foreach ($slugs as $slug) {
                            if (is_string($slug) && preg_match('/^[a-z][a-z0-9-]*$/i', $slug)) {
                                $referencedSlugs[] = $slug;
                            }
                        }
                    }
                    if (is_array($item['data']['blocks'] ?? null)) {
                        $collectSlugs($item['data']['blocks']);
                    }
                }
            };
            $collectSlugs($sanitized['blocks']);
            $globalClasses = ($referencedSlugs !== [] && Schema::hasTable('global_classes'))
                ? GlobalClass::query()->whereIn('slug', array_values(array_unique($referencedSlugs)))->get()
                : collect();
            $fullCss = BlockStyleHelper::compilePageCss($sanitized['blocks'], $globalClasses);
            if ($fullCss !== '') {
                $collector->addCompiledCss($fullCss);
            }
        }

        $payload = [
            'blockId' => $blockId,
            'html' => $fragmentHtml,
            'css' => $collector->compiledCss(),
            'assets' => $collector->manifest(),
            'schemaVersion' => $sanitized['schema_version'],
        ];

        return response()->json([
            ...BuilderRenderProtocol::envelope('fragment', $requestId, $documentRevision, $payload),
            'block_id' => $blockId,
            'html' => $payload['html'],
            'css' => $payload['css'],
            'assets' => $payload['assets'],
        ]);
    }

    public function saveDraft(
        Request $request,
        Page $page,
        AuditLogger $auditLogger,
        DocumentSchema $schema,
        PageDraftService $drafts,
    ): JsonResponse {
        Gate::authorize('update', $page);

        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'slug' => ['sometimes', 'nullable', 'string', 'max:255'],
            'meta_title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'meta_description' => ['sometimes', 'nullable', 'string', 'max:500'],
            'hide_header' => ['sometimes', 'boolean'],
            'hide_footer' => ['sometimes', 'boolean'],
            'hide_announcement_bar' => ['sometimes', 'boolean'],
            'document' => ['required', 'array'],
            'document.blocks' => ['present', 'array'],
            'document_revision' => ['sometimes', 'integer', 'min:0'],
            'lock_token' => ['sometimes', 'nullable', 'string', 'max:128'],
        ]);

        $requestId = $this->requestId($request);
        $documentRevision = (int) ($page->draft_version ?? 0);

        try {
            $sanitized = $this->sanitizeAndValidateDocument($validated['document'], $page, $schema);
        } catch (InvalidDocumentSchemaException $exception) {
            return $this->protocolError($requestId, $documentRevision, 'invalid_document', $exception->getMessage(), 422);
        }

        $metadata = array_merge($page->draftMetadata(), array_filter([
            'slug' => ! empty($validated['slug']) ? Str::slug($validated['slug']) : null,
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
        ], static fn ($value) => $value !== null));

        foreach (['hide_header', 'hide_footer', 'hide_announcement_bar'] as $flag) {
            if (array_key_exists($flag, $validated)) {
                $metadata[$flag] = (bool) $validated[$flag];
            }
        }

        $expectedVersion = array_key_exists('document_revision', $validated)
            ? (int) $validated['document_revision']
            : $documentRevision;

        $result = $drafts->save(
            $page,
            [
                'title' => $validated['title'] ?? $page->draftTitle(),
                'metadata' => $metadata,
                'document' => $sanitized,
            ],
            Auth::user(),
            $expectedVersion,
            $validated['lock_token'] ?? null,
            true,
            'Saved draft from Vue Visual Builder',
        );

        if (! $result['ok']) {
            $code = $result['reason'] === 'conflict' ? 'conflict' : 'locked';
            $status = $result['reason'] === 'conflict' ? 409 : 423;
            $latestRevision = $result['reason'] === 'conflict'
                ? (int) ($page->fresh()?->draft_version ?? $documentRevision)
                : $documentRevision;

            return $this->protocolError($requestId, $latestRevision, $code, $result['message'], $status);
        }

        $savedPage = $result['page'];
        $revision = $result['revision'];

        $auditLogger->record('page.builder_draft_saved', $savedPage, [
            'revision_id' => $revision?->id,
            'version' => $revision?->version,
            'client' => 'vue_builder',
        ]);

        return response()->json([
            'status' => 'saved',
            'revision_version' => $revision?->version,
            'saved_at' => now()->format('H:i:s'),
            'document_revision' => (int) ($savedPage?->draft_version ?? $documentRevision + 1),
        ]);
    }

    public function publish(
        Request $request,
        Page $page,
        PageHealthChecker $healthChecker,
        AuditLogger $auditLogger,
        DocumentSchema $schema,
        PageDraftService $drafts,
    ): JsonResponse {
        Gate::authorize('publish', $page);

        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'slug' => ['sometimes', 'nullable', 'string', 'max:255'],
            'meta_title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'meta_description' => ['sometimes', 'nullable', 'string', 'max:500'],
            'hide_header' => ['sometimes', 'boolean'],
            'hide_footer' => ['sometimes', 'boolean'],
            'hide_announcement_bar' => ['sometimes', 'boolean'],
            'document' => ['required', 'array'],
            'document.blocks' => ['present', 'array'],
            'document_revision' => ['sometimes', 'integer', 'min:0'],
            'lock_token' => ['sometimes', 'nullable', 'string', 'max:128'],
            'check_only' => ['sometimes', 'boolean'],
        ]);

        $requestId = $this->requestId($request);
        $documentRevision = (int) ($page->draft_version ?? 0);

        try {
            $sanitized = $this->sanitizeAndValidateDocument($validated['document'], $page, $schema);
        } catch (InvalidDocumentSchemaException $exception) {
            return $this->protocolError($requestId, $documentRevision, 'invalid_document', $exception->getMessage(), 422);
        }

        $metadata = array_merge($page->draftMetadata(), array_filter([
            'slug' => ! empty($validated['slug']) ? Str::slug($validated['slug']) : null,
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
        ], static fn ($value) => $value !== null));

        foreach (['hide_header', 'hide_footer', 'hide_announcement_bar'] as $flag) {
            if (array_key_exists($flag, $validated)) {
                $metadata[$flag] = (bool) $validated[$flag];
            }
        }

        $issues = $healthChecker->check(
            $sanitized['blocks'],
            $validated['meta_description'] ?? $page->meta_description,
            ! empty($validated['slug']) ? Str::slug($validated['slug']) : $page->slug,
        );

        if (! empty($validated['check_only'])) {
            return response()->json(['issues' => $issues]);
        }

        $expectedVersion = array_key_exists('document_revision', $validated)
            ? (int) $validated['document_revision']
            : $documentRevision;

        $result = $drafts->publish(
            $page,
            [
                'title' => $validated['title'] ?? $page->draftTitle(),
                'metadata' => $metadata,
                'document' => $sanitized,
            ],
            Auth::user(),
            $expectedVersion,
            $validated['lock_token'] ?? null,
            'Published from Vue Visual Builder',
        );

        if (! $result['ok']) {
            $status = $result['reason'] === 'conflict' ? 409 : ($result['reason'] === 'locked' ? 423 : 422);
            $code = $result['reason'] === 'invalid' ? 'invalid_document' : $result['reason'];
            $latestRevision = $result['reason'] === 'conflict'
                ? (int) ($page->fresh()?->draft_version ?? $documentRevision)
                : $documentRevision;

            return $this->protocolError($requestId, $latestRevision, $code, $result['message'], $status);
        }

        $savedPage = $result['page'];
        $revision = $result['revision'];

        $auditLogger->record('page.published', $savedPage, [
            'revision_id' => $revision?->id,
            'version' => $revision?->version,
            'client' => 'vue_builder',
        ]);

        return response()->json([
            'status' => 'published',
            'revision_version' => $revision?->version,
            'document_revision' => (int) ($savedPage?->draft_version ?? $documentRevision + 1),
            'issues' => $issues,
        ]);
    }

    public function uploadMedia(Request $request, AuditLogger $auditLogger): JsonResponse
    {
        Gate::authorize('create', Media::class);

        $request->validate([
            'file' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ]);

        $file = $request->file('file');
        $storedPath = $file->store('media', 'public');

        $media = Media::query()->create([
            'disk' => 'public',
            'path' => $storedPath,
            'filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?? 'image/jpeg',
            'size_bytes' => $file->getSize() ?? 0,
            'alt_text' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'uploaded_by' => Auth::id(),
        ]);

        $auditLogger->record('media.uploaded', $media, ['source' => 'vue_builder_api']);

        return response()->json([
            'id' => $media->id,
            'filename' => $media->filename,
            'url' => '/storage/'.ltrim($storedPath, '/'),
            'alt' => $media->alt_text ?? '',
        ], 201);
    }

    public function savePreset(Request $request, Page $page, AuditLogger $auditLogger): JsonResponse
    {
        Gate::authorize('update', $page);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'block' => ['required', 'array'],
            'block.type' => ['required', 'string'],
            'sync_mode' => ['sometimes', 'string', 'in:linked,detached'],
        ]);

        $sanitized = $this->sanitizeIncomingDocument(['schema_version' => 1, 'blocks' => [$validated['block']]], $page);
        $cleanBlock = $sanitized['blocks'][0] ?? $validated['block'];

        $preset = BlockPreset::query()->create([
            'name' => trim($validated['name']),
            'block_type' => (string) $cleanBlock['type'],
            'schema_version' => (int) ($cleanBlock['schema_version'] ?? 1),
            'data' => is_array($cleanBlock['data'] ?? null) ? $cleanBlock['data'] : [],
            'sync_mode' => $validated['sync_mode'] ?? BlockPreset::SYNC_DETACHED,
            'created_by' => Auth::id(),
        ]);

        $auditLogger->record('block_preset.created_from_builder', $preset, [
            'page_id' => $page->getKey(),
            'client' => 'vue_builder',
        ]);

        return response()->json([
            'id' => $preset->id,
            'name' => $preset->name,
            'block_type' => $preset->block_type,
            'sync_mode' => $preset->sync_mode,
        ], 201);
    }

    public function restoreRevision(Page $page, int $revisionId, AuditLogger $auditLogger): JsonResponse
    {
        Gate::authorize('update', $page);

        $revision = $page->revisions()->findOrFail($revisionId);
        $doc = is_array($revision->document) ? $revision->document : ['schema_version' => 1, 'blocks' => []];

        $auditLogger->record('page.revision_loaded_in_builder', $page, [
            'revision_id' => $revision->id,
            'version' => $revision->version,
            'client' => 'vue_builder',
        ]);

        return response()->json([
            'title' => $revision->title,
            'version' => $revision->version,
            'document' => $doc,
        ]);
    }

    /**
     * @param  array<string, mixed>  $document
     * @return array{schema_version: int, blocks: array<int, array<string, mixed>>}
     */
    private function sanitizeAndValidateDocument(array $document, Page $page, DocumentSchema $schema): array
    {
        return $schema->validate($this->sanitizeIncomingDocument($document, $page));
    }

    private function requestId(Request $request): string
    {
        $requestId = $request->input('request_id');

        return is_string($requestId) && $requestId !== ''
            ? mb_substr($requestId, 0, 100)
            : (string) Str::uuid();
    }

    private function protocolError(
        string $requestId,
        int $documentRevision,
        string $code,
        string $message,
        int $status,
    ): JsonResponse {
        return response()->json(
            BuilderRenderProtocol::error($requestId, $documentRevision, $code, $message),
            $status,
        );
    }

    /**
     * Sanitize the values that are actually rendered as HTML/URLs. Unknown
     * blocks still receive the legacy rich-text/URL cleanup so older content
     * remains safe while it falls through to the missing-block renderer.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function sanitizeBlockData(array $data, ?BlockDefinition $definition, HtmlSanitizer $sanitizer): array
    {
        $seen = [];

        foreach (($definition?->inspectorFields() ?? []) as $field) {
            if (! is_array($field) || ! is_string($field['name'] ?? null)) {
                continue;
            }

            $name = $field['name'];
            $seen[$name] = true;

            if (array_key_exists($name, $data)) {
                $data[$name] = $this->sanitizeFieldValue($field, $data[$name], $sanitizer);
            }
        }

        foreach (['body', 'description', 'subheading'] as $richKey) {
            if (! isset($seen[$richKey]) && isset($data[$richKey]) && (is_string($data[$richKey]) || is_array($data[$richKey]))) {
                $data[$richKey] = $sanitizer->sanitize($data[$richKey]);
            }
        }

        foreach (array_keys($data) as $urlKey) {
            if (
                is_string($urlKey)
                && ($urlKey === 'url' || str_ends_with($urlKey, '_url'))
                && ! isset($seen[$urlKey])
                && array_key_exists($urlKey, $data)
            ) {
                $data[$urlKey] = $this->sanitizeUrlValue($data[$urlKey]);
            }
        }

        foreach (['columns', 'tabs', 'items', 'slides'] as $containerKey) {
            if (! is_array($data[$containerKey] ?? null)) {
                continue;
            }

            foreach ($data[$containerKey] as $index => $container) {
                if (is_array($container) && is_array($container['blocks'] ?? null)) {
                    $data[$containerKey][$index]['blocks'] = $this->sanitizeBlockTree($container['blocks'], $sanitizer);
                }
            }
        }

        if (is_array($data['blocks'] ?? null)) {
            $data['blocks'] = $this->sanitizeBlockTree($data['blocks'], $sanitizer);
        }

        return $data;
    }

    /**
     * Sanitize blocks nested inside container, column, tab, and repeater data.
     *
     * @param  array<int, mixed>  $blocks
     * @return array<int, array<string, mixed>>
     */
    private function sanitizeBlockTree(array $blocks, HtmlSanitizer $sanitizer): array
    {
        $cleaned = [];

        foreach ($blocks as $block) {
            if (! is_array($block)) {
                continue;
            }

            $block['data'] = $this->sanitizeBlockData(
                is_array($block['data'] ?? null) ? $block['data'] : [],
                app(BlockRegistry::class)->get(is_string($block['type'] ?? null) ? $block['type'] : ''),
                $sanitizer,
            );
            $cleaned[] = $block;
        }

        return $cleaned;
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function sanitizeFieldValue(array $field, mixed $value, HtmlSanitizer $sanitizer): mixed
    {
        $type = is_string($field['type'] ?? null) ? $field['type'] : '';

        return match ($type) {
            'richtext' => is_string($value) || is_array($value) ? $sanitizer->sanitize($value) : $value,
            'url' => $this->sanitizeUrlValue($value),
            'repeater' => $this->sanitizeRepeaterValue($field, $value, $sanitizer),
            default => $value,
        };
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function sanitizeRepeaterValue(array $field, mixed $value, HtmlSanitizer $sanitizer): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $schema = is_array($field['schema'] ?? null) ? $field['schema'] : [];

        foreach ($value as $index => $row) {
            if (! is_array($row)) {
                continue;
            }

            if ($schema === []) {
                $value[$index] = $this->sanitizeBlockData($row, null, $sanitizer);

                continue;
            }

            foreach ($schema as $child) {
                if (! is_array($child) || ! is_string($child['name'] ?? null) || ! array_key_exists($child['name'], $row)) {
                    continue;
                }

                $row[$child['name']] = $this->sanitizeFieldValue($child, $row[$child['name']], $sanitizer);
            }

            $value[$index] = $row;
        }

        return $value;
    }

    private function sanitizeUrlValue(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $trimmed = trim(preg_replace('/[\x00-\x1F\x7F]+/', '', $value) ?? '');

        return preg_match('/^(?:javascript|data|vbscript|file):/i', $trimmed) === 1 ? '#' : $trimmed;
    }

    /**
     * @param  array<string, mixed>  $document
     * @return array{schema_version: int, blocks: array<int, array<string, mixed>>}
     */
    private function sanitizeIncomingDocument(array $document, Page $page): array
    {
        $sanitizer = app(HtmlSanitizer::class);
        $registry = app(BlockRegistry::class);
        $canManageCustomCode = Gate::allows('manageCustomCode', Page::class);
        $canLock = Gate::allows('lockBlocks', Page::class);

        // Index existing document blocks recursively by ID so nested locks/custom_css are preserved.
        $existingById = [];
        $indexExisting = static function (array $items) use (&$indexExisting, &$existingById): void {
            foreach ($items as $eb) {
                if (! is_array($eb)) {
                    continue;
                }
                if (! empty($eb['id']) && is_string($eb['id'])) {
                    $existingById[$eb['id']] = $eb;
                }
                $ebData = is_array($eb['data'] ?? null) ? $eb['data'] : [];
                if (is_array($ebData['blocks'] ?? null)) {
                    $indexExisting($ebData['blocks']);
                }
                if (is_array($ebData['columns'] ?? null)) {
                    foreach ($ebData['columns'] as $col) {
                        if (is_array($col['blocks'] ?? null)) {
                            $indexExisting($col['blocks']);
                        }
                    }
                }
            }
        };
        $indexExisting(is_array($page->document['blocks'] ?? null) ? $page->document['blocks'] : []);

        $sanitizeList = function (array $items) use (&$sanitizeList, $registry, $sanitizer, $canManageCustomCode, $canLock, $existingById): array {
            $cleaned = [];
            foreach ($items as $block) {
                if (! is_array($block) || empty($block['type']) || ! is_string($block['type'])) {
                    continue;
                }

                $id = is_string($block['id'] ?? null) && $block['id'] !== '' ? $block['id'] : Str::uuid()->toString();
                $data = is_array($block['data'] ?? null) ? $block['data'] : [];
                $data = $this->sanitizeBlockData(
                    $data,
                    $registry->get($block['type']),
                    $sanitizer,
                );

                // Recursively sanitize nested child blocks (data.blocks and data.columns[].blocks).
                if (is_array($data['blocks'] ?? null)) {
                    $data['blocks'] = $sanitizeList($data['blocks']);
                }
                if (is_array($data['columns'] ?? null)) {
                    foreach ($data['columns'] as $cIdx => $col) {
                        if (is_array($col) && is_array($col['blocks'] ?? null)) {
                            $data['columns'][$cIdx]['blocks'] = $sanitizeList($col['blocks']);
                        }
                    }
                }

                // Enforce manageCustomCode server-side at every depth
                if (! $canManageCustomCode) {
                    if (isset($existingById[$id]['data']['custom_css'])) {
                        $data['custom_css'] = $existingById[$id]['data']['custom_css'];
                    } else {
                        unset($data['custom_css']);
                    }
                }

                // Enforce lockBlocks server-side at every depth (non-admins cannot strip or alter locks)
                if (! $canLock) {
                    if (isset($existingById[$id]['locks'])) {
                        $block['locks'] = $existingById[$id]['locks'];
                    } else {
                        unset($block['locks']);
                    }
                }

                $block['id'] = $id;
                $block['data'] = $data;
                $cleaned[] = $block;
            }

            return $cleaned;
        };

        $cleaned = $sanitizeList(is_array($document['blocks'] ?? null) ? $document['blocks'] : []);

        return [
            'schema_version' => (int) ($document['schema_version'] ?? DocumentSchema::CURRENT_VERSION),
            'blocks' => VisualPageBuilder::snapshotDetachedPresets($cleaned),
        ];
    }

    public function listMedia(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Page::class);

        $q = trim((string) $request->query('q', ''));
        $items = Media::query()
            ->when($q !== '', fn ($query) => $query->where('filename', 'like', '%'.$q.'%'))
            ->latest('id')
            ->limit(24)
            ->get()
            ->map(static fn (Media $media): array => [
                'id' => $media->id,
                'filename' => $media->filename,
                'url' => Storage::disk($media->disk ?: 'public')->url($media->path),
                'alt' => $media->alt ?? '',
            ])
            ->values();

        return response()->json(['items' => $items]);
    }

    public function getDesignSystem(Request $request, DesignSystemService $designSystem): JsonResponse
    {
        Gate::authorize('viewAny', Page::class);

        $tokens = $designSystem->getTokens();

        return response()->json([
            'tokens' => $tokens,
            'root_css' => $designSystem->compileRootCss($tokens),
        ]);
    }

    public function updateDesignSystem(Request $request, DesignSystemService $designSystem): JsonResponse
    {
        abort_unless($request->user()?->isAdministrator() === true, 403, 'Only Administrators may update global design tokens.');

        $validated = $request->validate([
            'tokens' => ['required', 'array'],
            'tokens.colors' => ['sometimes', 'array'],
            'tokens.spacing' => ['sometimes', 'array'],
            'tokens.radii' => ['sometimes', 'array'],
            'tokens.shadows' => ['sometimes', 'array'],
            'tokens.typography' => ['sometimes', 'array'],
        ]);

        $saved = $designSystem->saveTokens($validated['tokens']);

        return response()->json([
            'tokens' => $saved,
            'root_css' => $designSystem->compileRootCss($saved),
        ]);
    }

    public function listGlobalClasses(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Page::class);

        $classes = GlobalClass::query()
            ->orderBy('category')
            ->orderBy('name')
            ->get()
            ->map(static fn (GlobalClass $gc): array => [
                'id' => $gc->id,
                'name' => $gc->name,
                'slug' => $gc->slug,
                'category' => $gc->category,
                'styles' => $gc->styles ?? [],
                'is_system' => (bool) $gc->is_system,
            ])
            ->values();

        return response()->json(['classes' => $classes]);
    }

    public function upsertGlobalClass(Request $request): JsonResponse
    {
        abort_unless($request->user()?->isAdministrator() === true, 403, 'Only Administrators may manage global CSS classes.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'slug' => ['required', 'string', 'max:64', 'regex:/^[a-z][a-z0-9-]*$/'],
            'category' => ['sometimes', 'nullable', 'string', 'max:40'],
            'styles' => ['required', 'array'],
        ]);

        $class = GlobalClass::query()->updateOrCreate(
            ['slug' => $validated['slug']],
            [
                'name' => $validated['name'],
                'category' => $validated['category'] ?? 'custom',
                'styles' => $validated['styles'],
                'created_by' => $request->user()->getKey(),
            ],
        );

        return response()->json([
            'class' => [
                'id' => $class->id,
                'name' => $class->name,
                'slug' => $class->slug,
                'category' => $class->category,
                'styles' => $class->styles ?? [],
                'is_system' => (bool) $class->is_system,
            ],
            'css' => BlockStyleHelper::compileSelectorCss('.cms-cls-'.$class->slug, is_array($class->styles) ? $class->styles : []),
        ]);
    }

    public function deleteGlobalClass(Request $request, string $slug): JsonResponse
    {
        abort_unless($request->user()?->isAdministrator() === true, 403, 'Only Administrators may delete global CSS classes.');

        $class = GlobalClass::query()->where('slug', $slug)->firstOrFail();
        if ($class->is_system) {
            return response()->json(['error' => 'System classes cannot be deleted.'], 422);
        }

        $class->delete();

        return response()->json(['deleted' => $slug]);
    }

    public function listComponents(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Page::class);

        $components = BlockPreset::query()
            ->latest('id')
            ->get()
            ->map(static fn (BlockPreset $preset): array => [
                'id' => $preset->id,
                'name' => $preset->name,
                'slug' => $preset->slug,
                'block_type' => $preset->block_type,
                'schema_version' => $preset->schema_version,
                'sync_mode' => $preset->sync_mode,
                'data' => $preset->data ?? [],
            ])
            ->values();

        return response()->json(['components' => $components]);
    }

    public function updateComponent(Request $request, BlockPreset $preset): JsonResponse
    {
        abort_unless($request->user()?->isAdministrator() === true, 403, 'Only Administrators may update master components.');

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'data' => ['required', 'array'],
            'sync_mode' => ['sometimes', 'string', 'in:linked,detached'],
        ]);

        $preset->fill([
            'name' => $validated['name'] ?? $preset->name,
            'data' => $validated['data'],
            'sync_mode' => $validated['sync_mode'] ?? $preset->sync_mode,
        ]);
        $preset->save();

        return response()->json([
            'component' => [
                'id' => $preset->id,
                'name' => $preset->name,
                'slug' => $preset->slug,
                'block_type' => $preset->block_type,
                'sync_mode' => $preset->sync_mode,
                'data' => $preset->data ?? [],
            ],
        ]);
    }

    public function deleteComponent(Request $request, BlockPreset $preset): JsonResponse
    {
        abort_unless($request->user()?->isAdministrator() === true, 403, 'Only Administrators may delete master components.');

        $id = $preset->id;
        $preset->delete();

        return response()->json(['deleted' => $id]);
    }
}
