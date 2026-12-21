<?php

namespace App\Filament\Resources\ProductVersions;

use App\Filament\Resources\ProductVersions\Pages\CreateProductVersion;
use App\Filament\Resources\ProductVersions\Pages\EditProductVersion;
use App\Filament\Resources\ProductVersions\Pages\ListProductVersions;
use App\Filament\Resources\ProductVersions\Schemas\ProductVersionForm;
use App\Filament\Resources\ProductVersions\Tables\ProductVersionsTable;
use App\Models\ProductVersion;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ProductVersionResource extends Resource
{
    protected static ?string $model = ProductVersion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return ProductVersionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProductVersionsTable::configure($table);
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
            'index' => ListProductVersions::route('/'),
            'create' => CreateProductVersion::route('/create'),
            'edit' => EditProductVersion::route('/{record}/edit'),
        ];
    }
}
