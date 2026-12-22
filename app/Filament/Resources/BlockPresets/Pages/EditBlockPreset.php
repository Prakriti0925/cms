<?php

namespace App\Filament\Resources\BlockPresets\Pages;

use App\Filament\Resources\BlockPresets\BlockPresetResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditBlockPreset extends EditRecord
{
    protected static string $resource = BlockPresetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
