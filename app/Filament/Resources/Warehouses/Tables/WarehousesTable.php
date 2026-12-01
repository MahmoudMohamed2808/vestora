<?php

namespace App\Filament\Resources\Warehouses\Tables;

use App\Enums\WarehouseType;
use App\Filament\Support\BranchOptions;
use App\Models\Warehouse;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WarehousesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('branch')->withCount('stockLevels'))
            ->columns([
                TextColumn::make('name')
                    ->label(__('warehouse.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('code')
                    ->label(__('warehouse.fields.code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('branch.name')
                    ->label(__('warehouse.fields.branch'))
                    ->placeholder(__('common.not_set'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label(__('warehouse.fields.type'))
                    ->badge()
                    ->formatStateUsing(fn (WarehouseType $state): string => __('warehouse.types.'.$state->value))
                    ->sortable(),
                IconColumn::make('is_sellable')
                    ->label(__('warehouse.fields.is_sellable'))
                    ->boolean()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label(__('warehouse.fields.is_active'))
                    ->boolean()
                    ->sortable(),
                TextColumn::make('stock_levels_count')
                    ->label(__('warehouse.fields.stock_levels_count'))
                    ->numeric()
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label(__('warehouse.fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('branch_id')
                    ->label(__('warehouse.filters.branch'))
                    ->options(fn (): array => BranchOptions::options())
                    ->searchable(),
                SelectFilter::make('type')
                    ->label(__('warehouse.filters.type'))
                    ->options(collect(WarehouseType::cases())
                        ->mapWithKeys(fn (WarehouseType $type): array => [$type->value => __('warehouse.types.'.$type->value)])
                        ->all()),
                TernaryFilter::make('is_active')
                    ->label(__('warehouse.filters.active'))
                    ->trueLabel(__('common.yes'))
                    ->falseLabel(__('common.no')),
                TernaryFilter::make('is_sellable')
                    ->label(__('warehouse.filters.sellable'))
                    ->trueLabel(__('common.yes'))
                    ->falseLabel(__('common.no')),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()
                    ->visible(fn (Warehouse $record): bool => ! $record->trashed()),
                Action::make('toggle_active')
                    ->label(fn (Warehouse $record): string => $record->is_active
                        ? __('warehouse.actions.deactivate')
                        : __('warehouse.actions.activate'))
                    ->icon(fn (Warehouse $record): Heroicon => $record->is_active
                        ? Heroicon::OutlinedXCircle
                        : Heroicon::OutlinedCheckCircle)
                    ->color(fn (Warehouse $record): string => $record->is_active ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->visible(fn (Warehouse $record): bool => auth()->user()?->can('update', $record) ?? false)
                    ->action(function (Warehouse $record): void {
                        app(OrganizationService::class)->setWarehouseActive(
                            $record,
                            ! $record->is_active,
                            auth()->user(),
                        );

                        Notification::make()
                            ->success()
                            ->title($record->is_active
                                ? __('warehouse.notifications.activated')
                                : __('warehouse.notifications.deactivated'))
                            ->send();
                    }),
                Action::make('toggle_sellable')
                    ->label(fn (Warehouse $record): string => $record->is_sellable
                        ? __('warehouse.actions.disable_sellable')
                        : __('warehouse.actions.enable_sellable'))
                    ->icon(Heroicon::OutlinedShoppingCart)
                    ->requiresConfirmation()
                    ->visible(fn (Warehouse $record): bool => auth()->user()?->can('update', $record) ?? false)
                    ->action(function (Warehouse $record): void {
                        app(OrganizationService::class)->setWarehouseSellable(
                            $record,
                            ! $record->is_sellable,
                            auth()->user(),
                        );

                        Notification::make()
                            ->success()
                            ->title($record->is_sellable
                                ? __('warehouse.notifications.sellable_enabled')
                                : __('warehouse.notifications.sellable_disabled'))
                            ->send();
                    }),
                Action::make('export_stock')
                    ->label(__('warehouse.actions.export_stock'))
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->visible(fn (Warehouse $record): bool => auth()->user()?->can('view', $record) ?? false)
                    ->action(function (Warehouse $record): StreamedResponse {
                        $rows = app(OrganizationService::class)->warehouseStockRows($record);

                        return response()->streamDownload(function () use ($rows): void {
                            $handle = fopen('php://output', 'w');

                            fputcsv($handle, ['SKU', 'Product', 'On hand', 'Reserved', 'Damaged', 'Available']);

                            foreach ($rows as $row) {
                                fputcsv($handle, [
                                    $row['sku'],
                                    $row['product'],
                                    $row['on_hand'],
                                    $row['reserved'],
                                    $row['damaged'],
                                    $row['available'],
                                ]);
                            }

                            fclose($handle);
                        }, 'warehouse-'.$record->code.'-stock.csv');
                    }),
                RestoreAction::make(),
                DeleteAction::make()
                    ->visible(fn (Warehouse $record): bool => ! $record->trashed()),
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
