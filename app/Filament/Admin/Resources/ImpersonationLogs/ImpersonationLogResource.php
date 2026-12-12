<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\ImpersonationLogs;

use App\Filament\Admin\Resources\ImpersonationLogs\Pages\ListImpersonationLogs;
use App\Filament\Admin\Resources\ImpersonationLogs\Tables\ImpersonationLogsTable;
use App\Models\ImpersonationLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class ImpersonationLogResource extends Resource
{
    protected static ?string $modelLabel = 'запись';

    protected static ?string $pluralModelLabel = 'Имперсонация';

    protected static ?string $model = ImpersonationLog::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $navigationLabel = 'Имперсонация';

    protected static \UnitEnum|string|null $navigationGroup = 'Безопасность';

    protected static ?int $navigationSort = 10;

    public static function table(Table $table): Table
    {
        return ImpersonationLogsTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['impersonator', 'target', 'seller']);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListImpersonationLogs::route('/'),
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
