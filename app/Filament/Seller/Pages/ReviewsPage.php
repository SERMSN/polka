<?php

declare(strict_types=1);

namespace App\Filament\Seller\Pages;

use App\Models\Review;
use App\Support\Ui\MarketplaceDot;
use App\Models\Seller;
use App\Support\Navigation\PolkaIcons;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;

final class ReviewsPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $title = 'Отзывы';

    protected static ?string $navigationLabel = 'Отзывы';

    protected static ?string $slug = 'reviews';

    protected static ?int $navigationSort = 50;

    protected string $view = 'filament.seller.reviews';

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return PolkaIcons::reviews();
    }

    public static function getNavigationBadge(): ?string
    {
        $seller = Filament::getTenant();

        if (! $seller instanceof Seller) {
            return null;
        }

        $count = Review::query()
            ->where('seller_id', $seller->id)
            ->whereNull('answered_at')
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'danger';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Review::query()->with(['product', 'account.marketplace']))
            ->columns([
                TextColumn::make('product.name')
                    ->label('Товар')
                    ->searchable()
                    ->limit(40)
                    ->description(fn (Review $review) => MarketplaceDot::html(
                        $review->account?->marketplace?->code,
                        ($review->account?->marketplace?->name ?? '—').' · '.(string) $review->product?->external_sku,
                    )),
                TextColumn::make('rating')
                    ->label('Оценка')
                    ->badge()
                    ->formatStateUsing(fn (int $state): string => str_repeat('★', $state).str_repeat('☆', 5 - $state))
                    ->color(fn (int $state): string => match (true) {
                        $state >= 4 => 'success',
                        $state === 3 => 'warning',
                        default => 'danger',
                    }),
                TextColumn::make('text')
                    ->label('Отзыв')
                    ->limit(70)
                    ->wrap(),
                TextColumn::make('answered_at')
                    ->label('Статус')
                    ->badge()
                    ->formatStateUsing(fn (Review $review): string => $review->isAnswered() ? 'Отвечен' : 'Ждёт ответа')
                    ->color(fn (Review $review): string => $review->isAnswered() ? 'success' : 'warning'),
                TextColumn::make('published_at')
                    ->label('Опубликован')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('published_at', 'desc')
            ->paginated([25, 50])
            ->filters([
                SelectFilter::make('rating')
                    ->label('Оценка')
                    ->options([5 => '5 ★', 4 => '4 ★', 3 => '3 ★', 2 => '2 ★', 1 => '1 ★']),
                TernaryFilter::make('answered_at')
                    ->label('Ответ')
                    ->placeholder('Все')
                    ->trueLabel('Отвеченные')
                    ->falseLabel('Ждут ответа')
                    ->queries(
                        true: fn ($query) => $query->whereNotNull('answered_at'),
                        false: fn ($query) => $query->whereNull('answered_at'),
                    ),
            ])
            ->actions([
                Action::make('reply')
                    ->label(fn (Review $review): string => $review->isAnswered() ? 'Изменить ответ' : 'Ответить')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->modalHeading('Ответ на отзыв')
                    ->form([
                        Textarea::make('answer')
                            ->label('Ответ покупателю')
                            ->required()
                            ->rows(4)
                            ->maxLength(1000),
                    ])
                    ->fillForm(fn (Review $review): array => ['answer' => $review->answer])
                    ->action(function (Review $review, array $data): void {
                        $review->update([
                            'answer' => $data['answer'],
                            'answered_at' => now(),
                        ]);

                        Notification::make()
                            ->title('Ответ сохранён')
                            ->body('Отзыв от '.($review->author ?? 'покупателя'))
                            ->success()
                            ->send();
                    }),
            ]);
    }

    /**
     * @return array<string, float|int>
     */
    protected function getViewData(): array
    {
        $query = Review::query();

        $total = (clone $query)->count();
        $unanswered = (clone $query)->whereNull('answered_at')->count();
        $negative = (clone $query)->whereIn('rating', [1, 2])->count();
        $average = $total > 0 ? round((float) (clone $query)->avg('rating'), 1) : 0.0;

        $ratingCounts = Review::query()
            ->selectRaw('rating, COUNT(*) as aggregate')
            ->groupBy('rating')
            ->pluck('aggregate', 'rating')
            ->all();

        $distribution = [];

        foreach ([5, 4, 3, 2, 1] as $rating) {
            $count = (int) ($ratingCounts[$rating] ?? 0);
            $distribution[$rating] = [
                'count' => $count,
                'percent' => $total > 0 ? round($count / $total * 100, 1) : 0.0,
            ];
        }

        return [
            'ratingDistribution' => $distribution,
            'totalReviews' => $total,
            'unansweredReviews' => $unanswered,
            'negativeReviews' => $negative,
            'averageRating' => $average,
        ];
    }
}
