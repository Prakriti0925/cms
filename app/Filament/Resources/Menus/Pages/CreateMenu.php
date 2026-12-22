<?php

namespace App\Filament\Resources\Menus\Pages;

use App\Core\Audit\AuditLogger;
use App\Filament\Resources\Menus\MenuResource;
use Filament\Resources\Pages\CreateRecord;

class CreateMenu extends CreateRecord
{
    protected static string $resource = MenuResource::class;

    protected function afterCreate(): void
    {
        app(AuditLogger::class)->record('menu.created', $this->record, [
            'name' => $this->record->name,
            'location' => $this->record->location,
            'variant' => $this->record->resolvedVariant(),
        ]);
    }
}
