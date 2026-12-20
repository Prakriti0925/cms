<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Content\Models\Page;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Page Details')
                ->columns(2)
                ->schema([
                    TextInput::make('title')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('slug')
                        ->maxLength(255)
                        ->helperText('Leave blank to auto-generate a unique slug.'),
                    Select::make('status')
                        ->options([
                            Page::STATUS_DRAFT => 'Draft',
                            Page::STATUS_SCHEDULED => 'Scheduled',
                            Page::STATUS_PUBLISHED => 'Published',
                            Page::STATUS_ARCHIVED => 'Archived',
                        ])
                        ->default(Page::STATUS_DRAFT)
                        ->required(),
                    DateTimePicker::make('published_at')
                        ->label('Publish At'),
                ]),

            Section::make('Page Builder')
                ->schema([
                    Builder::make('document.blocks')
                        ->label('Blocks')
                        ->blocks([
                            Block::make('hero')
                                ->label('Hero')
                                ->schema([
                                    TextInput::make('eyebrow')->maxLength(120),
                                    TextInput::make('heading')->required()->maxLength(255),
                                    Textarea::make('subheading')->rows(2),
                                    TextInput::make('cta_label')->maxLength(80),
                                    TextInput::make('cta_url')->maxLength(255),
                                ]),
                            Block::make('text')
                                ->label('Text')
                                ->schema([
                                    TextInput::make('heading')->maxLength(255),
                                    Textarea::make('body')->rows(5)->required(),
                                ]),
                            Block::make('cta')
                                ->label('Call to Action')
                                ->schema([
                                    TextInput::make('heading')->required()->maxLength(255),
                                    Textarea::make('description')->rows(2),
                                    TextInput::make('button_label')->required()->maxLength(80),
                                    TextInput::make('button_url')->required()->maxLength(255),
                                ]),
                        ])
                        ->collapsible(),
                ]),

            Section::make('SEO')
                ->columns(1)
                ->collapsed()
                ->schema([
                    TextInput::make('meta_title')->maxLength(255),
                    Textarea::make('meta_description')->rows(3)->maxLength(500),
                ]),
        ]);
    }
}
