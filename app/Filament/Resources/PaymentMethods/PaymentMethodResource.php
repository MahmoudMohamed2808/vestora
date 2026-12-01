<?php

namespace App\Filament\Resources\PaymentMethods;

use App\Enums\PaymentMethodType;
use App\Filament\Resources\PaymentMethods\Pages\ManagePaymentMethods;
use App\Models\PaymentMethod;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class PaymentMethodResource extends Resource
{
    protected static ?string $model = PaymentMethod::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static ?int $navigationSort = 40;

    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.settings');
    }

    public static function getModelLabel(): string
    {
        return __('payment_method.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('payment_method.plural');
    }

    public static function getNavigationLabel(): string
    {
        return __('payment_method.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label(__('payment_method.fields.name'))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('code')
                            ->label(__('payment_method.fields.code'))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(30),
                        Select::make('type')
                            ->label(__('payment_method.fields.type'))
                            ->options(collect(PaymentMethodType::cases())
                                ->mapWithKeys(fn (PaymentMethodType $type): array => [$type->value => __('payment_method.types.'.$type->value)])
                                ->all())
                            ->required(),
                        Toggle::make('is_active')
                            ->label(__('payment_method.fields.is_active'))
                            ->default(true),
                        Toggle::make('available_in_pos')
                            ->label(__('payment_method.fields.available_in_pos'))
                            ->default(true),
                        Toggle::make('available_online')
                            ->label(__('payment_method.fields.available_online'))
                            ->default(false),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('payment_method.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('code')
                    ->label(__('payment_method.fields.code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label(__('payment_method.fields.type'))
                    ->badge()
                    ->formatStateUsing(fn (PaymentMethodType $state): string => __('payment_method.types.'.$state->value))
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label(__('payment_method.fields.is_active'))
                    ->boolean()
                    ->sortable(),
                IconColumn::make('available_in_pos')
                    ->label(__('payment_method.fields.available_in_pos'))
                    ->boolean(),
                IconColumn::make('available_online')
                    ->label(__('payment_method.fields.available_online'))
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label(__('payment_method.fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label(__('payment_method.filters.type'))
                    ->options(collect(PaymentMethodType::cases())
                        ->mapWithKeys(fn (PaymentMethodType $type): array => [$type->value => __('payment_method.types.'.$type->value)])
                        ->all()),
                TernaryFilter::make('is_active')
                    ->label(__('payment_method.filters.active'))
                    ->trueLabel(__('common.yes'))
                    ->falseLabel(__('common.no')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('name');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePaymentMethods::route('/'),
        ];
    }
}
