<?php

namespace App\Filament\Resources\Users\Tables;

use App\Filament\Support\BranchOptions;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Core\OrganizationService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Role;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['branch', 'defaultWarehouse', 'roles']))
            ->columns([
                TextColumn::make('name')
                    ->label(__('user.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label(__('user.fields.email'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('roles.name')
                    ->label(__('user.fields.roles'))
                    ->badge()
                    ->placeholder(__('common.none')),
                TextColumn::make('branch.name')
                    ->label(__('user.fields.branch'))
                    ->placeholder(__('common.not_set'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('defaultWarehouse.name')
                    ->label(__('user.fields.default_warehouse'))
                    ->placeholder(__('common.not_set'))
                    ->toggleable(),
                IconColumn::make('is_active')
                    ->label(__('user.fields.is_active'))
                    ->boolean()
                    ->sortable(),
                TextColumn::make('last_login_at')
                    ->label(__('user.fields.last_login_at'))
                    ->dateTime()
                    ->placeholder(__('common.never'))
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label(__('user.fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('branch_id')
                    ->label(__('user.filters.branch'))
                    ->options(fn (): array => BranchOptions::options())
                    ->searchable(),
                SelectFilter::make('role')
                    ->label(__('user.filters.role'))
                    ->options(fn (): array => Role::query()->orderBy('name')->pluck('name', 'name')->all())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        filled($data['value'] ?? null),
                        fn (Builder $query): Builder => $query->whereHas(
                            'roles',
                            fn (Builder $query): Builder => $query->where('name', $data['value']),
                        ),
                    )),
                TernaryFilter::make('is_active')
                    ->label(__('user.filters.active'))
                    ->trueLabel(__('common.yes'))
                    ->falseLabel(__('common.no')),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('reset_password')
                    ->label(__('user.actions.reset_password'))
                    ->icon(Heroicon::OutlinedKey)
                    ->requiresConfirmation()
                    ->visible(fn (User $record): bool => auth()->user()?->can('update', $record) ?? false)
                    ->action(function (User $record): void {
                        app(OrganizationService::class)->sendPasswordResetLink($record, auth()->user());

                        Notification::make()
                            ->success()
                            ->title(__('user.notifications.reset_link_sent'))
                            ->send();
                    }),
                Action::make('send_verification')
                    ->label(__('user.actions.send_verification'))
                    ->icon(Heroicon::OutlinedEnvelope)
                    ->requiresConfirmation()
                    ->visible(fn (User $record): bool => auth()->user()?->can('update', $record) ?? false)
                    ->action(function (User $record): void {
                        app(OrganizationService::class)->sendEmailVerification($record, auth()->user());

                        Notification::make()
                            ->success()
                            ->title(__('user.notifications.verification_sent'))
                            ->send();
                    }),
                Action::make('reset_two_factor')
                    ->label(__('user.actions.reset_two_factor'))
                    ->icon(Heroicon::OutlinedLockClosed)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (User $record): bool => auth()->user()?->can('update', $record) ?? false)
                    ->action(function (User $record): void {
                        app(OrganizationService::class)->resetTwoFactor($record, auth()->user());

                        Notification::make()
                            ->success()
                            ->title(__('user.notifications.two_factor_reset'))
                            ->send();
                    }),
                Action::make('toggle_active')
                    ->label(fn (User $record): string => $record->is_active
                        ? __('user.actions.deactivate')
                        : __('user.actions.activate'))
                    ->icon(fn (User $record): Heroicon => $record->is_active
                        ? Heroicon::OutlinedXCircle
                        : Heroicon::OutlinedCheckCircle)
                    ->color(fn (User $record): string => $record->is_active ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->visible(fn (User $record): bool => auth()->user()?->can('update', $record) ?? false)
                    ->action(function (User $record): void {
                        app(OrganizationService::class)->setUserActive(
                            $record,
                            ! $record->is_active,
                            auth()->user(),
                        );

                        Notification::make()
                            ->success()
                            ->title($record->is_active
                                ? __('user.notifications.activated')
                                : __('user.notifications.deactivated'))
                            ->send();
                    }),
                Action::make('assign_branch')
                    ->label(__('user.actions.assign_branch'))
                    ->icon(Heroicon::OutlinedBuildingStorefront)
                    ->fillForm(fn (User $record): array => [
                        'branch_id' => $record->branch_id,
                        'default_warehouse_id' => $record->default_warehouse_id,
                    ])
                    ->schema([
                        Select::make('branch_id')
                            ->label(__('user.fields.branch'))
                            ->options(fn (): array => BranchOptions::options())
                            ->placeholder(__('common.not_set'))
                            ->live()
                            ->searchable(),
                        Select::make('default_warehouse_id')
                            ->label(__('user.fields.default_warehouse'))
                            ->options(function (Get $get): array {
                                $user = auth()->user();

                                return Warehouse::query()
                                    ->when($user instanceof User, fn (Builder $query): Builder => $query->forUser($user))
                                    ->when($get('branch_id'), fn (Builder $query, $branchId): Builder => $query->where('branch_id', $branchId))
                                    ->orderBy('name')
                                    ->pluck('name', 'id')
                                    ->all();
                            })
                            ->placeholder(__('common.not_set'))
                            ->searchable(),
                    ])
                    ->visible(fn (User $record): bool => auth()->user()?->can('update', $record) ?? false)
                    ->action(function (User $record, array $data): void {
                        app(OrganizationService::class)->assignUserBranch(
                            $record,
                            filled($data['branch_id'] ?? null)
                                ? \App\Models\Branch::query()->find($data['branch_id'])
                                : null,
                            filled($data['default_warehouse_id'] ?? null)
                                ? Warehouse::query()->find($data['default_warehouse_id'])
                                : null,
                            auth()->user(),
                        );

                        Notification::make()
                            ->success()
                            ->title(__('user.notifications.branch_assigned'))
                            ->send();
                    }),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('name');
    }
}
