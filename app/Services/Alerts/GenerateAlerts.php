<?php

declare(strict_types=1);

namespace App\Services\Alerts;

use App\Enums\AlertSeverity;
use App\Enums\AlertType;
use App\Enums\SellerRole;
use App\Models\AdCampaign;
use App\Models\AdCampaignStat;
use App\Models\Alert;
use App\Models\MarketplaceAccount;
use App\Models\PriceHistory;
use App\Models\Product;
use App\Models\Review;
use App\Models\Seller;
use App\Models\Stock;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;

final class GenerateAlerts
{
    /**
     * @return array{created: int, updated: int, resolved: int}
     */
    public function forSeller(Seller $seller): array
    {
        $created = 0;
        $updated = 0;
        $resolved = 0;
        $criticalAlerts = collect();

        foreach ($this->rules($seller) as $type => $rule) {
            /** @var array{items: list<array<string, mixed>>, entityType: string} $result */
            $result = $rule();

            $touched = [];

            foreach ($result['items'] as $item) {
                $alert = $this->upsert($seller, AlertType::from($type), $result['entityType'], $item);

                $touched[] = $alert->id;

                if ($alert->wasRecentlyCreated) {
                    $created++;

                    if ($alert->severity === AlertSeverity::Critical) {
                        $criticalAlerts->push($alert);
                    }
                } else {
                    $updated++;
                }
            }

            $resolved += Alert::query()
                ->where('seller_id', $seller->id)
                ->where('type', $type)
                ->whereNull('resolved_at')
                ->when($touched !== [], fn ($query) => $query->whereNotIn('id', $touched))
                ->update(['resolved_at' => now()]);
        }

        $this->notifyOwners($seller, $criticalAlerts);

        return ['created' => $created, 'updated' => $updated, 'resolved' => $resolved];
    }

    /**
     * @param  Collection<int, Alert>  $alerts
     */
    private function notifyOwners(Seller $seller, Collection $alerts): void
    {
        if ($alerts->isEmpty()) {
            return;
        }

        $users = $seller->users()
            ->wherePivot('role', SellerRole::Owner->value)
            ->get();

        if ($users->isEmpty()) {
            return;
        }

        Notification::make()
            ->title('Критичные алерты: '.$alerts->count())
            ->body($alerts->take(3)->pluck('title')->implode(' · '))
            ->danger()
            ->sendToDatabase($users);
    }

    /**
     * @return array<string, callable(): array{items: list<array<string, mixed>>, entityType: string}>
     */
    private function rules(Seller $seller): array
    {
        return [
            AlertType::StockLow->value => fn (): array => [
                'entityType' => 'product',
                'items' => $this->stockItems($seller),
            ],
            AlertType::SyncError->value => fn (): array => [
                'entityType' => 'account',
                'items' => $this->syncErrorItems($seller),
            ],
            AlertType::AdDrr->value => fn (): array => [
                'entityType' => 'account',
                'items' => $this->adDrrItems($seller),
            ],
            AlertType::ReviewUnanswered->value => fn (): array => [
                'entityType' => 'seller',
                'items' => $this->reviewItems($seller),
            ],
            AlertType::PriceDrop->value => fn (): array => [
                'entityType' => 'product',
                'items' => $this->priceDropItems($seller),
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function stockItems(Seller $seller): array
    {
        $rows = Stock::query()
            ->where('seller_id', $seller->id)
            ->where('days_of_stock', '<', 7)
            ->with(['product', 'warehouse'])
            ->orderBy('days_of_stock')
            ->limit(50)
            ->get();

        return $rows->map(function (Stock $stock): array {
            $days = (int) round((float) $stock->days_of_stock);
            $product = $stock->product;

            return [
                'severity' => $days < 3 ? AlertSeverity::Critical : AlertSeverity::Warning,
                'title' => sprintf('%s — остаток на %d дн.', $product?->name ?? 'Товар', $days),
                'description' => sprintf(
                    'Склад: %s · остаток %d шт. Пора создать поставку.',
                    $stock->warehouse?->name ?? '—',
                    (int) $stock->available_quantity,
                ),
                'entity_id' => $stock->product_id,
                'action_url' => '/stocks',
                'sort' => $days,
            ];
        })->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function syncErrorItems(Seller $seller): array
    {
        $accounts = MarketplaceAccount::query()
            ->where('seller_id', $seller->id)
            ->where(fn ($query) => $query->where('sync_status', 'failed')->orWhereNotNull('last_error'))
            ->get();

        return $accounts->map(fn (MarketplaceAccount $account): array => [
            'severity' => AlertSeverity::Critical,
            'title' => $account->name.': ошибка синхронизации',
            'description' => (string) ($account->last_error ?? 'Последний запуск завершился ошибкой.'),
            'entity_id' => $account->id,
            'action_url' => '/marketplace-accounts',
            'sort' => 0,
        ])->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function adDrrItems(Seller $seller): array
    {
        $rows = AdCampaignStat::query()
            ->where('seller_id', $seller->id)
            ->where('date', '>=', CarbonImmutable::now()->subDays(30)->toDateString())
            ->selectRaw('ad_campaign_id, sum(spend) as spend, sum(revenue) as revenue')
            ->groupBy('ad_campaign_id')
            ->get();

        $items = [];

        foreach ($rows as $row) {
            $revenue = (int) $row->revenue;
            $spend = (int) $row->spend;

            if ($revenue <= 0 || $spend <= 0) {
                continue;
            }

            $drr = $spend / $revenue * 100;

            if ($drr < 25) {
                continue;
            }

            $campaign = AdCampaign::query()->find($row->ad_campaign_id);

            $items[] = [
                'severity' => $drr >= 40 ? AlertSeverity::Critical : AlertSeverity::Warning,
                'title' => sprintf('%s: ДРР %.1f%%', $campaign?->name ?? 'Кампания', $drr),
                'description' => sprintf('Расход %s ₽ · выручка %s ₽ за 30 дней.', number_format($spend / 100, 0, ',', ' '), number_format($revenue / 100, 0, ',', ' ')),
                'entity_id' => (int) $row->ad_campaign_id,
                'action_url' => '/advertising',
                'sort' => $drr,
            ];
        }

        return $items;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function reviewItems(Seller $seller): array
    {
        $unanswered = Review::query()
            ->where('seller_id', $seller->id)
            ->whereNull('answered_at')
            ->count();

        if ($unanswered === 0) {
            return [];
        }

        return [[
            'severity' => $unanswered >= 10 ? AlertSeverity::Critical : AlertSeverity::Warning,
            'title' => sprintf('%d отзывов без ответа', $unanswered),
            'description' => 'Ответьте покупателям, чтобы не терять рейтинг карточки.',
            'entity_id' => $seller->id,
            'action_url' => '/reviews',
            'sort' => $unanswered,
        ]];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function priceDropItems(Seller $seller): array
    {
        $products = Product::query()
            ->where('seller_id', $seller->id)
            ->where('price', '>', 0)
            ->with(['priceHistories' => fn ($query) => $query->orderBy('recorded_at')->limit(50)])
            ->limit(100)
            ->get();

        $items = [];

        foreach ($products as $product) {
            /** @var Collection<int, PriceHistory> $history */
            $history = $product->priceHistories;

            if ($history->count() < 2) {
                continue;
            }

            $oldest = $history->first();
            $current = (int) $product->price;

            if ((int) $oldest->price <= 0) {
                continue;
            }

            $drop = round(($current - (int) $oldest->price) / (int) $oldest->price * 100, 1);

            if ($drop > -10) {
                continue;
            }

            $items[] = [
                'severity' => $drop <= -20 ? AlertSeverity::Critical : AlertSeverity::Warning,
                'title' => sprintf('%s: цена упала на %.1f%%', $product->name, abs($drop)),
                'description' => sprintf('Было %s ₽ · сейчас %s ₽.', number_format((int) $oldest->price / 100, 0, ',', ' '), number_format($current / 100, 0, ',', ' ')),
                'entity_id' => $product->id,
                'action_url' => '/prices',
                'sort' => $drop,
            ];
        }

        return $items;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function upsert(Seller $seller, AlertType $type, string $entityType, array $item): Alert
    {
        $keys = [
            'seller_id' => $seller->id,
            'type' => $type->value,
            'entity_type' => $entityType,
            'entity_id' => $item['entity_id'] ?? null,
        ];

        $attributes = [
            'severity' => $item['severity'] ?? AlertSeverity::Warning,
            'title' => (string) ($item['title'] ?? $type->label()),
            'description' => $item['description'] ?? null,
            'action_url' => $item['action_url'] ?? null,
        ];

        $alert = Alert::query()
            ->where($keys)
            ->whereNull('resolved_at')
            ->first();

        if ($alert !== null) {
            $alert->update($attributes);

            return $alert;
        }

        return Alert::query()->create([...$keys, ...$attributes, 'is_read' => false]);
    }
}
