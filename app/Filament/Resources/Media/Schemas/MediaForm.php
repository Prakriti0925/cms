<?php

namespace App\Filament\Resources\Media\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class MediaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            FileUpload::make('path')
                ->label('File')
                ->disk('public')
                ->directory('media')
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'application/pdf'])
                ->maxSize(10240)
                ->required(),
            TextInput::make('filename')->required()->maxLength(255),
            TextInput::make('alt_text')->maxLength(255),
        ]);
    }
}
