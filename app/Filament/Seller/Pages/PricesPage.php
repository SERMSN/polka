<?php

declare(strict_types=1);

namespace App\Filament\Seller\Pages;

use App\Models\Product;
use App\Support\Ui\MarketplaceDot;
use App\Support\Filters\PeriodFilter;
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
use Illuminate\Database\Eloquent\Builder;

final class PricesPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $title = 'Цены';

    protected static ?string $navigationLabel = 'Цены';

    protected static ?string $slug = 'prices';

    protected static ?int $navigationSort = 40;

    protected string $view = 'filament.seller.prices';

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return PolkaIcons::prices();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Product::query()
                    ->with(['account'])
                    ->whereHas('priceHistories')
            )
            ->columns([
                TextColumn::make('name')
                    ->label('Товар')
                    ->searchable()
                    ->description(fn (Product $product) => MarketplaceDot::html(
                        $product->marketplace?->code,
                        ($product->marketplace?->name ?? '—').' · '.(string) $product->external_sku,
                    )),
                TextColumn::make('price')
                    ->label('Сейчас')
                    ->alignEnd()
                    ->formatStateUsing(fn (int $state): string => Money::format($state)),
                TextColumn::make('change_30')
                    ->label('За 30 дней')
                    ->alignEnd()
                    ->getStateUsing(fn (Product $product): string => $this->change($product))
                    ->color(fn (Product $product): string => $this->changeValue($product) < 0 ? 'success' : ($this->changeValue($product) > 0 ? 'danger' : 'gray')),
                TextColumn::make('min_price')
                    ->label('Минимум')
                    ->alignEnd()
                    ->getStateUsing(fn (Product $product): string => Money::format($this->range($product)['min']))
                    ->toggleable(),
                TextColumn::make('max_price')
                    ->label('Максимум')
                    ->alignEnd()
                    ->getStateUsing(fn (Product $product): string => Money::format($this->range($product)['max']))
                    ->toggleable(),
                TextColumn::make('recorded_at')
                    ->label('Обновлено')
                    ->getStateUsing(fn (Product $product): string => (string) $product->priceHistories()->max('recorded_at'))
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name')
            ->paginated([25, 50, 100])
            ->actions([
                Action::make('history')
                    ->label('История')
                    ->icon('heroicon-o-chart-bar')
                    ->modalHeading('История цены')
                    ->modalSubmitAction(false)
                    ->modalContent(fn (Product $product) => view('filament.seller.price-history', [
                        'product' => $product,
                        'history' => $product->priceHistories()->orderBy('recorded_at')->get(),
                    ])),
            ]);
    }

    public function changeValue(Product $product): float
    {
        $history = $product->priceHistories()->orderBy('recorded_at')->get();

        if ($history->count() < 2) {
            return 0.0;
        }

        $monthAgo = PeriodFilter::fromRequest()->from;
        $oldest = $history->firstWhere(fn ($row): bool => $row->recorded_at >= $monthAgo) ?? $history->first();
        $current = (int) $product->price;

        if ((int) $oldest->price === 0) {
            return 0.0;
        }

        return round(($current - (int) $oldest->price) / (int) $oldest->price * 100, 1);
    }

    public function change(Product $product): string
    {
        $value = $this->changeValue($product);

        return ($value > 0 ? '+' : '').number_format($value, 1, ',', ' ').'%';
    }

    /**
     * @return array{min: int, max: int}
     */
    public function range(Product $product): array
    {
        $history = $product->priceHistories()->orderBy('recorded_at')->get();

        if ($history->isEmpty()) {
            return ['min' => (int) $product->price, 'max' => (int) $product->price];
        }

        return [
            'min' => (int) $history->min('price'),
            'max' => (int) $history->max('price'),
        ];
    }

    /**
     * @return array<string, int>
     */
    protected function getViewData(): array
    {
        $query = Product::query()->whereHas('priceHistories');

        return [
            'periodLabel' => mb_strtolower(PeriodFilter::fromRequest()->label()),
            'productsCount' => (clone $query)->count(),
            'averagePrice' => (int) (clone $query)->avg('price'),
            'updatedToday' => (clone $query)
                ->whereHas('priceHistories', fn (Builder $history): Builder => $history->whereDate('recorded_at', now()))
                ->count(),
        ];
    }
}
