<?php

namespace App\Filament\Resources\Branches\RelationManagers;

use App\Filament\Resources\Registers\RegisterResource;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class RegistersRelationManager extends RelationManager
{
    protected static string $relationship = 'registers';

    protected static ?string $relatedResource = RegisterResource::class;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('branch.relations.registers');
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['warehouse', 'openShift']))
            ->columns([
                TextColumn::make('name')
                    ->label(__('register.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('warehouse.name')
                    ->label(__('register.fields.warehouse'))
                    ->searchable(),
                TextColumn::make('openShift.status')
                    ->label(__('register.fields.open_shift'))
                    ->badge()
                    ->placeholder(__('common.none')),
                IconColumn::make('is_active')
                    ->label(__('register.fields.is_active'))
                    ->boolean(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->defaultSort('name');
    }
}
