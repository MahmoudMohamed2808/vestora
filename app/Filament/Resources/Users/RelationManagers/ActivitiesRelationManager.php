<?php

namespace App\Filament\Resources\Users\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ActivitiesRelationManager extends RelationManager
{
    protected static string $relationship = 'activitiesAsCauser';

    protected static bool $shouldSkipAuthorization = true;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('user.relations.activities');
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('description')
                    ->label(__('activity.fields.description'))
                    ->searchable()
                    ->wrap(),
                TextColumn::make('event')
                    ->label(__('activity.fields.event'))
                    ->badge()
                    ->placeholder(__('common.not_set')),
                TextColumn::make('subject_type')
                    ->label(__('activity.fields.subject_type'))
                    ->formatStateUsing(fn (?string $state): string => $state ? class_basename($state) : __('common.not_set')),
                TextColumn::make('created_at')
                    ->label(__('activity.fields.created_at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
