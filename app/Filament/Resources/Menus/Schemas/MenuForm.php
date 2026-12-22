<?php

namespace App\Filament\Resources\Menus\Schemas;

use App\Content\Models\Menu;
use App\Content\Models\Page;
use App\Content\Models\Post;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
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
                ->live()
                ->helperText('Assign to "Primary Header" to show in the top navbar, or "Footer" to show in the site footer.')
                ->nullable(),
            Select::make('variant')
                ->label('Display Variant')
                ->options(fn (Get $get): array => $get('location') === 'footer'
                    ? Menu::FOOTER_VARIANTS
                    : Menu::PRIMARY_VARIANTS)
                ->default(fn (Get $get): string => $get('location') === 'footer' ? 'inline_bar' : 'inline')
                ->helperText('Controls how this menu renders in the active theme.'),
            Repeater::make('items')
                ->label('Menu Items')
                ->schema([
                    ...self::itemFields(),
                    Repeater::make('children')
                        ->label('Dropdown / Column Sub-Items')
                        ->schema(self::itemFields())
                        ->columns(2)
                        ->collapsible()
                        ->reorderable()
                        ->defaultItems(0)
                        ->columnSpanFull(),
                ])
                ->columns(2)
                ->collapsible()
                ->reorderable()
                ->columnSpanFull(),
        ]);
    }

    /**
     * @return array<int, \Filament\Schemas\Components\Component>
     */
    private static function itemFields(): array
    {
        return [
            TextInput::make('label')
                ->required()
                ->maxLength(120),
            Select::make('source')
                ->options([
                    'custom' => 'Custom URL',
                    'page' => 'Page',
                    'post' => 'Post',
                ])
                ->default('custom')
                ->live()
                ->required(),
            Select::make('target_id')
                ->label('Target')
                ->options(fn (Get $get): array => match ($get('source')) {
                    'page' => Page::query()->orderBy('title')->pluck('title', 'id')->all(),
                    'post' => Post::query()->orderBy('title')->pluck('title', 'id')->all(),
                    default => [],
                })
                ->searchable()
                ->visible(fn (Get $get): bool => in_array($get('source'), ['page', 'post'], true))
                ->required(fn (Get $get): bool => in_array($get('source'), ['page', 'post'], true)),
            TextInput::make('url')
                ->label('URL')
                ->maxLength(255)
                ->visible(fn (Get $get): bool => ($get('source') ?? 'custom') === 'custom')
                ->required(fn (Get $get): bool => ($get('source') ?? 'custom') === 'custom'),
            Toggle::make('open_in_new_tab')
                ->label('Open in new tab')
                ->default(false),
        ];
    }
}
