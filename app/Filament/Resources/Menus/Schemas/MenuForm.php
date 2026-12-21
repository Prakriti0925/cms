<?php

namespace App\Filament\Resources\Menus\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class MenuForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(255),
            TextInput::make('slug')->maxLength(255),
            Select::make('location')
                ->options([
                    'primary' => 'Primary Header',
                    'footer' => 'Footer',
                ])
                ->helperText('Assign to "Primary Header" to show in the top navbar, or "Footer" to show in the site footer.')
                ->nullable(),
            Repeater::make('items')
                ->schema([
                    TextInput::make('label')->required()->maxLength(120),
                    TextInput::make('url')->required()->maxLength(255),
                ])
                ->columns(2)
                ->columnSpanFull(),
        ]);
    }
}
