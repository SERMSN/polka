<?php

declare(strict_types=1);

namespace App\Filament\Seller\Pages\Tenancy;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Tenancy\EditTenantProfile;
use Filament\Schemas\Schema;

final class EditSellerProfile extends EditTenantProfile
{
    public static function getLabel(): string
    {
        return 'Профиль кабинета';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Название кабинета')
                    ->required()
                    ->maxLength(160),
                TextInput::make('legal_name')
                    ->label('Юридическое название')
                    ->maxLength(255),
                Select::make('timezone')
                    ->label('Часовой пояс')
                    ->options([
                        'Europe/Moscow' => 'Москва (UTC+3)',
                        'Europe/Kaliningrad' => 'Калининград (UTC+2)',
                        'Asia/Yekaterinburg' => 'Екатеринбург (UTC+5)',
                        'Asia/Novosibirsk' => 'Новосибирск (UTC+7)',
                        'Asia/Krasnoyarsk' => 'Красноярск (UTC+7)',
                    ])
                    ->required(),
                TextInput::make('settings.drr_threshold')
                    ->label('Порог ДРР, %')
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(100)
                    ->helperText('Используется для алертов по рекламе.'),
            ]);
    }
}
