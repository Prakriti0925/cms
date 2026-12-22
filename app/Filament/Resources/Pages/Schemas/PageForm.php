<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Content\Models\Page;
use App\Filament\Pages\VisualPageBuilder;
use App\PageBuilder\BlockStyleHelper;
use App\PageBuilder\DocumentSchema;
use App\PageBuilder\Models\BlockPreset;
use Closure;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Page Details')
                ->columnSpanfull()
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

            Section::make('Page Builder')
                ->description('Visual 3-pane builder with live canvas sync, or toggle the Schema Builder fallback.')
                ->columnSpanFull()
                ->schema([
                    Hidden::make('document.schema_version')
                        ->default(DocumentSchema::CURRENT_VERSION)
                        ->dehydrated(true),

                    Toggle::make('use_schema_builder_fallback')
                        ->label('Use Classic Block Form')
                        ->live()
                        ->dehydrated(false)
                        ->default(false),

                    View::make('filament.components.embedded-visual-builder')
                        ->visible(fn (Get $get): bool => ! (bool) $get('use_schema_builder_fallback')),

                    Builder::make('document.blocks')
                        ->label('Blocks')
                        ->visible(fn (Get $get): bool => (bool) $get('use_schema_builder_fallback'))
                        ->blocks([
                            Block::make('hero')
                                ->label('Hero Section')
                                ->schema([
                                    TextInput::make('eyebrow')->maxLength(120),
                                    TextInput::make('heading')
                                        ->required()
                                        ->maxLength(255)
                                        ->helperText('Dynamic tags: {{ page.title | "Welcome" }}, {{ site.name }}'),
                                    Textarea::make('subheading')->rows(2),
                                    TextInput::make('cta_label')->maxLength(80),
                                    TextInput::make('cta_url')
                                        ->maxLength(255)
                                        ->rules([self::safeUrlRule()]),
                                    BlockStyleHelper::section(),
                                ]),
                            Block::make('text')
                                ->label('Text / Rich Content')
                                ->schema([
                                    TextInput::make('heading')->maxLength(255),
                                    RichEditor::make('body')
                                        ->required()
                                        ->toolbarButtons([
                                            'bold',
                                            'italic',
                                            'link',
                                            'h2',
                                            'h3',
                                            'bulletList',
                                            'orderedList',
                                            'blockquote',
                                            'undo',
                                            'redo',
                                        ])
                                        ->helperText('Dynamic tags: {{ site.name }}, {{ page.title }}, {{ author.name }}'),
                                    BlockStyleHelper::section(),
                                ]),
                            Block::make('cta')
                                ->label('Call to Action')
                                ->schema([
                                    TextInput::make('heading')->required()->maxLength(255),
                                    Textarea::make('description')->rows(2),
                                    TextInput::make('button_label')->required()->maxLength(80),
                                    TextInput::make('button_url')
                                        ->required()
                                        ->maxLength(255)
                                        ->rules([self::safeUrlRule()]),
                                    BlockStyleHelper::section(),
                                ]),
                            Block::make('form')
                                ->label('Contact / Lead Form')
                                ->schema([
                                    TextInput::make('form_key')
                                        ->default('contact')
                                        ->required()
                                        ->maxLength(120),
                                    TextInput::make('heading')->default('Get in Touch')->maxLength(255),
                                    Textarea::make('description')->rows(2),
                                    TextInput::make('submit_label')->default('Send Message')->maxLength(80),
                                    Repeater::make('fields')
                                        ->label('Custom Form Fields')
                                        ->schema([
                                            TextInput::make('label')->required()->maxLength(80),
                                            TextInput::make('name')->required()->maxLength(64)->distinct(),
                                            Select::make('type')
                                                ->options([
                                                    'text' => 'Text',
                                                    'email' => 'Email',
                                                    'textarea' => 'Textarea',
                                                ])
                                                ->default('text')
                                                ->required(),
                                            Toggle::make('required')->default(true),
                                        ])
                                        ->columns(2)
                                        ->defaultItems(0)
                                        ->collapsible(),
                                    BlockStyleHelper::section(),
                                ]),
                            Block::make('preset')
                                ->label('Reusable Block Preset')
                                ->schema([
                                    Select::make('preset_id')
                                        ->label('Select Saved Preset')
                                        ->searchable()
                                        ->getSearchResultsUsing(fn (string $search): array => BlockPreset::query()
                                            ->where('name', 'like', "%{$search}%")
                                            ->orderBy('name')
                                            ->limit(25)
                                            ->pluck('name', 'id')
                                            ->all())
                                        ->getOptionLabelUsing(fn ($value): ?string => BlockPreset::query()->whereKey($value)->value('name'))
                                        ->required(),
                                    Select::make('sync_mode')
                                        ->label('Sync Mode')
                                        ->options([
                                            BlockPreset::SYNC_LINKED => 'Linked (updates globally when preset changes)',
                                            BlockPreset::SYNC_DETACHED => 'Detached (snapshot saved into this page)',
                                        ])
                                        ->default(BlockPreset::SYNC_LINKED)
                                        ->required(),
                                ]),
                        ])
                        ->collapsible()
                        ->reorderable()
                        ->cloneable(),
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
