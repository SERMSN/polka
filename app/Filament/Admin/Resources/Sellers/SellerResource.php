<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\Sellers;

use App\Filament\Admin\Resources\Sellers\Pages\ListSellers;
use App\Filament\Admin\Resources\Sellers\Tables\SellersTable;
use App\Models\Seller;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class SellerResource extends Resource
{
    protected static ?string $modelLabel = 'селлер';

    protected static ?string $pluralModelLabel = 'Селлеры';

    protected static ?string $model = Seller::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-storefront';

    protected static ?string $navigationLabel = 'Селлеры';

    protected static \UnitEnum|string|null $navigationGroup = 'Управление';

    protected static ?int $navigationSort = 10;

    public static function table(Table $table): Table
    {
        return SellersTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['plan'])->withCount('accounts');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSellers::route('/'),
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
