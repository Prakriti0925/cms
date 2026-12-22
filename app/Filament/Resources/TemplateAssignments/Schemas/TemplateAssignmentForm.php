<?php

namespace App\Filament\Resources\TemplateAssignments\Schemas;

use App\Themes\Models\TemplateAssignment;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TemplateAssignmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Assignment Rules')
                ->columns(2)
                ->schema([
                    TextInput::make('name')->required()->maxLength(255),
                    Select::make('location')
                        ->options(TemplateAssignment::LOCATIONS)
                        ->required(),
                    Select::make('scope')
                        ->options(TemplateAssignment::SCOPES)
                        ->default('global')
                        ->required(),
                    TextInput::make('target_id')
                        ->numeric()
                        ->nullable()
                        ->helperText('Optional specific Page/Post ID for exact targeting.'),
                    TextInput::make('slug_pattern')
                        ->nullable()
                        ->maxLength(255)
                        ->helperText('Optional wildcard slug pattern (e.g. landing-*).'),
                    TextInput::make('priority')
                        ->numeric()
                        ->default(0),
                    Toggle::make('is_active')
                        ->default(true),
                ]),
            Section::make('Region Blocks')
                ->columnSpanFull()
                ->schema([
                    Builder::make('document.blocks')
                        ->label('Blocks')
                        ->blocks([
                            Block::make('text')
                                ->label('Text / Announcement')
                                ->schema([
                                    TextInput::make('heading')->maxLength(255),
                                    Textarea::make('body')->rows(3)->required(),
                                ]),
                            Block::make('cta')
                                ->label('Call to Action')
                                ->schema([
                                    TextInput::make('heading')->required()->maxLength(255),
                                    TextInput::make('button_label')->required()->maxLength(80),
                                    TextInput::make('button_url')->required()->maxLength(255),
                                ]),
                        ])
                        ->collapsible(),
                ]),
        ]);
    }
}
