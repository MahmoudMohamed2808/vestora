<?php

namespace App\Filament\Resources\DocumentSequences;

use App\Filament\Resources\DocumentSequences\Pages\ManageDocumentSequences;
use App\Filament\Support\BranchOptions;
use App\Models\DocumentSequence;
use App\Models\User;
use App\Services\Core\OrganizationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DocumentSequenceResource extends Resource
{
    protected static ?string $model = DocumentSequence::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHashtag;

    protected static ?int $navigationSort = 50;

    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.settings');
    }

    public static function getModelLabel(): string
    {
        return __('document_sequence.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('document_sequence.plural');
    }

    public static function getNavigationLabel(): string
    {
        return __('document_sequence.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->schema([
                        TextInput::make('document_type')
                            ->label(__('document_sequence.fields.document_type'))
                            ->required()
                            ->maxLength(40),
                        Select::make('branch_id')
                            ->label(__('document_sequence.fields.branch'))
                            ->options(fn (): array => BranchOptions::options())
                            ->placeholder(__('common.not_set'))
                            ->searchable(),
                        TextInput::make('prefix')
                            ->label(__('document_sequence.fields.prefix'))
                            ->required()
                            ->maxLength(10),
                        TextInput::make('year')
                            ->label(__('document_sequence.fields.year'))
                            ->numeric()
                            ->minValue(2000)
                            ->maxValue(2100),
                        TextInput::make('last_number')
                            ->label(__('document_sequence.fields.last_number'))
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->required(),
                        TextInput::make('padding')
                            ->label(__('document_sequence.fields.padding'))
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(12)
                            ->default(6)
                            ->required(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('branch'))
            ->columns([
                TextColumn::make('document_type')
                    ->label(__('document_sequence.fields.document_type'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('branch.name')
                    ->label(__('document_sequence.fields.branch'))
                    ->placeholder(__('common.not_set'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('prefix')
                    ->label(__('document_sequence.fields.prefix'))
                    ->searchable(),
                TextColumn::make('year')
                    ->label(__('document_sequence.fields.year'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('last_number')
                    ->label(__('document_sequence.fields.last_number'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('padding')
                    ->label(__('document_sequence.fields.padding'))
                    ->numeric()
                    ->toggleable(),
                TextColumn::make('next_preview')
                    ->label(__('document_sequence.fields.next_preview'))
                    ->state(fn (DocumentSequence $record): string => $record->prefix.'-'.($record->year ?? now()->year).'-'.str_pad((string) ($record->last_number + 1), $record->padding, '0', STR_PAD_LEFT)),
            ])
            ->filters([
                SelectFilter::make('branch_id')
                    ->label(__('document_sequence.filters.branch'))
                    ->options(fn (): array => BranchOptions::options())
                    ->searchable(),
                SelectFilter::make('document_type')
                    ->label(__('document_sequence.filters.document_type'))
                    ->options(fn (): array => DocumentSequence::query()
                        ->distinct()
                        ->orderBy('document_type')
                        ->pluck('document_type', 'document_type')
                        ->all())
                    ->searchable(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('reset_sequence')
                    ->label(__('document_sequence.actions.reset_sequence'))
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading(__('document_sequence.confirmations.reset_heading'))
                    ->modalDescription(__('document_sequence.confirmations.reset_description'))
                    ->visible(fn (DocumentSequence $record): bool => (auth()->user()?->hasAnyRole(['super-admin', 'admin']) ?? false)
                        && (auth()->user()?->can('update', $record) ?? false))
                    ->action(function (DocumentSequence $record): void {
                        app(OrganizationService::class)->resetDocumentSequence($record, auth()->user());

                        Notification::make()
                            ->success()
                            ->title(__('document_sequence.notifications.reset'))
                            ->send();
                    }),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('document_type');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        $user = auth()->user();

        return $user instanceof User ? $query->forUser($user) : $query;
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageDocumentSequences::route('/'),
        ];
    }
}
