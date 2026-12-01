<?php

namespace App\Filament\Resources\Branches\Tables;

use App\Models\Branch;
use App\Services\Core\OrganizationService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class BranchesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount(['warehouses', 'registers', 'users']))
            ->columns([
                TextColumn::make('name')
                    ->label(__('branch.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('code')
                    ->label(__('branch.fields.code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('phone')
                    ->label(__('branch.fields.phone'))
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('city')
                    ->label(__('branch.fields.city'))
                    ->searchable()
                    ->toggleable(),
                IconColumn::make('is_active')
                    ->label(__('branch.fields.is_active'))
                    ->boolean()
                    ->sortable(),
                IconColumn::make('is_online_fulfillment')
                    ->label(__('branch.fields.is_online_fulfillment'))
                    ->boolean()
                    ->sortable(),
                TextColumn::make('warehouses_count')
                    ->label(__('branch.fields.warehouses_count'))
                    ->numeric()
                    ->toggleable(),
                TextColumn::make('registers_count')
                    ->label(__('branch.fields.registers_count'))
                    ->numeric()
                    ->toggleable(),
                TextColumn::make('users_count')
                    ->label(__('branch.fields.users_count'))
                    ->numeric()
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label(__('branch.fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label(__('branch.filters.active'))
                    ->trueLabel(__('common.yes'))
                    ->falseLabel(__('common.no')),
                TernaryFilter::make('is_online_fulfillment')
                    ->label(__('branch.filters.online_fulfillment'))
                    ->trueLabel(__('common.yes'))
                    ->falseLabel(__('common.no')),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()
                    ->visible(fn (Branch $record): bool => ! $record->trashed()),
                Action::make('toggle_active')
                    ->label(fn (Branch $record): string => $record->is_active
                        ? __('branch.actions.deactivate')
                        : __('branch.actions.activate'))
                    ->icon(fn (Branch $record): Heroicon => $record->is_active
                        ? Heroicon::OutlinedXCircle
                        : Heroicon::OutlinedCheckCircle)
                    ->color(fn (Branch $record): string => $record->is_active ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->modalHeading(fn (Branch $record): string => $record->is_active
                        ? __('branch.actions.deactivate')
                        : __('branch.actions.activate'))
                    ->visible(fn (Branch $record): bool => auth()->user()?->can('update', $record) ?? false)
                    ->action(function (Branch $record): void {
                        app(OrganizationService::class)->setBranchActive(
                            $record,
                            ! $record->is_active,
                            auth()->user(),
                        );

                        Notification::make()
                            ->success()
                            ->title($record->is_active
                                ? __('branch.notifications.activated')
                                : __('branch.notifications.deactivated'))
                            ->send();
                    }),
                Action::make('toggle_online_fulfillment')
                    ->label(fn (Branch $record): string => $record->is_online_fulfillment
                        ? __('branch.actions.disable_online_fulfillment')
                        : __('branch.actions.enable_online_fulfillment'))
                    ->icon(Heroicon::OutlinedTruck)
                    ->requiresConfirmation()
                    ->visible(fn (Branch $record): bool => auth()->user()?->can('update', $record) ?? false)
                    ->action(function (Branch $record): void {
                        app(OrganizationService::class)->setBranchOnlineFulfillment(
                            $record,
                            ! $record->is_online_fulfillment,
                            auth()->user(),
                        );

                        Notification::make()
                            ->success()
                            ->title($record->is_online_fulfillment
                                ? __('branch.notifications.online_enabled')
                                : __('branch.notifications.online_disabled'))
                            ->send();
                    }),
                RestoreAction::make(),
                DeleteAction::make()
                    ->visible(fn (Branch $record): bool => ! $record->trashed()),
                ForceDeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('name');
    }
}
