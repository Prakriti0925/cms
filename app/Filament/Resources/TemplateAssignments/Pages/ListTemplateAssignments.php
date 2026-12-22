<?php

namespace App\Filament\Resources\TemplateAssignments\Pages;

use App\Filament\Resources\TemplateAssignments\TemplateAssignmentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTemplateAssignments extends ListRecords
{
    protected static string $resource = TemplateAssignmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
