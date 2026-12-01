<?php

namespace App\Filament\Resources\Branches\RelationManagers;

use App\Filament\Resources\Users\UserResource;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class UsersRelationManager extends RelationManager
{
    protected static string $relationship = 'users';

    protected static ?string $relatedResource = UserResource::class;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('branch.relations.users');
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['roles', 'defaultWarehouse']))
            ->columns([
                TextColumn::make('name')
                    ->label(__('user.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label(__('user.fields.email'))
                    ->searchable(),
                TextColumn::make('roles.name')
                    ->label(__('user.fields.roles'))
                    ->badge(),
                TextColumn::make('defaultWarehouse.name')
                    ->label(__('user.fields.default_warehouse'))
                    ->placeholder(__('common.not_set')),
                IconColumn::make('is_active')
                    ->label(__('user.fields.is_active'))
                    ->boolean(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->defaultSort('name');
    }
}
