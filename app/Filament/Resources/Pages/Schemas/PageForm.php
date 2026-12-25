<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Content\Models\Page;
use App\PageBuilder\DocumentSchema;
use Closure;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Page Details')
                ->columnSpanFull()
                ->columns(4)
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

            Section::make()
                ->hiddenOn('create')
                ->columnSpanFull()
                ->schema([
                    Hidden::make('document.schema_version')
                        ->default(DocumentSchema::CURRENT_VERSION)
                        ->dehydrated(true),

                    View::make('filament.components.embedded-visual-builder'),
                ]),

            Section::make('SEO')
                ->hiddenOn(['create', 'edit'])
                ->columns(1)
                ->collapsed()
                ->schema([
                    TextInput::make('meta_title')->maxLength(255),
                    Textarea::make('meta_description')->rows(3)->maxLength(500),
                ]),
        ]);
    }

    public static function safeUrlRule(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || trim($value) === '') {
                return;
            }

            $cleaned = trim(preg_replace('/[\x00-\x1F\x7F]+/', '', $value) ?? '');
            $lower = strtolower($cleaned);

            foreach (['javascript:', 'data:', 'vbscript:', 'file:'] as $unsafe) {
                if (str_starts_with($lower, $unsafe)) {
                    $fail('The URL contains an unsafe scheme.');
                }
            }
        };
    }
}