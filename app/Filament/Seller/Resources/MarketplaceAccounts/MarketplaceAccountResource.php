<?php

declare(strict_types=1);

namespace App\Filament\Seller\Resources\MarketplaceAccounts;

use App\Filament\Seller\Resources\MarketplaceAccounts\Pages\ListMarketplaceAccounts;
use App\Filament\Seller\Resources\MarketplaceAccounts\Tables\MarketplaceAccountsTable;
use App\Models\MarketplaceAccount;
use App\Support\Navigation\PolkaIcons;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class MarketplaceAccountResource extends Resource
{
    protected static ?string $model = MarketplaceAccount::class;

    protected static ?string $modelLabel = 'настройка';

    protected static ?string $pluralModelLabel = 'Настройки';

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return PolkaIcons::settings();
    }

    protected static ?string $navigationLabel = 'Настройки';

    protected static \UnitEnum|string|null $navigationGroup = 'Инструменты';

    protected static ?int $navigationSort = 30;

    protected static ?string $tenantOwnershipRelationshipName = 'seller';

    protected static ?string $tenantRelationshipName = 'accounts';

    public static function table(Table $table): Table
    {
        return MarketplaceAccountsTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('marketplace');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMarketplaceAccounts::route('/'),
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
