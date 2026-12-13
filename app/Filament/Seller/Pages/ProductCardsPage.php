<?php

declare(strict_types=1);

namespace App\Filament\Seller\Pages;

use App\Models\Marketplace;
use App\Models\Product;
use App\Models\Seller;
use App\Services\Catalog\CardQuality;
use App\Support\Navigation\PolkaIcons;
use App\Support\Ui\MarketplaceDot;
use App\Support\Ui\ProductThumb;
use App\Support\Ui\Ring;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;

final class ProductCardsPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $title = 'Карточки';

    protected static ?string $navigationLabel = 'Карточки';

    protected static ?string $slug = 'product-cards';

    protected static \UnitEnum|string|null $navigationGroup = 'Инструменты';

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.seller.product-cards';

    /** @var array<int, array<string, mixed>> */
    private array $qualityCache = [];

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return PolkaIcons::cards();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Product::query()->with(['category', 'marketplace']))
            ->columns([
                TextColumn::make('thumb')
                    ->label('')
                    ->html()
                    ->getStateUsing(fn (Product $product) => ProductThumb::html($product))
                    ->width('52px'),
                TextColumn::make('name')
                    ->label('Товар')
                    ->searchable()
                    ->limit(45)
                    ->description(fn (Product $product) => MarketplaceDot::html(
                        $product->marketplace?->code,
                        ($product->marketplace?->name ?? '—').' · '.(string) $product->external_sku,
                    )),
                TextColumn::make('percent')
                    ->label('Заполненность')
                    ->alignCenter()
                    ->getStateUsing(fn (Product $product): string => $this->quality($product)['percent'].'%')
                    ->color(fn (Product $product): string => $this->qualityColor($product)),
                TextColumn::make('score')
                    ->label('Качество МП')
                    ->alignCenter()
                    ->getStateUsing(fn (Product $product): string => $this->quality($product)['score'] > 0
                        ? $this->quality($product)['score'].' / 100'
                        : '—')
                    ->color(fn (Product $product): string => match (true) {
                        $this->quality($product)['score'] >= 80 => 'success',
                        $this->quality($product)['score'] >= 60 => 'warning',
                        $this->quality($product)['score'] > 0 => 'danger',
                        default => 'gray',
                    })
                    ->toggleable(),
                TextColumn::make('rating')
                    ->label('Рейтинг карточки')
                    ->alignCenter()
                    ->html()
                    ->getStateUsing(fn (Product $product) => Ring::html(
                        $this->quality($product)['rating'],
                        $this->quality($product)['status'],
                    )),
                TextColumn::make('hints')
                    ->label('Проблемы')
                    ->alignCenter()
                    ->getStateUsing(fn (Product $product): string => (string) count($this->quality($product)['hints']))
                    ->badge()
                    ->color(fn (Product $product): string => $this->quality($product)['hints'] === [] ? 'success' : 'warning')
                    ->toggleable(),
                TextColumn::make('category.name')
                    ->label('Категория')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name')
            ->paginated([25, 50, 100])
            ->filters([
                SelectFilter::make('marketplace_id')
                    ->label('Маркетплейс')
                    ->options(fn (): array => Marketplace::query()->pluck('name', 'id')->all()),
                TernaryFilter::make('image_url')
                    ->label('Главное фото')
                    ->placeholder('Все')
                    ->trueLabel('Есть фото')
                    ->falseLabel('Без фото')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNotNull('image_url'),
                        false: fn (Builder $query): Builder => $query->whereNull('image_url'),
                    ),
                TernaryFilter::make('brand')
                    ->label('Бренд')
                    ->placeholder('Все')
                    ->trueLabel('С брендом')
                    ->falseLabel('Без бренда')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNotNull('brand')->where('brand', '!=', ''),
                        false: fn (Builder $query): Builder => $query->where(fn (Builder $inner): Builder => $inner->whereNull('brand')->orWhere('brand', '')),
                    ),
            ])
            ->actions([
                Action::make('details')
                    ->label('Разбор')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->modalHeading('Разбор карточки')
                    ->modalWidth('3xl')
                    ->modalSubmitAction(false)
                    ->modalContent(fn (Product $product) => view('filament.seller.product-card-details', [
                        'product' => $product,
                        'quality' => $this->quality($product),
                    ])),
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function quality(Product $product): array
    {
        return $this->qualityCache[$product->id] ??= app(CardQuality::class)->for($product);
    }

    public function qualityColor(Product $product): string
    {
        return match (true) {
            $this->quality($product)['percent'] >= 80 => 'success',
            $this->quality($product)['percent'] >= 50 => 'warning',
            default => 'danger',
        };
    }

    /**
     * @return array<string, int|float>
     */
    protected function getViewData(): array
    {
        $seller = Filament::getTenant();
        $sellerId = $seller instanceof Seller ? $seller->id : 0;

        $products = Product::query()
            ->where('seller_id', $sellerId)
            ->get();

        $service = app(CardQuality::class);
        $ratings = [];
        $bad = 0;

        foreach ($products as $product) {
            $quality = $service->for($product);
            $ratings[] = $quality['rating'];

            if ($quality['status'] === 'bad') {
                $bad++;
            }
        }

        return [
            'cardsCount' => count($ratings),
            'averageRating' => $ratings === [] ? 0 : (int) round(array_sum($ratings) / count($ratings)),
            'badCards' => $bad,
            'withoutPhoto' => Product::query()->where('seller_id', $sellerId)->whereNull('image_url')->count(),
            'withoutBrand' => Product::query()
                ->where('seller_id', $sellerId)
                ->where(fn (Builder $query): Builder => $query->whereNull('brand')->orWhere('brand', ''))
                ->count(),
        ];
    }
}
