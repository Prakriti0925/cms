<?php

namespace App\Filament\Resources\BlockPresets\Schemas;

use App\Filament\Resources\Pages\Schemas\PageForm;
use App\PageBuilder\BlockRegistry;
use App\PageBuilder\Models\BlockPreset;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class BlockPresetForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Preset Details')
                ->columns(2)
                ->schema([
                    TextInput::make('name')->required()->maxLength(255),
                    TextInput::make('slug')->maxLength(120)->helperText('Auto-generated if left blank.'),
                    Select::make('block_type')
                        ->options(fn (): array => collect(app(BlockRegistry::class)->all())
                            ->mapWithKeys(fn ($def): array => [$def->type() => $def->label().' ('.$def->category().')'])
                            ->all())
                        ->searchable()
                        ->live()
                        ->required(),
                    Select::make('sync_mode')
                        ->options([
                            BlockPreset::SYNC_LINKED => 'Linked (updates globally)',
                            BlockPreset::SYNC_DETACHED => 'Detached (snapshot)',
                        ])
                        ->default(BlockPreset::SYNC_DETACHED)
                        ->required(),
                ]),
            Section::make('Preset Data')
                ->schema(fn (Get $get): array => self::fieldsForBlockType((string) $get('block_type'))),
        ]);
    }

    /**
     * @return array<int, \Filament\Schemas\Components\Component>
     */
    private static function fieldsForBlockType(string $blockType): array
    {
        $definition = $blockType !== '' ? app(BlockRegistry::class)->get($blockType) : null;
        $inspectorFields = $definition?->inspectorFields() ?? [];

        if ($inspectorFields === []) {
            return [
                KeyValue::make('data')
                    ->label('Block Properties')
                    ->columnSpanFull(),
            ];
        }

        $components = [];
        foreach ($inspectorFields as $field) {
            $name = 'data.'.$field['name'];
            $label = (string) ($field['label'] ?? $field['name']);
            $type = (string) ($field['type'] ?? 'text');

            $components[] = match ($type) {
                'textarea' => Textarea::make($name)->label($label)->rows(3),
                'richtext' => RichEditor::make($name)->label($label),
                'select' => Select::make($name)->label($label)->options(is_array($field['options'] ?? null) ? $field['options'] : []),
                'toggle' => Toggle::make($name)->label($label),
                'number' => TextInput::make($name)->label($label)->numeric(),
                'url' => TextInput::make($name)->label($label)->rules([PageForm::safeUrlRule()]),
                'repeater' => Repeater::make($name)->label($label)->schema([
                    TextInput::make('label')->label('Label'),
                    TextInput::make('url')->label('URL')->rules([PageForm::safeUrlRule()]),
                ])->columns(2),
                default => TextInput::make($name)->label($label)->placeholder((string) ($field['placeholder'] ?? '')),
            };
        }

        return $components;
    }
}
