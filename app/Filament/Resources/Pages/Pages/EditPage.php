<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Content\Models\Page;
use App\Content\Models\PageRevision;
use App\Core\Audit\AuditLogger;
use App\Filament\Pages\VisualPageBuilder;
use App\Filament\Resources\Pages\PageResource;
use App\PageBuilder\DocumentSchema;
use App\PageBuilder\PageDraftService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Enums\Width;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;

class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    protected Width|string|null $maxContentWidth = Width::Full;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('publishDraft')
                ->label('Publish Draft')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Publish the working draft?')
                ->modalDescription('This applies the draft title, metadata, and blocks to the live page and clears the working draft.')
                ->visible(fn (): bool => Gate::allows('publish', $this->record))
                ->action(function (): void {
                    /** @var array<string, mixed> $data */
                    $data = $this->form->getState();

                    $result = app(PageDraftService::class)->publish(
                        $this->record,
                        $this->payloadFromFormData($data),
                        Auth::user(),
                        (int) $this->record->draft_version,
                        null,
                        'Published from admin page form',
                    );

                    if (! $result['ok']) {
                        Notification::make()
                            ->title('Could not publish the draft')
                            ->body($result['message'])
                            ->danger()
                            ->send();

                        return;
                    }

                    $this->record = $result['page'];
                    $this->fillForm();

                    app(AuditLogger::class)->record('page.published', $result['page'], [
                        'revision_id' => $result['revision']?->id,
                        'version' => $result['revision']?->version,
                    ]);

                    Notification::make()
                        ->title('Published revision v'.$result['revision']?->version)
                        ->success()
                        ->send();
                }),
            Action::make('restoreRevision')
                ->label('Restore Revision')
                ->form([
                    Select::make('revision_id')
                        ->label('Revision')
                        ->options(fn () => $this->record->revisions()
                            ->limit(25)
                            ->get()
                            ->mapWithKeys(fn (PageRevision $rev): array => [
                                $rev->id => sprintf('v%d — %s (%s)', $rev->version, $rev->title, $rev->created_at?->toDateTimeString()),
                            ])
                            ->all())
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $revision = $this->record->revisions()->findOrFail($data['revision_id']);

                    $result = app(PageDraftService::class)->save(
                        $this->record,
                        [
                            'title' => $revision->title,
                            'metadata' => is_array($revision->metadata)
                                ? $revision->metadata
                                : $this->record->draftMetadata(),
                            'document' => is_array($revision->document)
                                ? $revision->document
                                : $this->record->draftDocument(),
                        ],
                        Auth::user(),
                        (int) $this->record->draft_version,
                        null,
                        true,
                        "Loaded revision v{$revision->version} into draft",
                        $this->record->status,
                    );

                    if (! $result['ok']) {
                        Notification::make()
                            ->title('Could not load the revision')
                            ->body($result['message'])
                            ->danger()
                            ->send();

                        return;
                    }

                    $this->record = $result['page'];
                    $this->fillForm();

                    app(AuditLogger::class)->record('page.revision_restored', $result['page'], [
                        'restored_version' => $revision->version,
                        'loaded_into_draft' => true,
                    ]);

                    Notification::make()
                        ->title("Loaded revision v{$revision->version} into the draft")
                        ->success()
                        ->send();
                }),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    /**
     * Sync blocks edited in the embedded VisualPageBuilder into the EditPage form state.
     *
     * @param  array<int, array<string, mixed>>  $blocks
     */
    #[On('builder-blocks-updated')]
    public function syncBuilderBlocks(array $blocks, int $schemaVersion = DocumentSchema::CURRENT_VERSION): void
    {
        $this->data['document'] = [
            'schema_version' => $schemaVersion,
            'blocks' => $blocks,
        ];
    }

    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()->label('Save Draft');
    }

    /**
     * Fill the form from the working draft, falling back to the live page when
     * no draft exists. This prevents an older draft from being overwritten with
     * stale live values.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $page = $this->record;
        $metadata = $page->draftMetadata();

        $data['title'] = $page->draftTitle();
        $data['slug'] = (string) ($metadata['slug'] ?? $page->slug);
        $data['status'] = (string) $page->status;
        $data['published_at'] = $metadata['published_at'] ?? $page->published_at;
        $data['meta_title'] = $metadata['meta_title'] ?? null;
        $data['meta_description'] = $metadata['meta_description'] ?? null;

        $document = $page->draftDocument();
        $data['document'] = $document;
        $data['schema_version'] = (int) $document['schema_version'];

        return $data;
    }

    protected function handleRecordUpdate(\Illuminate\Database\Eloquent\Model $record, array $data): \Illuminate\Database\Eloquent\Model
    {
        if (! $record instanceof Page) {
            return parent::handleRecordUpdate($record, $data);
        }

        $result = app(PageDraftService::class)->save(
            $record,
            $this->payloadFromFormData($data),
            Auth::user(),
            (int) $record->draft_version,
            null,
            true,
            'Saved from admin page form',
            is_string($data['status'] ?? null) ? $data['status'] : null,
        );

        if (! $result['ok']) {
            Notification::make()
                ->title('Could not save the draft')
                ->body($result['message'])
                ->danger()
                ->send();

            throw new Halt;
        }

        $this->record = $result['page'];

        return $result['page'];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{title: mixed, metadata: array<string, mixed>, document: mixed}
     */
    private function payloadFromFormData(array $data): array
    {
        $metadata = $this->record->draftMetadata();

        foreach (['slug', 'meta_title', 'meta_description', 'hide_header', 'hide_footer', 'hide_announcement_bar', 'published_at'] as $key) {
            if (array_key_exists($key, $data)) {
                $metadata[$key] = $data[$key];
            }
        }

        // The classic Builder is hidden while the embedded visual builder is
        // active. Filament dehydrates that hidden component to an empty block
        // list, so visual-mode saves must keep the working draft document
        // instead of overwriting it with no blocks. The classic fallback keeps
        // using the submitted Builder state, including a deliberately empty list.
        $useClassicBuilder = (bool) ($this->data['use_schema_builder_fallback'] ?? false);

        return [
            'title' => $data['title'] ?? $this->record->draftTitle(),
            'metadata' => $metadata,
            'document' => $useClassicBuilder
                ? ($data['document'] ?? $this->record->draftDocument())
                : $this->record->draftDocument(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $document = is_array($data['document'] ?? null) ? $data['document'] : [];
        $schemaVersion = isset($document['schema_version']) && is_int($document['schema_version'])
            ? $document['schema_version']
            : ($this->record->schema_version ?? DocumentSchema::CURRENT_VERSION);

        $blocks = is_array($document['blocks'] ?? null) ? $document['blocks'] : [];

        $data['document'] = [
            'schema_version' => $schemaVersion,
            'blocks' => VisualPageBuilder::snapshotDetachedPresets($blocks),
        ];
        $data['schema_version'] = $schemaVersion;

        return $data;
    }

    protected function afterSave(): void
    {
        $this->fillForm();

        app(AuditLogger::class)->record('page.builder_draft_saved', $this->record, [
            'title' => $this->record->draftTitle(),
            'status' => $this->record->status,
            'draft_version' => $this->record->draft_version,
            'source' => 'admin_page_form',
        ]);
    }
}
