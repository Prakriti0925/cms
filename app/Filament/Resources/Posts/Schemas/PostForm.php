<?php

namespace App\Filament\Resources\Posts\Schemas;

use App\Content\Models\Post;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Post Details')
                ->columns(2)
                ->schema([
                    TextInput::make('title')->required()->maxLength(255),
                    TextInput::make('slug')->maxLength(255),
                    Select::make('category_id')
                        ->relationship('category', 'name')
                        ->searchable()
                        ->preload(),
                    Select::make('tags')
                        ->relationship('tags', 'name')
                        ->multiple()
                        ->searchable()
                        ->preload(),
                    Select::make('status')
                        ->options([
                            Post::STATUS_DRAFT => 'Draft',
                            Post::STATUS_SCHEDULED => 'Scheduled',
                            Post::STATUS_PUBLISHED => 'Published',
                            Post::STATUS_ARCHIVED => 'Archived',
                        ])
                        ->default(Post::STATUS_DRAFT)
                        ->required(),
                    DateTimePicker::make('published_at')->label('Publish At'),
                ]),

            Section::make('Content')
                ->schema([
                    Textarea::make('excerpt')->rows(2),
                    RichEditor::make('body')->columnSpanFull(),
                ]),

            Section::make('SEO')
                ->collapsed()
                ->schema([
                    TextInput::make('meta_title')->maxLength(255),
                    Textarea::make('meta_description')->rows(3)->maxLength(500),
                ]),
        ]);
    }
}
