<?php

namespace App\Filament\Resources\TemplateAssignments\Pages;

use App\Filament\Resources\TemplateAssignments\TemplateAssignmentResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTemplateAssignment extends EditRecord
{
    protected static string $resource = TemplateAssignmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
