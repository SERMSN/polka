<?php

declare(strict_types=1);

namespace App\Services\Marketplace;

use App\Enums\DeliveryType;
use App\Enums\FinanceTransactionType;
use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\SyncStatus;
use App\Enums\SyncType;
use App\Models\FinanceTransaction;
use App\Models\MarketplaceAccount;
use App\Models\MarketplaceCategory;
use App\Models\MarketplaceRawPayload;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PriceHistory;
use App\Models\Product;
use App\Models\SyncRun;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Throwable;

final class SyncMarketplaceAccount
{
    public function __construct(
        private readonly MarketplaceClientFactory $clients,
    ) {}

    public function run(MarketplaceAccount $account, ?CarbonImmutable $from = null, ?CarbonImmutable $to = null): SyncRun
    {
        $to ??= CarbonImmutable::now();
        $from ??= $this->windowStart($account, $to);

        $run = SyncRun::query()->create([
            'seller_id' => $account->seller_id,
            'marketplace_account_id' => $account->id,
            'type' => SyncType::Full,
            'status' => SyncStatus::Running,
            'started_at' => now(),
        ]);

        $account->forceFill([
            'sync_status' => SyncStatus::Running->value,
            'last_error' => null,
        ])->save();

        try {
            $client = $this->clients->for($account);
            $connection = $client->testConnection($account);

            if (! $connection->ok) {
                throw new \RuntimeException($connection->message);
            }

            $snapshot = $client->snapshot($account, $from, $to);

            DB::transaction(function () use ($account, $snapshot): void {
                $categoryId = MarketplaceCategory::query()
                    ->where('marketplace_id', $account->marketplace_id)
                    ->value('id');

                $productsBySku = [];

                foreach ($snapshot->products as $remote) {
                    $product = Product::withoutGlobalScopes()->firstOrNew([
                        'seller_id' => $account->seller_id,
                        'marketplace_account_id' => $account->id,
                        'external_product_id' => $remote->externalId,
                    ]);

                    $previousPrice = $product->exists ? (int) $product->price : null;

                    $product->fill([
                        'marketplace_id' => $account->marketplace_id,
                        'category_id' => $categoryId,
                        'external_sku' => $remote->sku,
                        'name' => $remote->name,
                        'status' => ProductStatus::Active,
                        'price' => $remote->price,
                        'old_price' => $remote->price,
                        'cost_price' => (int) round($remote->price * 0.42),
                        'commission_rate' => 20,
                        'logistics_cost' => 20_000,
                        'currency' => 'RUB',
                        'source_updated_at' => now(),
                    ])->save();

                    if ($previousPrice !== (int) $remote->price) {
                        PriceHistory::query()->create([
                            'seller_id' => $account->seller_id,
                            'product_id' => $product->id,
                            'price' => (int) $remote->price,
                            'old_price' => (int) $remote->price,
                            'source' => 'sync',
                            'recorded_at' => now(),
                        ]);
                    }

                    $productsBySku[$remote->sku] = $product->id;
                }

                foreach ($snapshot->orders as $remote) {
                    $order = Order::withoutGlobalScopes()->updateOrCreate(
                        [
                            'marketplace_account_id' => $account->id,
                            'external_order_id' => $remote->externalId,
                        ],
                        [
                            'seller_id' => $account->seller_id,
                            'marketplace_id' => $account->marketplace_id,
                            'order_number' => $remote->externalId,
                            'status' => $this->orderStatus($remote->status),
                            'delivery_type' => $this->deliveryType($remote->deliveryType),
                            'ordered_at' => CarbonImmutable::parse($remote->orderedAt),
                            'currency' => 'RUB',
                            'total_amount' => $remote->total,
                            'commission_amount' => $remote->commission,
                            'logistics_amount' => $remote->logistics,
                            'is_return' => in_array($remote->status, ['returned', 'cancelled'], true),
                            'source_updated_at' => now(),
                        ],
                    );

                    foreach ($remote->items as $item) {
                        OrderItem::withoutGlobalScopes()->updateOrCreate(
                            [
                                'order_id' => $order->id,
                                'external_sku' => $item->sku,
                            ],
                            [
                                'seller_id' => $account->seller_id,
                                'product_id' => $productsBySku[$item->sku] ?? null,
                                'quantity' => $item->quantity,
                                'unit_price' => $item->price,
                                'total_price' => $item->price * $item->quantity,
                            ],
                        );
                    }
                }

                foreach ($snapshot->finance as $remote) {
                    FinanceTransaction::withoutGlobalScopes()->updateOrCreate(
                        [
                            'marketplace_account_id' => $account->id,
                            'external_id' => $remote->externalId,
                        ],
                        [
                            'seller_id' => $account->seller_id,
                            'type' => $this->financeType($remote->type),
                            'amount' => $remote->amount,
                            'currency' => 'RUB',
                            'occurred_at' => CarbonImmutable::parse($remote->occurredAt),
                            'description' => $remote->type,
                            'raw_payload' => $remote->toArray(),
                        ],
                    );
                }

                MarketplaceRawPayload::query()->create([
                    'seller_id' => $account->seller_id,
                    'marketplace_account_id' => $account->id,
                    'entity_type' => 'snapshot',
                    'external_id' => 'fake-'.now()->format('YmdHis'),
                    'payload' => [
                        'products' => array_map(fn ($item): array => $item->toArray(), $snapshot->products),
                        'orders' => array_map(fn ($item): array => $item->toArray(), $snapshot->orders),
                        'finance' => array_map(fn ($item): array => $item->toArray(), $snapshot->finance),
                    ],
                    'received_at' => now(),
                ]);
            });

            $stats = [
                'products' => $snapshot->products === [] ? 0 : count($snapshot->products),
                'orders' => $snapshot->orders === [] ? 0 : count($snapshot->orders),
                'finance' => $snapshot->finance === [] ? 0 : count($snapshot->finance),
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
            ];

            $run->update([
                'status' => SyncStatus::Success,
                'finished_at' => now(),
                'stats' => $stats,
            ]);

            $cursors = $account->sync_cursors ?? [];
            $cursors['products'] = now()->toIso8601String();

            if ($snapshot->orders !== []) {
                $latestOrder = collect($snapshot->orders)->sortByDesc('orderedAt')->first();
                $cursors['orders'] = $this->advanceCursor($cursors['orders'] ?? null, $latestOrder?->orderedAt);
            }

            if ($snapshot->finance !== []) {
                $latestFinance = collect($snapshot->finance)->sortByDesc('occurredAt')->first();
                $cursors['finance'] = $this->advanceCursor($cursors['finance'] ?? null, $latestFinance?->occurredAt);
            }

            $account->forceFill([
                'sync_status' => SyncStatus::Success->value,
                'sync_cursors' => $cursors,
                'last_checked_at' => now(),
                'last_sync_at' => now(),
                'last_success_at' => now(),
                'last_error' => null,
            ])->save();

            return $run;
        } catch (Throwable $exception) {
            $run->update([
                'status' => SyncStatus::Failed,
                'finished_at' => now(),
                'error_message' => $exception->getMessage(),
            ]);

            $account->forceFill([
                'sync_status' => SyncStatus::Failed->value,
                'last_checked_at' => now(),
                'last_sync_at' => now(),
                'last_error' => $exception->getMessage(),
            ])->save();

            throw $exception;
        }
    }

    private function windowStart(MarketplaceAccount $account, CarbonImmutable $to): CarbonImmutable
    {
        $cursors = $account->sync_cursors ?? [];
        $dates = array_filter([
            $cursors['orders'] ?? null,
            $cursors['finance'] ?? null,
        ]);

        if ($dates === []) {
            return $to->subDays(90)->startOfDay();
        }

        $earliest = collect($dates)
            ->map(fn (string $value): CarbonImmutable => CarbonImmutable::parse($value))
            ->min();

        $from = $earliest->subDay()->startOfDay();

        return $from->greaterThan($to) ? $to->startOfDay() : $from;
    }

    private function advanceCursor(?string $current, ?string $candidate): ?string
    {
        if ($candidate === null) {
            return $current;
        }

        if ($current === null) {
            return $candidate;
        }

        return CarbonImmutable::parse($candidate)->greaterThan(CarbonImmutable::parse($current))
            ? $candidate
            : $current;
    }

    private function orderStatus(string $status): OrderStatus
    {
        return match (mb_strtolower($status)) {
            'delivered' => OrderStatus::Delivered,
            'shipped', 'shipping' => OrderStatus::Shipped,
            'cancelled', 'canceled' => OrderStatus::Cancelled,
            'returned' => OrderStatus::Returned,
            'assembled' => OrderStatus::Assembled,
            default => OrderStatus::Pending,
        };
    }

    private function deliveryType(string $type): DeliveryType
    {
        return match (mb_strtolower($type)) {
            'fbo' => DeliveryType::Fbo,
            'dbs' => DeliveryType::Dbs,
            'rfbs' => DeliveryType::Rfbs,
            default => DeliveryType::Fbs,
        };
    }

    private function financeType(string $type): FinanceTransactionType
    {
        return match (mb_strtolower($type)) {
            'sale', 'operationagentdeliveredtocustomer' => FinanceTransactionType::Sale,
            'commission' => FinanceTransactionType::Commission,
            'logistics', 'delivery' => FinanceTransactionType::Logistics,
            'storage' => FinanceTransactionType::Storage,
            'refund', 'return' => FinanceTransactionType::Refund,
            'penalty' => FinanceTransactionType::Penalty,
            'payout' => FinanceTransactionType::Payout,
            default => FinanceTransactionType::Adjustment,
        };
    }
}
