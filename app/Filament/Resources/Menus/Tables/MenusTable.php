<?php

namespace App\Filament\Resources\Menus\Tables;

use App\Content\Models\Menu;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MenusTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('slug')->searchable(),
                TextColumn::make('location')->badge(),
                TextColumn::make('variant')
                    ->badge()
                    ->formatStateUsing(fn (Menu $record): string => $record->resolvedVariant()),
                TextColumn::make('items_count')
                    ->label('Items')
                    ->state(fn (Menu $record): int => is_array($record->items) ? count($record->items) : 0),
                TextColumn::make('updated_at')->dateTime()->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
