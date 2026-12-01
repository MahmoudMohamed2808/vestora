<?php

namespace App\Filament\Resources\Branches\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BranchForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('branch.sections.identity'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label(__('branch.fields.name'))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('code')
                            ->label(__('branch.fields.code'))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(20),
                    ]),
                Section::make(__('branch.sections.contact'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('phone')
                            ->label(__('branch.fields.phone'))
                            ->tel()
                            ->maxLength(30),
                        TextInput::make('city')
                            ->label(__('branch.fields.city'))
                            ->maxLength(255),
                        TextInput::make('address')
                            ->label(__('branch.fields.address'))
                            ->maxLength(255)
                            ->columnSpanFull(),
                    ]),
                Section::make(__('branch.sections.status'))
                    ->columns(2)
                    ->schema([
                        Toggle::make('is_active')
                            ->label(__('branch.fields.is_active'))
                            ->default(true),
                        Toggle::make('is_online_fulfillment')
                            ->label(__('branch.fields.is_online_fulfillment'))
                            ->default(false),
                    ]),
            ]);
    }
}
