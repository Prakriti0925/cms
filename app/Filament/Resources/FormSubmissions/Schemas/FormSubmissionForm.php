<?php

namespace App\Filament\Resources\FormSubmissions\Schemas;

use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class FormSubmissionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('form_key')->disabled(),
            TextInput::make('ip_address')->disabled(),
            KeyValue::make('payload')->disabled()->columnSpanFull(),
        ]);
    }
}
