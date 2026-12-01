<?php

namespace App\Filament\Resources\Branches\Schemas;

use App\Models\Branch;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BranchInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('branch.sections.identity'))
                    ->columns(2)
                    ->schema([
                        TextEntry::make('name')
                            ->label(__('branch.fields.name')),
                        TextEntry::make('code')
                            ->label(__('branch.fields.code')),
                        TextEntry::make('warehouses_count')
                            ->label(__('branch.fields.warehouses_count'))
                            ->state(fn (Branch $record): int => $record->warehouses()->count()),
                        TextEntry::make('registers_count')
                            ->label(__('branch.fields.registers_count'))
                            ->state(fn (Branch $record): int => $record->registers()->count()),
                        TextEntry::make('users_count')
                            ->label(__('branch.fields.users_count'))
                            ->state(fn (Branch $record): int => $record->users()->count()),
                    ]),
                Section::make(__('branch.sections.contact'))
                    ->columns(2)
                    ->schema([
                        TextEntry::make('phone')
                            ->label(__('branch.fields.phone'))
                            ->placeholder(__('common.not_set')),
                        TextEntry::make('city')
                            ->label(__('branch.fields.city'))
                            ->placeholder(__('common.not_set')),
                        TextEntry::make('address')
                            ->label(__('branch.fields.address'))
                            ->placeholder(__('common.not_set'))
                            ->columnSpanFull(),
                    ]),
                Section::make(__('branch.sections.status'))
                    ->columns(2)
                    ->schema([
                        IconEntry::make('is_active')
                            ->label(__('branch.fields.is_active'))
                            ->boolean(),
                        IconEntry::make('is_online_fulfillment')
                            ->label(__('branch.fields.is_online_fulfillment'))
                            ->boolean(),
                        TextEntry::make('created_at')
                            ->label(__('branch.fields.created_at'))
                            ->dateTime()
                            ->placeholder(__('common.not_set')),
                        TextEntry::make('updated_at')
                            ->label(__('branch.fields.updated_at'))
                            ->dateTime()
                            ->placeholder(__('common.not_set')),
                        TextEntry::make('deleted_at')
                            ->label(__('branch.fields.deleted_at'))
                            ->dateTime()
                            ->visible(fn (Branch $record): bool => $record->trashed()),
                    ]),
            ]);
    }
}
