<?php

namespace App\Filament\Resources\Warehouses\Schemas;

use App\Models\Warehouse;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class WarehouseInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('warehouse.sections.identity'))
                    ->columns(2)
                    ->schema([
                        TextEntry::make('name')
                            ->label(__('warehouse.fields.name')),
                        TextEntry::make('code')
                            ->label(__('warehouse.fields.code')),
                        TextEntry::make('branch.name')
                            ->label(__('warehouse.fields.branch'))
                            ->placeholder(__('common.not_set')),
                        TextEntry::make('type')
                            ->label(__('warehouse.fields.type'))
                            ->badge()
                            ->formatStateUsing(fn ($state): string => __('warehouse.types.'.$state->value)),
                        TextEntry::make('stock_levels_count')
                            ->label(__('warehouse.fields.stock_levels_count'))
                            ->state(fn (Warehouse $record): int => $record->stockLevels()->count()),
                    ]),
                Section::make(__('warehouse.sections.settings'))
                    ->columns(2)
                    ->schema([
                        IconEntry::make('is_sellable')
                            ->label(__('warehouse.fields.is_sellable'))
                            ->boolean(),
                        IconEntry::make('is_active')
                            ->label(__('warehouse.fields.is_active'))
                            ->boolean(),
                        TextEntry::make('created_at')
                            ->label(__('warehouse.fields.created_at'))
                            ->dateTime()
                            ->placeholder(__('common.not_set')),
                        TextEntry::make('updated_at')
                            ->label(__('warehouse.fields.updated_at'))
                            ->dateTime()
                            ->placeholder(__('common.not_set')),
                        TextEntry::make('deleted_at')
                            ->label(__('warehouse.fields.deleted_at'))
                            ->dateTime()
                            ->visible(fn (Warehouse $record): bool => $record->trashed()),
                    ]),
            ]);
    }
}
