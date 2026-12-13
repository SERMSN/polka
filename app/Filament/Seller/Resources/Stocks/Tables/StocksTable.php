<?php

declare(strict_types=1);

namespace App\Filament\Seller\Resources\Stocks\Tables;

use App\Models\Marketplace;
use App\Models\Stock;
use App\Support\Ui\MarketplaceDot;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class StocksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['product.marketplace', 'product.account', 'warehouse']))
            ->columns([
                TextColumn::make('product.name')
                    ->label('Товар')
                    ->searchable()
                    ->description(fn (Stock $record) => MarketplaceDot::html(
                        $record->product?->marketplace?->code,
                        ($record->product?->marketplace?->name ?? '—').' · '.($record->product?->external_sku ?? '—'),
                    ))
                    ->wrap(),
                TextColumn::make('product.account.name')
                    ->label('Магазин')
                    ->placeholder('—')
                    ->description(fn (Stock $record) => MarketplaceDot::html(
                        $record->product?->marketplace?->code,
                        (string) ($record->product?->marketplace?->name ?? ''),
                    )),
                TextColumn::make('warehouse.name')
                    ->label('Склад')
                    ->toggleable(),
                TextColumn::make('available_quantity')
                    ->label('Доступно')
                    ->suffix(' шт.')
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('avg_daily_sales')
                    ->label('Продаж/день')
                    ->numeric(decimalPlaces: 1)
                    ->alignEnd()
                    ->toggleable(),
                TextColumn::make('days_of_stock')
                    ->label('Дней запаса')
                    ->numeric(decimalPlaces: 1)
                    ->badge()
                    ->color(fn (float $state): string => $state < 7 ? 'danger' : ($state < 14 ? 'warning' : 'success'))
                    ->sortable(),
                TextColumn::make('in_transit_quantity')
                    ->label('В пути')
                    ->suffix(' шт.')
                    ->alignEnd()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('warehouse_id')
                    ->label('Склад')
                    ->relationship('warehouse', 'name'),
                SelectFilter::make('marketplace')
                    ->label('Маркетплейс')
                    ->options(fn (): array => Marketplace::query()->where('is_active', true)->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        filled($data['value'] ?? null),
                        fn (Builder $q): Builder => $q->whereHas('product', fn (Builder $p): Builder => $p->where('marketplace_id', $data['value'])),
                    )),
            ])
            ->defaultSort('days_of_stock')
            ->paginated([25, 50, 100])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
