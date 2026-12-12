<?php

declare(strict_types=1);

namespace App\Filament\Seller\Resources\FinanceTransactions;

use App\Filament\Seller\Resources\FinanceTransactions\Pages\ListFinanceTransactions;
use App\Filament\Seller\Resources\FinanceTransactions\Tables\FinanceTransactionsTable;
use App\Models\FinanceTransaction;
use App\Support\Navigation\PolkaIcons;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class FinanceTransactionResource extends Resource
{
    protected static ?string $modelLabel = 'операция';

    protected static ?string $pluralModelLabel = 'Финансы';

    protected static ?string $model = FinanceTransaction::class;

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return PolkaIcons::finance();
    }

    protected static ?string $navigationLabel = 'Финансы';

    protected static \UnitEnum|string|null $navigationGroup = null;

    protected static ?int $navigationSort = 60;

    protected static ?string $tenantOwnershipRelationshipName = 'seller';

    protected static ?string $tenantRelationshipName = 'financeTransactions';

    public static function table(Table $table): Table
    {
        return FinanceTransactionsTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['account']);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFinanceTransactions::route('/'),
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
