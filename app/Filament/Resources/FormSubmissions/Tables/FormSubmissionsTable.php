<?php

namespace App\Filament\Resources\FormSubmissions\Tables;

use App\Content\Models\FormSubmission;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class FormSubmissionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('form_key')->badge()->searchable()->sortable(),
                TextColumn::make('payload.name')->label('Name')->searchable(),
                TextColumn::make('payload.email')->label('Email')->searchable(),
                TextColumn::make('payload.message')->label('Message')->limit(60),
                TextColumn::make('page.title')->label('Page')->placeholder('—'),
                TextColumn::make('ip_address')->label('IP')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
