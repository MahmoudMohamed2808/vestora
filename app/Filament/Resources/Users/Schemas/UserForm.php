<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Filament\Support\BranchOptions;
use App\Models\User;
use App\Models\Warehouse;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('user.sections.identity'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label(__('user.fields.name'))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label(__('user.fields.email'))
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        TextInput::make('phone')
                            ->label(__('user.fields.phone'))
                            ->tel()
                            ->maxLength(30),
                        Toggle::make('is_active')
                            ->label(__('user.fields.is_active'))
                            ->default(true),
                    ]),
                Section::make(__('user.sections.access'))
                    ->columns(2)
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
                        Select::make('roles')
                            ->label(__('user.fields.roles'))
                            ->relationship('roles', 'name')
                            ->multiple()
                            ->preload()
                            ->searchable()
                            ->columnSpanFull(),
                    ]),
                Section::make(__('user.sections.security'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('password')
                            ->label(__('user.fields.password'))
                            ->password()
                            ->revealable()
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->confirmed(),
                        TextInput::make('password_confirmation')
                            ->label(__('user.fields.password_confirmation'))
                            ->password()
                            ->revealable()
                            ->dehydrated(false),
                    ]),
            ]);
    }
}
