<?php

namespace App\Filament\Resources\Registers;

use App\Filament\Resources\Registers\Pages\ManageRegisters;
use App\Filament\Support\BranchOptions;
use App\Models\Register;
use App\Models\User;
use App\Models\Warehouse;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RegisterResource extends Resource
{
    protected static ?string $model = Register::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedComputerDesktop;

    protected static ?int $navigationSort = 20;

    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.organization');
    }

    public static function getModelLabel(): string
    {
        return __('register.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('register.plural');
    }

    public static function getNavigationLabel(): string
    {
        return __('register.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('branch_id')
                    ->label(__('register.fields.branch'))
                    ->options(fn (): array => BranchOptions::options())
                    ->required()
                    ->live()
                    ->searchable(),
                Select::make('warehouse_id')
                    ->label(__('register.fields.warehouse'))
                    ->options(function (Get $get): array {
                        $user = auth()->user();

                        return Warehouse::query()
                            ->when($user instanceof User, fn (Builder $query): Builder => $query->forUser($user))
                            ->when($get('branch_id'), fn (Builder $query, $branchId): Builder => $query->where('branch_id', $branchId))
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all();
                    })
                    ->required()
                    ->searchable(),
                TextInput::make('name')
                    ->label(__('register.fields.name'))
                    ->required()
                    ->maxLength(255),
                Toggle::make('is_active')
                    ->label(__('register.fields.is_active'))
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['branch', 'warehouse', 'openShift']))
            ->columns([
                TextColumn::make('name')
                    ->label(__('register.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('branch.name')
                    ->label(__('register.fields.branch'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('warehouse.name')
                    ->label(__('register.fields.warehouse'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('openShift.status')
                    ->label(__('register.fields.open_shift'))
                    ->badge()
                    ->placeholder(__('common.none')),
                IconColumn::make('is_active')
                    ->label(__('register.fields.is_active'))
                    ->boolean()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label(__('register.fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('branch_id')
                    ->label(__('register.filters.branch'))
                    ->options(fn (): array => BranchOptions::options())
                    ->searchable(),
                TernaryFilter::make('is_active')
                    ->label(__('register.filters.active'))
                    ->trueLabel(__('common.yes'))
                    ->falseLabel(__('common.no')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('name');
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
            'index' => ManageRegisters::route('/'),
        ];
    }
}
