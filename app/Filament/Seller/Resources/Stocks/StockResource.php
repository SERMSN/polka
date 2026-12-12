<?php

declare(strict_types=1);

namespace App\Filament\Seller\Resources\Stocks;

use App\Filament\Seller\Resources\Stocks\Pages\ListStocks;
use App\Filament\Seller\Resources\Stocks\Tables\StocksTable;
use App\Models\Stock;
use App\Support\Navigation\PolkaIcons;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class StockResource extends Resource
{
    protected static ?string $modelLabel = 'остаток';

    protected static ?string $pluralModelLabel = 'Остатки';

    protected static ?string $model = Stock::class;

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return PolkaIcons::stocks();
    }

    protected static ?string $navigationLabel = 'Остатки';

    protected static \UnitEnum|string|null $navigationGroup = null;

    protected static ?int $navigationSort = 30;

    protected static ?string $tenantOwnershipRelationshipName = 'seller';

    protected static ?string $tenantRelationshipName = 'stocks';

    public static function table(Table $table): Table
    {
        return StocksTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['product.marketplace', 'warehouse']);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStocks::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }
}
