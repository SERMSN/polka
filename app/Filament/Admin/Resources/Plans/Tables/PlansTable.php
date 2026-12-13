<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\Plans\Tables;

use App\Models\Plan;
use App\Support\Money\Money;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

final class PlansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Тариф')
                    ->description(fn (Plan $record): string => $record->code)
                    ->searchable(),
                TextColumn::make('price_monthly')
                    ->label('В месяц')
                    ->formatStateUsing(fn (int $state): string => Money::format($state))
                    ->alignEnd(),
                TextColumn::make('price_yearly')
                    ->label('В год')
                    ->formatStateUsing(fn (int $state): string => Money::format($state))
                    ->alignEnd()
                    ->toggleable(),
                TextColumn::make('limits.skus')
                    ->label('SKU')
                    ->alignEnd(),
                TextColumn::make('limits.accounts')
                    ->label('Магазины')
                    ->alignEnd(),
                IconColumn::make('is_active')
                    ->label('Активен')
                    ->boolean(),
            ])
            ->defaultSort('sort_order')
            ->paginated(false)
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([]);
    }
}
