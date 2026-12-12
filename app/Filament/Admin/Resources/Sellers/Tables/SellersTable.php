<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\Sellers\Tables;

use App\Enums\SellerStatus;
use App\Models\Seller;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

final class SellersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Селлер')
                    ->searchable()
                    ->description(fn (Seller $record): string => $record->legal_name ?? '—'),
                TextColumn::make('public_id')
                    ->label('GUID')
                    ->copyable()
                    ->limit(18)
                    ->toggleable()
                    ->searchable(),
                TextColumn::make('inn_last4')
                    ->label('ИНН')
                    ->formatStateUsing(fn (?string $state): string => $state ? '••••••••'.$state : '—')
                    ->toggleable(),
                TextColumn::make('plan.name')
                    ->label('Тариф')
                    ->badge()
                    ->placeholder('—'),
                TextColumn::make('accounts_count')
                    ->label('Магазины')
                    ->alignCenter(),
                TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->formatStateUsing(fn (SellerStatus $state): string => $state->label())
                    ->color(fn (SellerStatus $state): string => $state->color()),
                TextColumn::make('created_at')
                    ->label('Создан')
                    ->dateTime('d.m.Y')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Статус')
                    ->options(collect(SellerStatus::cases())->mapWithKeys(fn (SellerStatus $status): array => [$status->value => $status->label()])->all()),
                SelectFilter::make('plan_id')
                    ->label('Тариф')
                    ->relationship('plan', 'name'),
            ])
            ->defaultSort('id', 'desc')
            ->paginated([25, 50, 100])
            ->toolbarActions([]);
    }
}
