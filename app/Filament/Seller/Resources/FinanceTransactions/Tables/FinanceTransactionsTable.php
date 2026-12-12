<?php

declare(strict_types=1);

namespace App\Filament\Seller\Resources\FinanceTransactions\Tables;

use App\Enums\FinanceTransactionType;
use App\Support\Money\Money;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class FinanceTransactionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('account'))
            ->columns([
                TextColumn::make('occurred_at')
                    ->label('Дата')
                    ->dateTime('d.m.Y')
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Операция')
                    ->badge()
                    ->formatStateUsing(fn (FinanceTransactionType $state): string => $state->label())
                    ->color(fn (FinanceTransactionType $state): string => $state->color()),
                TextColumn::make('amount')
                    ->label('Сумма')
                    ->formatStateUsing(fn (int $state): string => ($state >= 0 ? '+' : '−').Money::format(abs($state)))
                    ->color(fn (int $state): string => $state >= 0 ? 'success' : 'danger')
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('account.name')
                    ->label('Магазин')
                    ->toggleable(),
                TextColumn::make('description')
                    ->label('Описание')
                    ->limit(40)
                    ->wrap(),
                TextColumn::make('document_number')
                    ->label('Документ')
                    ->toggleable()
                    ->searchable(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Тип')
                    ->options(collect(FinanceTransactionType::cases())->mapWithKeys(fn (FinanceTransactionType $type): array => [$type->value => $type->label()])->all()),
                SelectFilter::make('marketplace_account_id')
                    ->label('Магазин')
                    ->relationship('account', 'name'),
            ])
            ->defaultSort('occurred_at', 'desc')
            ->paginated([25, 50, 100])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
