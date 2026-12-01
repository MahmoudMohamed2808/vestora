<?php

namespace App\Filament\Resources\Users\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class CashierShiftsRelationManager extends RelationManager
{
    protected static string $relationship = 'shifts';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('user.relations.shifts');
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('register'))
            ->columns([
                TextColumn::make('register.name')
                    ->label(__('register.fields.name'))
                    ->searchable(),
                TextColumn::make('status')
                    ->label(__('common.open_closed.open'))
                    ->badge(),
                TextColumn::make('opening_cash')
                    ->label(__('shift.fields.opening_cash'))
                    ->money('EGP')
                    ->sortable(),
                TextColumn::make('expected_cash')
                    ->label(__('shift.fields.expected_cash'))
                    ->money('EGP')
                    ->sortable(),
                TextColumn::make('counted_cash')
                    ->label(__('shift.fields.counted_cash'))
                    ->money('EGP')
                    ->sortable(),
                TextColumn::make('difference')
                    ->label(__('shift.fields.difference'))
                    ->money('EGP')
                    ->sortable(),
                TextColumn::make('opened_at')
                    ->label(__('shift.fields.opened_at'))
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('closed_at')
                    ->label(__('shift.fields.closed_at'))
                    ->dateTime()
                    ->placeholder(__('common.not_set'))
                    ->sortable(),
            ])
            ->defaultSort('opened_at', 'desc');
    }
}
