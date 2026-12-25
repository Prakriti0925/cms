<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Core\Audit\AuditLogger;
use App\Filament\Pages\VisualPageBuilder;
use App\Filament\Resources\Pages\PageResource;
use App\PageBuilder\DocumentSchema;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;

class CreatePage extends CreateRecord
{
    protected static string $resource = PageResource::class;

    protected Width|string|null $maxContentWidth = Width::Full;

    /**
     * Sync blocks edited in the embedded VisualPageBuilder into the CreatePage form state.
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

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $document = is_array($data['document'] ?? null) ? $data['document'] : [];
        $schemaVersion = isset($document['schema_version']) && is_int($document['schema_version'])
            ? $document['schema_version']
            : DocumentSchema::CURRENT_VERSION;
        $blocks = is_array($document['blocks'] ?? null) ? $document['blocks'] : [];

        $data['author_id'] = Auth::id();
        $data['document'] = [
            'schema_version' => $schemaVersion,
            'blocks' => VisualPageBuilder::snapshotDetachedPresets($blocks),
        ];
        $data['schema_version'] = $schemaVersion;

        return $data;
    }

    protected function afterCreate(): void
    {
        $this->record->createRevision(Auth::user(), 'Initial revision');

        app(AuditLogger::class)->record('page.created', $this->record, [
            'title' => $this->record->title,
            'slug' => $this->record->slug,
        ]);
    }

    protected function getRedirectUrl(): string
    {
        return route('builder.studio', ['page' => $this->record->getKey()]);
    }
}
