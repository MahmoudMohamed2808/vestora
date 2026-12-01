<?php

namespace App\Filament\Resources\Warehouses\Schemas;

use App\Enums\WarehouseType;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class WarehouseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('warehouse.sections.identity'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label(__('warehouse.fields.name'))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('code')
                            ->label(__('warehouse.fields.code'))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(20),
                        Select::make('branch_id')
                            ->label(__('warehouse.fields.branch'))
                            ->relationship(
                                name: 'branch',
                                titleAttribute: 'name',
                                modifyQueryUsing: function (Builder $query): Builder {
                                    $user = auth()->user();

                                    return $user instanceof User && ! $user->isCompanyWide()
                                        ? $query->whereKey($user->branch_id)
                                        : $query;
                                },
                            )
                            ->placeholder(__('common.not_set'))
                            ->helperText(__('warehouse.fields.branch_helper'))
                            ->searchable()
                            ->preload(),
                        Select::make('type')
                            ->label(__('warehouse.fields.type'))
                            ->options(collect(WarehouseType::cases())
                                ->mapWithKeys(fn (WarehouseType $type): array => [$type->value => __('warehouse.types.'.$type->value)])
                                ->all())
                            ->default(WarehouseType::Branch->value)
                            ->required(),
                    ]),
                Section::make(__('warehouse.sections.settings'))
                    ->columns(2)
                    ->schema([
                        Toggle::make('is_sellable')
                            ->label(__('warehouse.fields.is_sellable'))
                            ->default(true),
                        Toggle::make('is_active')
                            ->label(__('warehouse.fields.is_active'))
                            ->default(true),
                    ]),
            ]);
    }
}
