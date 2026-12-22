<?php

namespace App\Filament\Resources\BlockPresets\Pages;

use App\Filament\Resources\BlockPresets\BlockPresetResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBlockPresets extends ListRecords
{
    protected static string $resource = BlockPresetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
