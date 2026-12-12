<?php

declare(strict_types=1);

namespace App\Services\Marketplace;

use App\Models\FinanceTransaction;
use App\Models\MarketplaceAccount;
use App\Models\MarketplaceReconciliation;
use App\Models\Order;
use App\Models\Product;
use Carbon\CarbonImmutable;
use Throwable;

final class ReconcileMarketplaceAccount
{
    public function __construct(
        private readonly MarketplaceClientFactory $clients,
    ) {}

    public function run(MarketplaceAccount $account, CarbonImmutable $from, CarbonImmutable $to): MarketplaceReconciliation
    {
        $record = MarketplaceReconciliation::query()->create([
            'seller_id' => $account->seller_id,
            'marketplace_account_id' => $account->id,
            'period_from' => $from->toDateString(),
            'period_to' => $to->toDateString(),
            'status' => 'running',
            'started_at' => now(),
        ]);

        try {
            $snapshot = $this->clients->for($account)->snapshot($account, $from, $to);

            $expectedProductIds = array_map(fn ($product): string => $product->externalId, $snapshot->products);
            $expectedOrderIds = array_map(fn ($order): string => $order->externalId, $snapshot->orders);
            $expectedFinanceIds = array_map(fn ($transaction): string => $transaction->externalId, $snapshot->finance);

            $actualProductIds = Product::withoutGlobalScopes()
                ->where('marketplace_account_id', $account->id)
                ->whereIn('external_product_id', $expectedProductIds)
                ->pluck('external_product_id')
                ->all();

            $actualOrderIds = Order::withoutGlobalScopes()
                ->where('marketplace_account_id', $account->id)
                ->whereIn('external_order_id', $expectedOrderIds)
                ->pluck('external_order_id')
                ->all();

            $actualFinanceIds = FinanceTransaction::withoutGlobalScopes()
                ->where('marketplace_account_id', $account->id)
                ->whereIn('external_id', $expectedFinanceIds)
                ->pluck('external_id')
                ->all();

            $expectedOrderTotal = array_sum(array_map(fn ($order): int => $order->total, $snapshot->orders));
            $actualOrderTotal = (int) Order::withoutGlobalScopes()
                ->where('marketplace_account_id', $account->id)
                ->whereIn('external_order_id', $expectedOrderIds)
                ->sum('total_amount');

            $expectedFinanceTotal = array_sum(array_map(fn ($transaction): int => $transaction->amount, $snapshot->finance));
            $actualFinanceTotal = (int) FinanceTransaction::withoutGlobalScopes()
                ->where('marketplace_account_id', $account->id)
                ->whereIn('external_id', $expectedFinanceIds)
                ->sum('amount');

            $stats = [
                'products' => $this->stats($expectedProductIds, $actualProductIds),
                'orders' => [
                    ...$this->stats($expectedOrderIds, $actualOrderIds),
                    'expected_total' => $expectedOrderTotal,
                    'actual_total' => $actualOrderTotal,
                ],
                'finance' => [
                    ...$this->stats($expectedFinanceIds, $actualFinanceIds),
                    'expected_total' => $expectedFinanceTotal,
                    'actual_total' => $actualFinanceTotal,
                ],
            ];

            $hasDifferences = $this->hasDifferences($stats);

            $record->update([
                'status' => $hasDifferences ? 'partial' : 'success',
                'stats' => $stats,
                'discrepancies' => [
                    'products' => ['missing' => $stats['products']['missing'], 'extra' => $stats['products']['extra']],
                    'orders' => ['missing' => $stats['orders']['missing'], 'extra' => $stats['orders']['extra']],
                    'finance' => ['missing' => $stats['finance']['missing'], 'extra' => $stats['finance']['extra']],
                ],
                'finished_at' => now(),
            ]);

            return $record;
        } catch (Throwable $exception) {
            $record->update([
                'status' => 'failed',
                'error_message' => $exception->getMessage(),
                'finished_at' => now(),
            ]);

            throw $exception;
        }
    }

    /**
     * @param  list<string>  $expected
     * @param  list<string>  $actual
     * @return array{expected: int, actual: int, missing: list<string>, extra: list<string>}
     */
    private function stats(array $expected, array $actual): array
    {
        return [
            'expected' => count($expected),
            'actual' => count($actual),
            'missing' => array_values(array_diff($expected, $actual)),
            'extra' => array_values(array_diff($actual, $expected)),
        ];
    }

    /**
     * @param  array<string, array<string, mixed>>  $stats
     */
    private function hasDifferences(array $stats): bool
    {
        foreach ($stats as $domain => $row) {
            if (($row['missing'] ?? []) !== [] || ($row['extra'] ?? []) !== []) {
                return true;
            }

            if (isset($row['expected_total'], $row['actual_total']) && $row['expected_total'] !== $row['actual_total']) {
                return true;
            }
        }

        return false;
    }
}
