<?php

declare(strict_types=1);

namespace App\Filament\Seller\Resources\SyncRuns;

use App\Filament\Seller\Resources\SyncRuns\Pages\ListSyncRuns;
use App\Filament\Seller\Resources\SyncRuns\Tables\SyncRunsTable;
use App\Models\SyncRun;
use App\Support\Navigation\PolkaIcons;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class SyncRunResource extends Resource
{
    protected static ?string $model = SyncRun::class;

    protected static ?string $modelLabel = 'синхронизация';

    protected static ?string $pluralModelLabel = 'Синхронизации';

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return PolkaIcons::sync();
    }

    protected static ?string $navigationLabel = 'Синхронизации';

    protected static \UnitEnum|string|null $navigationGroup = 'Инструменты';

    protected static ?int $navigationSort = 31;

    protected static ?string $tenantOwnershipRelationshipName = 'seller';

    protected static ?string $tenantRelationshipName = 'syncRuns';

    public static function table(Table $table): Table
    {
        return SyncRunsTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['account.marketplace']);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSyncRuns::route('/'),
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
