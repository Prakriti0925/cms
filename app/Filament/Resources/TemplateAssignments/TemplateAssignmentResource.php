<?php

namespace App\Filament\Resources\TemplateAssignments;

use App\Filament\Resources\TemplateAssignments\Pages\CreateTemplateAssignment;
use App\Filament\Resources\TemplateAssignments\Pages\EditTemplateAssignment;
use App\Filament\Resources\TemplateAssignments\Pages\ListTemplateAssignments;
use App\Filament\Resources\TemplateAssignments\Schemas\TemplateAssignmentForm;
use App\Filament\Resources\TemplateAssignments\Tables\TemplateAssignmentsTable;
use App\Themes\Models\TemplateAssignment;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class TemplateAssignmentResource extends Resource
{
    protected static ?string $model = TemplateAssignment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Page Builder';

    protected static ?string $navigationLabel = 'Theme Regions';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return TemplateAssignmentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TemplateAssignmentsTable::configure($table);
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
            'index' => ListTemplateAssignments::route('/'),
            'create' => CreateTemplateAssignment::route('/create'),
            'edit' => EditTemplateAssignment::route('/{record}/edit'),
        ];
    }
}
