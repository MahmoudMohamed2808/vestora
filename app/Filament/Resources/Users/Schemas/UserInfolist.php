<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('user.sections.identity'))
                    ->columns(2)
                    ->schema([
                        TextEntry::make('name')
                            ->label(__('user.fields.name')),
                        TextEntry::make('email')
                            ->label(__('user.fields.email')),
                        TextEntry::make('phone')
                            ->label(__('user.fields.phone'))
                            ->placeholder(__('common.not_set')),
                        IconEntry::make('is_active')
                            ->label(__('user.fields.is_active'))
                            ->boolean(),
                    ]),
                Section::make(__('user.sections.access'))
                    ->columns(2)
                    ->schema([
                        TextEntry::make('branch.name')
                            ->label(__('user.fields.branch'))
                            ->placeholder(__('common.not_set')),
                        TextEntry::make('defaultWarehouse.name')
                            ->label(__('user.fields.default_warehouse'))
                            ->placeholder(__('common.not_set')),
                        TextEntry::make('roles.name')
                            ->label(__('user.fields.roles'))
                            ->badge()
                            ->placeholder(__('common.none')),
                        TextEntry::make('last_login_at')
                            ->label(__('user.fields.last_login_at'))
                            ->dateTime()
                            ->placeholder(__('common.never')),
                    ]),
                Section::make(__('user.sections.security'))
                    ->columns(2)
                    ->schema([
                        TextEntry::make('email_verified_at')
                            ->label(__('user.fields.email_verified_at'))
                            ->dateTime()
                            ->placeholder(__('common.not_set')),
                        TextEntry::make('two_factor_confirmed_at')
                            ->label(__('user.fields.two_factor_confirmed_at'))
                            ->dateTime()
                            ->placeholder(__('common.not_set')),
                        TextEntry::make('created_at')
                            ->label(__('user.fields.created_at'))
                            ->dateTime()
                            ->placeholder(__('common.not_set')),
                        TextEntry::make('updated_at')
                            ->label(__('user.fields.updated_at'))
                            ->dateTime()
                            ->placeholder(__('common.not_set')),
                    ]),
            ]);
    }
}
