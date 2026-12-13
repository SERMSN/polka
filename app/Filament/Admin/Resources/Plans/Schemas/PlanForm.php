<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\Plans\Schemas;

use App\Models\Plan;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

final class PlanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Основное')
                ->columns(2)
                ->components([
                    TextInput::make('code')
                        ->label('Код')
                        ->required()
                        ->maxLength(50)
                        ->unique(ignoreRecord: true)
                        ->disabled(fn (?Plan $record): bool => $record !== null)
                        ->helperText('Код нельзя изменить после создания тарифа.'),
                    TextInput::make('name')
                        ->label('Название')
                        ->required()
                        ->maxLength(120),
                    Textarea::make('description')
                        ->label('Описание')
                        ->rows(2)
                        ->columnSpanFull(),
                    TextInput::make('sort_order')
                        ->label('Порядок')
                        ->numeric()
                        ->default(10)
                        ->required(),
                    Toggle::make('is_active')
                        ->label('Активен')
                        ->default(true),
                ]),
            Section::make('Цены')
                ->description('Указывайте сумму в рублях — в базе хранятся копейки.')
                ->columns(2)
                ->components([
                    TextInput::make('price_monthly_rub')
                        ->label('В месяц, ₽')
                        ->numeric()
                        ->required()
                        ->minValue(0),
                    TextInput::make('price_yearly_rub')
                        ->label('В год, ₽')
                        ->numeric()
                        ->required()
                        ->minValue(0),
                ]),
            Section::make('Лимиты')
                ->description('0 — без ограничений.')
                ->columns(4)
                ->components([
                    TextInput::make('limit_skus')
                        ->label('SKU')
                        ->numeric()
                        ->required()
                        ->minValue(0),
                    TextInput::make('limit_accounts')
                        ->label('Магазины')
                        ->numeric()
                        ->required()
                        ->minValue(0),
                    TextInput::make('limit_users')
                        ->label('Пользователи')
                        ->numeric()
                        ->required()
                        ->minValue(0),
                    TextInput::make('limit_exports')
                        ->label('Выгрузки в месяц')
                        ->numeric()
                        ->required()
                        ->minValue(0),
                ]),
        ]);
    }
}
