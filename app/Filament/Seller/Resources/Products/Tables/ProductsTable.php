<?php

declare(strict_types=1);

namespace App\Filament\Seller\Resources\Products\Tables;

use App\Enums\ProductStatus;
use App\Models\Product;
use App\Support\Ui\MarketplaceDot;
use App\Support\Ui\ProductThumb;
use App\Support\Money\Money;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['marketplace', 'account', 'stocks']))
            ->columns([
                TextColumn::make('thumb')
                    ->label('')
                    ->html()
                    ->getStateUsing(fn (Product $product) => ProductThumb::html($product))
                    ->width('52px'),
                TextColumn::make('name')
                    ->label('Товар')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Product $record) => MarketplaceDot::html(
                        $record->marketplace?->code,
                        ($record->marketplace?->name ?? '—').' · '.($record->external_sku ?? '—'),
                    ))
                    ->wrap(),
                TextColumn::make('price')
                    ->label('Цена')
                    ->formatStateUsing(fn (int $state): string => Money::format($state))
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('cost_price')
                    ->label('Себестоимость')
                    ->formatStateUsing(fn (?int $state): string => $state ? Money::format($state) : '—')
                    ->alignEnd()
                    ->toggleable(),
                TextColumn::make('margin')
                    ->label('Маржа')
                    ->state(fn (Product $record): ?float => $record->marginPercent())
                    ->formatStateUsing(fn (?float $state): string => $state === null ? '—' : number_format($state, 1, ',', ' ').'%')
                    ->color(fn (?float $state): string => $state !== null && $state < 15 ? 'danger' : 'success')
                    ->alignEnd(),
                TextColumn::make('stock')
                    ->label('Остаток')
                    ->state(fn (Product $record): int => $record->availableStock())
                    ->suffix(' шт.')
                    ->alignEnd(),
                TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->formatStateUsing(fn (ProductStatus $state): string => $state->label())
                    ->color(fn (ProductStatus $state): string => $state->color()),
            ])
            ->filters([
                SelectFilter::make('marketplace_id')
                    ->label('Маркетплейс')
                    ->relationship('marketplace', 'name'),
                SelectFilter::make('status')
                    ->label('Статус')
                    ->options(collect(ProductStatus::cases())->mapWithKeys(fn (ProductStatus $status): array => [$status->value => $status->label()])->all()),
            ])
            ->defaultSort('id')
            ->paginated([25, 50, 100])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
