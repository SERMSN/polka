<?php

declare(strict_types=1);

namespace App\Filament\Seller\Pages;

use App\Models\Product;
use App\Support\Ui\MarketplaceDot;
use App\Support\Ui\ProductThumb;
use App\Services\Analytics\UnitEconomics;
use App\Support\Filters\PeriodFilter;
use App\Support\Money\Money;
use App\Support\Navigation\PolkaIcons;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

final class UnitEconomicsPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $title = 'Юнит-экономика';

    protected static ?string $navigationLabel = 'Юнит-экономика';

    protected static ?string $slug = 'unit-economics';

    protected static \UnitEnum|string|null $navigationGroup = 'Инструменты';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.seller.unit-economics';

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return PolkaIcons::calculator();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->productsQuery())
            ->columns([
                TextColumn::make('thumb')
                    ->label('')
                    ->html()
                    ->getStateUsing(fn (Product $product) => ProductThumb::html($product))
                    ->width('52px'),
                TextColumn::make('name')
                    ->label('Товар')
                    ->searchable()
                    ->description(fn (Product $product) => MarketplaceDot::html(
                        $product->marketplace?->code,
                        ($product->marketplace?->name ?? '—').' · '.(string) $product->external_sku,
                    )),
                TextColumn::make('price')
                    ->label('Цена')
                    ->alignEnd()
                    ->formatStateUsing(fn (int $state): string => Money::format($state)),
                TextColumn::make('units')
                    ->label('Продажи')
                    ->alignEnd()
                    ->getStateUsing(fn (Product $product): string => number_format($this->monthly($product)['units'], 0, ',', ' ').' шт'),
                TextColumn::make('profit_month')
                    ->label('Прибыль за период')
                    ->alignEnd()
                    ->getStateUsing(fn (Product $product): string => Money::format($this->monthly($product)['profit']))
                    ->color(fn (Product $product): string => $this->monthly($product)['profit'] >= 0 ? 'success' : 'danger'),
                TextColumn::make('margin')
                    ->label('Маржа')
                    ->badge()
                    ->getStateUsing(fn (Product $product): string => number_format($this->monthly($product)['margin'], 1, ',', ' ').'%')
                    ->color(fn (Product $product): string => match (true) {
                        $this->monthly($product)['margin'] < 0 => 'danger',
                        $this->monthly($product)['margin'] < 15 => 'warning',
                        default => 'success',
                    }),
                TextColumn::make('drr')
                    ->label('ДРР')
                    ->alignEnd()
                    ->getStateUsing(fn (Product $product): string => number_format($this->monthly($product)['drr'], 1, ',', ' ').'%')
                    ->toggleable(),
                TextColumn::make('profit_unit')
                    ->label('Прибыль/шт')
                    ->alignEnd()
                    ->getStateUsing(fn (Product $product): string => Money::format($this->monthly($product)['profit_per_unit']))
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name')
            ->paginated([25, 50, 100])
            ->actions([
                Action::make('details')
                    ->label('Расчёт')
                    ->icon('heroicon-o-calculator')
                    ->modalHeading('Юнит-экономика товара')
                    ->modalWidth(Width::SevenExtraLarge)
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Закрыть')
                    ->modalContent(fn (Product $product) => view('filament.seller.unit-economics-details', [
                        'product' => $product,
                        'monthly' => $this->monthly($product),
                        'periodLabel' => $this->periodLabel(),
                    ])),
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    /** @var array<int, array<string, mixed>> */
    private array $monthlyCache = [];

    public function monthly(Product $product): array
    {
        if (isset($this->monthlyCache[$product->id])) {
            return $this->monthlyCache[$product->id];
        }

        $filter = $this->filter();

        $key = sprintf(
            'ue:%d:%d:%d:%s:%s',
            (int) $product->seller_id,
            (int) $product->id,
            $filter->days(),
            $filter->from->toDateString(),
            $filter->to->toDateString(),
        );

        return $this->monthlyCache[$product->id] = Cache::remember(
            $key,
            now()->addSeconds(120),
            fn (): array => app(UnitEconomics::class)->monthly($product, $filter->days(), $filter->from, $filter->to),
        );
    }

    public function filter(): PeriodFilter
    {
        return PeriodFilter::fromRequest();
    }

    public function period(): int
    {
        return $this->filter()->days();
    }

    public function periodLabel(): string
    {
        return mb_strtolower($this->filter()->label());
    }

    public function marketplaceCode(): ?string
    {
        $value = (string) request()->query('marketplace', '');

        return in_array($value, ['ozon', 'wildberries'], true) ? $value : null;
    }

    public function marketplaceLabel(): string
    {
        return match ($this->marketplaceCode()) {
            'ozon' => 'Ozon',
            'wildberries' => 'Wildberries',
            default => 'Все каналы',
        };
    }

    private function productsQuery(): Builder
    {
        return Product::query()
            ->with(['marketplace', 'account'])
            ->whereNotNull('cost_price')
            ->whereHas(
                'dailyMetrics',
                fn (Builder $metrics): Builder => $metrics->whereBetween('date', [
                    $this->filter()->from->toDateString(),
                    $this->filter()->to->toDateString(),
                ]),
            )
            ->when(
                $this->marketplaceCode() !== null,
                fn (Builder $query): Builder => $query->whereHas(
                    'marketplace',
                    fn (Builder $marketplace): Builder => $marketplace->where('code', $this->marketplaceCode()),
                ),
            );
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $products = $this->productsQuery()->get();

        $filter = $this->filter();
        $tenant = Filament::getTenant();
        $sellerId = $tenant instanceof \App\Models\Seller ? $tenant->id : 0;

        $summary = Cache::remember(
            sprintf(
                'ue-summary:%d:%d:%s:%s:%s',
                $sellerId,
                (int) $filter->days(),
                $filter->from->toDateString(),
                $filter->to->toDateString(),
                $this->marketplaceCode() ?? 'all',
            ),
            now()->addSeconds(120),
            fn (): array => app(UnitEconomics::class)->summary(
                $products,
                $filter->days(),
                $filter->from,
                $filter->to,
            ),
        );

        $parts = $summary['parts'];
        $revenue = (int) $summary['revenue'];

        $potential = [
            [
                'label' => 'ДРР до 10%',
                'delta' => max(0, (int) $parts['Реклама'] - (int) round($revenue * 0.10)),
                'hint' => 'снизить рекламу без падения продаж',
            ],
            [
                'label' => 'Цена +5%',
                'delta' => (int) round(0.05 * ($revenue - (int) $parts['Комиссия'] - (int) $parts['Налог'])),
                'hint' => 'если спрос не просядет',
            ],
            [
                'label' => 'Себестоимость −5%',
                'delta' => (int) round((int) $parts['Себестоимость'] * 0.05),
                'hint' => 'переговоры с поставщиком',
            ],
        ];

        $potential = array_values(array_filter($potential, static fn (array $row): bool => $row['delta'] > 0));

        return [
            'summary' => $summary,
            'potential' => $potential,
            'periodLabel' => $this->periodLabel(),
            'marketplaceLabel' => $this->marketplaceLabel(),
            'period' => $this->period(),
            'marketplace' => $this->marketplaceCode(),
        ];
    }
}
