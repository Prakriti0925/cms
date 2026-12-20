<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Content\Models\PageRevision;
use App\Core\Audit\AuditLogger;
use App\Filament\Resources\Pages\PageResource;
use App\PageBuilder\DocumentSchema;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;

class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [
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

                    $this->record->update([
                        'title' => $revision->title,
                        'document' => $revision->document,
                        'schema_version' => $revision->schema_version,
                    ]);

                    $this->record->createRevision(Auth::user(), "Restored from v{$revision->version}");

                    app(AuditLogger::class)->record('page.revision_restored', $this->record, [
                        'restored_version' => $revision->version,
                    ]);

                    $this->fillForm();

                    Notification::make()
                        ->title("Restored revision v{$revision->version}")
                        ->success()
                        ->send();
                }),
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['document'] = [
            'schema_version' => $this->record->schema_version ?? DocumentSchema::CURRENT_VERSION,
            'blocks' => $data['document']['blocks'] ?? [],
        ];

        return $data;
    }

    protected function afterSave(): void
    {
        $this->record->createRevision(Auth::user(), 'Saved from admin');

        app(AuditLogger::class)->record('page.updated', $this->record, [
            'title' => $this->record->title,
            'status' => $this->record->status,
        ]);
    }
}
