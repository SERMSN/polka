<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\Plans;

use App\Filament\Admin\Resources\Plans\Pages\CreatePlan;
use App\Filament\Admin\Resources\Plans\Pages\EditPlan;
use App\Filament\Admin\Resources\Plans\Pages\ListPlans;
use App\Filament\Admin\Resources\Plans\Schemas\PlanForm;
use App\Filament\Admin\Resources\Plans\Tables\PlansTable;
use App\Models\Plan;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

final class PlanResource extends Resource
{
    protected static ?string $modelLabel = 'тариф';

    protected static ?string $pluralModelLabel = 'Тарифы';

    protected static ?string $model = Plan::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-credit-card';

    protected static ?string $navigationLabel = 'Тарифы';

    protected static \UnitEnum|string|null $navigationGroup = 'Биллинг';

    protected static ?int $navigationSort = 10;

    public static function table(Table $table): Table
    {
        return PlansTable::configure($table);
    }

    public static function form(Schema $schema): Schema
    {
        return PlanForm::configure($schema);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function prepareForStorage(array $data): array
    {
        $data['price_monthly'] = (int) round(((float) ($data['price_monthly_rub'] ?? 0)) * 100);
        $data['price_yearly'] = (int) round(((float) ($data['price_yearly_rub'] ?? 0)) * 100);
        $data['limits'] = [
            'skus' => (int) ($data['limit_skus'] ?? 0),
            'accounts' => (int) ($data['limit_accounts'] ?? 0),
            'users' => (int) ($data['limit_users'] ?? 0),
            'exports_per_month' => (int) ($data['limit_exports'] ?? 0),
        ];
        $data['features'] = $data['features'] ?? [];

        unset($data['price_monthly_rub'], $data['price_yearly_rub'], $data['limit_skus'], $data['limit_accounts'], $data['limit_users'], $data['limit_exports']);

        return $data;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlans::route('/'),
            'create' => CreatePlan::route('/create'),
            'edit' => EditPlan::route('/{record}/edit'),
        ];
    }

    public static function canCreate(): bool
    {
        return true;
    }

    public static function canEdit(Model $record): bool
    {
        return true;
    }

    public static function canDelete(Model $record): bool
    {
        return $record->subscriptions()->count() === 0;
    }
}
