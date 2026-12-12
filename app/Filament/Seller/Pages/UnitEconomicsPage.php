<?php

declare(strict_types=1);

namespace App\Filament\Seller\Pages;

use App\Models\Product;
use App\Services\Analytics\UnitEconomics;
use App\Support\Money\Money;
use App\Support\Navigation\PolkaIcons;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;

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
            ->query(
                Product::query()
                    ->with(['account'])
                    ->withSum('dailyMetrics as ads_spend_30', 'ads_spend')
                    ->withSum('dailyMetrics as units_30', 'units_sold')
                    ->whereNotNull('cost_price')
            )
            ->columns([
                TextColumn::make('name')
                    ->label('Товар')
                    ->searchable()
                    ->description(fn (Product $product): string => (string) $product->external_sku),
                TextColumn::make('price')
                    ->label('Цена')
                    ->alignEnd()
                    ->formatStateUsing(fn (int $state): string => Money::format($state)),
                TextColumn::make('cost_price')
                    ->label('Себестоимость')
                    ->alignEnd()
                    ->formatStateUsing(fn (?int $state): string => Money::format($state))
                    ->toggleable(),
                TextColumn::make('profit')
                    ->label('Прибыль с единицы')
                    ->alignEnd()
                    ->getStateUsing(fn (Product $product): string => Money::format($this->economics($product)['profit']))
                    ->color(fn (Product $product): string => $this->economics($product)['profit'] >= 0 ? 'success' : 'danger'),
                TextColumn::make('margin')
                    ->label('Маржа')
                    ->badge()
                    ->getStateUsing(fn (Product $product): string => number_format($this->economics($product)['margin'], 1, ',', ' ').'%')
                    ->color(fn (Product $product): string => match (true) {
                        $this->economics($product)['margin'] < 0 => 'danger',
                        $this->economics($product)['margin'] < 15 => 'warning',
                        default => 'success',
                    }),
                TextColumn::make('roi')
                    ->label('ROI')
                    ->alignEnd()
                    ->getStateUsing(fn (Product $product): string => number_format($this->economics($product)['roi'], 1, ',', ' ').'%')
                    ->toggleable(),
                TextColumn::make('break_even_price')
                    ->label('Безубыток')
                    ->alignEnd()
                    ->getStateUsing(fn (Product $product): string => Money::format($this->economics($product)['break_even_price']))
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name')
            ->paginated([25, 50, 100])
            ->actions([
                Action::make('details')
                    ->label('Расчёт')
                    ->icon('heroicon-o-calculator')
                    ->modalHeading('Расчёт юнит-экономики')
                    ->modalSubmitAction(false)
                    ->modalContent(fn (Product $product) => view('filament.seller.unit-economics-details', [
                        'product' => $product,
                        'economics' => $this->economics($product),
                    ])),
            ]);
    }

    /**
     * @return array<string, int|float>
     */
    public function economics(Product $product): array
    {
        /** @var array<string, int|float> $result */
        $result = app(UnitEconomics::class)->forProduct(
            $product,
            (int) ($product->ads_spend_30 ?? 0),
            (int) ($product->units_30 ?? 0),
        );

        return $result;
    }

    /**
     * @return array<string, float|int>
     */
    protected function getViewData(): array
    {
        $service = app(UnitEconomics::class);

        $products = Product::query()
            ->withSum('dailyMetrics as ads_spend_30', 'ads_spend')
            ->withSum('dailyMetrics as units_30', 'units_sold')
            ->whereNotNull('cost_price')
            ->get();

        $margins = [];
        $profits = 0;

        foreach ($products as $product) {
            $economics = $service->forProduct(
                $product,
                (int) ($product->ads_spend_30 ?? 0),
                (int) ($product->units_30 ?? 0),
            );

            $margins[] = $economics['margin'];
            $profits += (int) $economics['profit'];
        }

        $averageMargin = $margins === [] ? 0 : round(array_sum($margins) / count($margins), 1);
        $belowThreshold = count(array_filter($margins, static fn (float $margin): bool => $margin < 15));

        return [
            'averageMargin' => $averageMargin,
            'belowThreshold' => $belowThreshold,
            'productsCount' => count($margins),
            'averageProfit' => $margins === [] ? 0 : (int) round($profits / count($margins)),
        ];
    }
}
