<?php

declare(strict_types=1);

namespace App\Filament\Seller\Resources\Reconciliations;

use App\Filament\Seller\Resources\Reconciliations\Pages\ListReconciliations;
use App\Filament\Seller\Resources\Reconciliations\Tables\ReconciliationsTable;
use App\Models\MarketplaceReconciliation;
use App\Support\Navigation\PolkaIcons;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class MarketplaceReconciliationResource extends Resource
{
    protected static ?string $model = MarketplaceReconciliation::class;

    protected static ?string $slug = 'reconciliations';

    protected static ?string $modelLabel = 'сверка';

    protected static ?string $pluralModelLabel = 'Сверки';

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return PolkaIcons::reconcile();
    }

    protected static ?string $navigationLabel = 'Сверки';

    protected static \UnitEnum|string|null $navigationGroup = 'Инструменты';

    protected static ?int $navigationSort = 32;

    protected static ?string $tenantOwnershipRelationshipName = 'seller';

    protected static ?string $tenantRelationshipName = 'reconciliations';

    public static function table(Table $table): Table
    {
        return ReconciliationsTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['account.marketplace']);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReconciliations::route('/'),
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
