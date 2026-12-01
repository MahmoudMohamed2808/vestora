<?php

namespace App\Filament\Resources\Branches\RelationManagers;

use App\Filament\Resources\Warehouses\WarehouseResource;
use App\Models\Warehouse;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class WarehousesRelationManager extends RelationManager
{
    protected static string $relationship = 'warehouses';

    protected static ?string $relatedResource = WarehouseResource::class;

    protected static ?string $title = null;

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return __('branch.relations.warehouses');
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('stockLevels'))
            ->columns([
                TextColumn::make('name')
                    ->label(__('warehouse.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('code')
                    ->label(__('warehouse.fields.code'))
                    ->searchable(),
                TextColumn::make('type')
                    ->label(__('warehouse.fields.type'))
                    ->badge()
                    ->formatStateUsing(fn ($state): string => __('warehouse.types.'.$state->value)),
                IconColumn::make('is_sellable')
                    ->label(__('warehouse.fields.is_sellable'))
                    ->boolean(),
                IconColumn::make('is_active')
                    ->label(__('warehouse.fields.is_active'))
                    ->boolean(),
                TextColumn::make('stock_levels_count')
                    ->label(__('warehouse.fields.stock_levels_count'))
                    ->numeric(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->defaultSort('name');
    }
}
