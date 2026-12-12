<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\Users\Tables;

use App\Filament\Admin\Actions\ImpersonateUserAction;
use App\Models\User;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

final class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Пользователь')
                    ->searchable()
                    ->description(fn (User $record): string => $record->email),
                TextColumn::make('roles.name')
                    ->label('Роль')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'super_admin' => 'Супер-админ',
                        'support' => 'Поддержка',
                        'finance' => 'Финансы',
                        'analyst' => 'Аналитик',
                        default => $state,
                    })
                    ->placeholder('—'),
                TextColumn::make('sellers.name')
                    ->label('Кабинеты')
                    ->badge()
                    ->limitList(2)
                    ->placeholder('—'),
                IconColumn::make('is_demo')
                    ->label('Демо')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label('Регистрация')
                    ->dateTime('d.m.Y')
                    ->sortable(),
            ])
            ->recordActions([
                ImpersonateUserAction::make(),
            ])
            ->defaultSort('id')
            ->paginated([25, 50, 100])
            ->toolbarActions([]);
    }
}
