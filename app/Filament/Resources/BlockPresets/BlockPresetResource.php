<?php

namespace App\Filament\Resources\BlockPresets;

use App\Filament\Resources\BlockPresets\Pages\CreateBlockPreset;
use App\Filament\Resources\BlockPresets\Pages\EditBlockPreset;
use App\Filament\Resources\BlockPresets\Pages\ListBlockPresets;
use App\Filament\Resources\BlockPresets\Schemas\BlockPresetForm;
use App\Filament\Resources\BlockPresets\Tables\BlockPresetsTable;
use App\PageBuilder\Models\BlockPreset;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class BlockPresetResource extends Resource
{
    protected static ?string $model = BlockPreset::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Page Builder';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return BlockPresetForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BlockPresetsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBlockPresets::route('/'),
            'create' => CreateBlockPreset::route('/create'),
            'edit' => EditBlockPreset::route('/{record}/edit'),
        ];
    }
}
