<?php

namespace App\Filament\Resources\Pages\Tables;

use App\Content\Models\Page;
use App\Content\Services\PageDuplicator;
use App\Filament\Resources\Pages\PageResource;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class PagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->searchable()->sortable(),
                TextColumn::make('slug')->searchable(),
                TextColumn::make('status')->badge()->sortable(),
                TextColumn::make('published_at')->dateTime()->sortable(),
                TextColumn::make('updated_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordUrl(fn (Page $record): string => route('builder.studio', ['page' => $record->id]))
            ->recordActions([
                EditAction::make()
                    ->url(fn (Page $record): string => route('builder.studio', ['page' => $record->id])),
                Action::make('duplicate')
                    ->label('Duplicate')
                    ->icon('heroicon-o-document-duplicate')
                    ->visible(fn (): bool => PageResource::canCreate())
                    ->form(fn (Page $record): array => [
                        TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->default($record->title.' (Copy)'),
                        TextInput::make('slug')
                            ->maxLength(255)
                            ->default(Str::slug($record->slug.'-copy')),
                        Select::make('status')
                            ->options(['draft' => 'Draft', 'published' => 'Published'])
                            ->default('draft')
                            ->required(),
                    ])
                    ->action(function (Page $record, array $data): void {
                        $duplicate = app(PageDuplicator::class)->duplicate(
                            source: $record,
                            title: (string) ($data['title'] ?? ''),
                            slug: isset($data['slug']) ? (string) $data['slug'] : null,
                            status: (string) ($data['status'] ?? 'draft'),
                            actor: auth()->user(),
                        );

                        Notification::make()
                            ->title("Duplicated \"{$duplicate->title}\" (/{$duplicate->slug})")
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
