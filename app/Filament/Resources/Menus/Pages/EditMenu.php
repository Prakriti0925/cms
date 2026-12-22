<?php

namespace App\Filament\Resources\Menus\Pages;

use App\Core\Audit\AuditLogger;
use App\Filament\Resources\Menus\MenuResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMenu extends EditRecord
{
    protected static string $resource = MenuResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        app(AuditLogger::class)->record('menu.updated', $this->record, [
            'name' => $this->record->name,
            'location' => $this->record->location,
            'variant' => $this->record->resolvedVariant(),
        ]);
    }
}
