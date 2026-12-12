<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AdCampaign;
use App\Models\AdCampaignStat;
use App\Models\MarketplaceAccount;
use App\Models\PriceHistory;
use App\Models\Product;
use App\Models\Review;
use App\Models\Seller;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

final class P1Seeder extends Seeder
{
    private const REVIEW_TEXTS = [
        5 => [
            'Отличный товар, всё как на фото. Пришло быстро, упаковано аккуратно.',
            'Беру второй раз, качество стабильное. Рекомендую.',
            'Пользуемся месяц — никаких нареканий, размер соответствует.',
        ],
        4 => [
            'В целом хорошее качество, но упаковка была немного помята.',
            'Товар понравился, цвет чуть темнее, чем на фото.',
            'Всё хорошо, но доставка задержалась на два дня.',
        ],
        3 => [
            'Средний вариант за свои деньги. Есть небольшие замечания к пошиву.',
            'Ожидал большего, но пользоваться можно.',
        ],
        2 => [
            'Пришло с царапиной, поддержка отвечает медленно.',
            'Размер не совпал с описанием, придётся возвращать.',
        ],
        1 => [
            'Брак: шов разошёлся после первой стирки.',
        ],
    ];

    public function run(): void
    {
        $seller = Seller::query()
            ->where('public_id', (string) config('polka.demo.seller_public_id'))
            ->first()
            ?? Seller::query()->where('is_demo', true)->first();

        if (! $seller) {
            return;
        }

        $accounts = MarketplaceAccount::query()
            ->where('seller_id', $seller->id)
            ->orderBy('id')
            ->get();

        $products = Product::query()
            ->where('seller_id', $seller->id)
            ->orderBy('id')
            ->limit(10)
            ->get();

        if ($products->isEmpty() || $accounts->isEmpty()) {
            return;
        }

        if (! PriceHistory::query()->where('seller_id', $seller->id)->exists()) {
            $this->seedPriceHistory($seller, $products);
        }

        if (! Review::query()->where('seller_id', $seller->id)->exists()) {
            $this->seedReviews($seller, $accounts, $products);
        }

        if (! AdCampaign::query()->where('seller_id', $seller->id)->exists()) {
            $this->seedCampaigns($seller, $accounts);
        }
    }

    /**
     * @param  Collection<int, Product>  $products
     */
    private function seedPriceHistory(Seller $seller, $products): void
    {
        $today = CarbonImmutable::today();

        foreach ($products as $index => $product) {
            $base = max(1, (int) $product->price);
            $rows = [];

            for ($day = 59; $day >= 0; $day -= 5) {
                $drift = 1 + (sin(($day + $index * 7) / 11) * 0.06) + (($day > 30 ? -1 : 1) * 0.02);

                $rows[] = [
                    'seller_id' => $seller->id,
                    'product_id' => $product->id,
                    'price' => (int) round($base * $drift),
                    'old_price' => (int) round($base * 1.2),
                    'source' => 'seed',
                    'recorded_at' => $today->subDays($day)->setTime(9, 00),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            PriceHistory::query()->insert($rows);
        }
    }

    /**
     * @param  Collection<int, MarketplaceAccount>  $accounts
     * @param  Collection<int, Product>  $products
     */
    private function seedReviews(Seller $seller, $accounts, $products): void
    {
        $account = $accounts->first();
        $today = CarbonImmutable::today();
        $index = 0;

        foreach (self::REVIEW_TEXTS as $rating => $texts) {
            foreach ($texts as $text) {
                $product = $products[$index % $products->count()];
                $index++;

                $answered = $index % 5 === 0;

                Review::query()->create([
                    'seller_id' => $seller->id,
                    'marketplace_account_id' => $account?->id,
                    'product_id' => $product->id,
                    'external_id' => 'seed-review-'.$index,
                    'author' => 'Покупатель '.$index,
                    'rating' => $rating,
                    'text' => $text,
                    'sentiment' => $rating >= 4 ? 'positive' : ($rating === 3 ? 'neutral' : 'negative'),
                    'published_at' => $today->subDays($index)->setTime(12, 20),
                    'answered_at' => $answered ? $today->subDays($index)->setTime(15, 0) : null,
                    'answer' => $answered ? 'Спасибо за отзыв! Передали пожелание команде.' : null,
                ]);
            }
        }
    }

    /**
     * @param  Collection<int, MarketplaceAccount>  $accounts
     */
    private function seedCampaigns(Seller $seller, $accounts): void
    {
        $definitions = [
            ['Озон · Поиск', 'search', 'active', 150_000, 'ozon'],
            ['Озон · Трафареты', 'search', 'paused', 90_000, 'ozon'],
            ['WB · Автоматическая', 'auto', 'active', 120_000, 'wildberries'],
            ['WB · Поиск', 'search', 'active', 80_000, 'wildberries'],
        ];

        $today = CarbonImmutable::today();

        foreach ($definitions as $position => $definition) {
            $account = $accounts->first(
                fn (MarketplaceAccount $candidate): bool => $candidate->marketplace?->code === $definition[4],
            ) ?? $accounts[$position % $accounts->count()];

            $campaign = AdCampaign::query()->create([
                'seller_id' => $seller->id,
                'marketplace_account_id' => $account->id,
                'external_id' => 'seed-campaign-'.($position + 1),
                'name' => $definition[0],
                'type' => $definition[1],
                'status' => $definition[2],
                'daily_budget' => $definition[3],
            ]);

            $rows = [];

            for ($day = 29; $day >= 0; $day -= 1) {
                $wave = 1 + sin(($day + $position * 5) / 4) * 0.35;
                $clicks = (int) round((40 + $position * 15) * $wave);
                $impressions = $clicks * (18 + $position * 4);
                $spend = $clicks * (4_800 + $position * 400);
                $orders = (int) round($clicks * (0.14 + $position * 0.01));
                $revenue = $orders * (195_000 + $position * 15_000);

                $rows[] = [
                    'seller_id' => $seller->id,
                    'ad_campaign_id' => $campaign->id,
                    'date' => $today->subDays($day)->toDateString(),
                    'impressions' => $impressions,
                    'clicks' => $clicks,
                    'spend' => $spend,
                    'revenue' => $revenue,
                    'orders_count' => $orders,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            AdCampaignStat::query()->insert($rows);
        }
    }
}
