<?php

namespace App\Filament\Resources\Warehouses\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class StockLevelsRelationManager extends RelationManager
{
    protected static string $relationship = 'stockLevels';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('warehouse.relations.stock_levels');
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['variant.product']))
            ->columns([
                TextColumn::make('variant.sku')
                    ->label('SKU')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('variant.product.name')
                    ->label(__('product.fields.name'))
                    ->searchable()
                    ->wrap(),
                TextColumn::make('on_hand')
                    ->label(__('stock_level.fields.on_hand'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('reserved')
                    ->label(__('stock_level.fields.reserved'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('damaged')
                    ->label(__('stock_level.fields.damaged'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('available')
                    ->label(__('stock_level.fields.available'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('last_counted_at')
                    ->label(__('stock_level.fields.last_counted_at'))
                    ->dateTime()
                    ->placeholder(__('common.never'))
                    ->sortable(),
            ])
            ->defaultSort('variant.sku');
    }
}
