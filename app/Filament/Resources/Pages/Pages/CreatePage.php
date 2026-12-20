<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Core\Audit\AuditLogger;
use App\Filament\Resources\Pages\PageResource;
use App\PageBuilder\DocumentSchema;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreatePage extends CreateRecord
{
    protected static string $resource = PageResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['author_id'] = Auth::id();
        $data['schema_version'] = DocumentSchema::CURRENT_VERSION;
        $data['document'] = [
            'schema_version' => DocumentSchema::CURRENT_VERSION,
            'blocks' => $data['document']['blocks'] ?? [],
        ];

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
}
