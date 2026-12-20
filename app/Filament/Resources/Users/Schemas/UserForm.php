<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Core\Enums\Role;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(255),
            TextInput::make('email')->email()->required()->maxLength(255)->unique(ignoreRecord: true),
            Select::make('role')
                ->options([
                    Role::Administrator->value => Role::Administrator->label(),
                    Role::Editor->value => Role::Editor->label(),
                    Role::Author->value => Role::Author->label(),
                ])
                ->default(Role::Author->value)
                ->required(),
            TextInput::make('password')
                ->password()
                ->required(fn (string $operation): bool => $operation === 'create')
                ->dehydrated(fn (?string $state): bool => filled($state))
                ->minLength(8),
        ]);
    }
}
