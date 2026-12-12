<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\ImpersonationLogs\Tables;

use App\Enums\ImpersonationMode;
use App\Models\ImpersonationLog;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

final class ImpersonationLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('started_at')
                    ->label('Начало')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
                TextColumn::make('impersonator.name')
                    ->label('Администратор')
                    ->description(fn (ImpersonationLog $record): string => $record->impersonator?->email ?? '—'),
                TextColumn::make('target.name')
                    ->label('Пользователь')
                    ->description(fn (ImpersonationLog $record): string => $record->target?->email ?? '—'),
                TextColumn::make('seller.name')
                    ->label('Кабинет')
                    ->placeholder('—'),
                TextColumn::make('mode')
                    ->label('Режим')
                    ->badge()
                    ->formatStateUsing(fn (ImpersonationMode $state): string => $state->label())
                    ->color(fn (ImpersonationMode $state): string => $state->color()),
                TextColumn::make('reason')
                    ->label('Причина')
                    ->limit(40)
                    ->wrap(),
                TextColumn::make('ended_at')
                    ->label('Завершено')
                    ->dateTime('d.m.Y H:i')
                    ->placeholder('активна'),
                TextColumn::make('ip')
                    ->label('IP')
                    ->toggleable(),
            ])
            ->defaultSort('started_at', 'desc')
            ->paginated([25, 50, 100])
            ->toolbarActions([]);
    }
}
