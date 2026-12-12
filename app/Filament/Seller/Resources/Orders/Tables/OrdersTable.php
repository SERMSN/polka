<?php

declare(strict_types=1);

namespace App\Filament\Seller\Resources\Orders\Tables;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Support\Money\Money;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['marketplace', 'account']))
            ->columns([
                TextColumn::make('external_order_id')
                    ->label('Заказ')
                    ->searchable()
                    ->copyable()
                    ->description(fn (Order $record): string => $record->order_number),
                TextColumn::make('ordered_at')
                    ->label('Дата')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
                TextColumn::make('marketplace.name')
                    ->label('Маркетплейс')
                    ->badge()
                    ->color(fn (Order $record): string => $record->marketplace?->code === 'ozon' ? 'info' : 'danger'),
                TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->formatStateUsing(fn (OrderStatus $state): string => $state->label())
                    ->color(fn (OrderStatus $state): string => $state->color()),
                TextColumn::make('total_amount')
                    ->label('Сумма')
                    ->formatStateUsing(fn (int $state): string => Money::format($state))
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('commission_amount')
                    ->label('Комиссия')
                    ->formatStateUsing(fn (int $state): string => Money::format($state))
                    ->alignEnd()
                    ->toggleable(),
                TextColumn::make('buyer_region')
                    ->label('Регион')
                    ->toggleable()
                    ->limit(20),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Статус')
                    ->options(collect(OrderStatus::cases())->mapWithKeys(fn (OrderStatus $status): array => [$status->value => $status->label()])->all()),
                SelectFilter::make('marketplace_id')
                    ->label('Маркетплейс')
                    ->relationship('marketplace', 'name'),
                SelectFilter::make('marketplace_account_id')
                    ->label('Магазин')
                    ->relationship('account', 'name'),
            ])
            ->defaultSort('ordered_at', 'desc')
            ->paginated([25, 50, 100])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
