<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Marketplace;
use App\Models\MarketplaceAccount;
use App\Models\Order;
use App\Models\Seller;
use App\Services\Marketplace\ReconcileMarketplaceAccount;
use App\Services\Marketplace\SyncMarketplaceAccount;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class MarketplaceReconciliationTest extends TestCase
{
    use RefreshDatabase;

    public function test_reconciliation_succeeds_after_sync(): void
    {
        [$account] = $this->account();
        $to = CarbonImmutable::now();
        $from = $to->subDays(90);

        app(SyncMarketplaceAccount::class)->run($account, $from, $to);
        $result = app(ReconcileMarketplaceAccount::class)->run($account, $from, $to);

        $this->assertSame('success', $result->status);
        $this->assertSame(4, $result->stats['products']['expected']);
        $this->assertSame(4, $result->stats['products']['actual']);
        $this->assertSame(3, $result->stats['orders']['actual']);
        $this->assertSame(3, $result->stats['finance']['actual']);
    }

    public function test_reconciliation_detects_missing_order(): void
    {
        [$account] = $this->account();
        $to = CarbonImmutable::now();
        $from = $to->subDays(90);

        app(SyncMarketplaceAccount::class)->run($account, $from, $to);
        Order::withoutGlobalScopes()->where('marketplace_account_id', $account->id)->firstOrFail()->delete();

        $result = app(ReconcileMarketplaceAccount::class)->run($account, $from, $to);

        $this->assertSame('partial', $result->status);
        $this->assertNotEmpty($result->stats['orders']['missing']);
    }

    /**
     * @return array{0: MarketplaceAccount}
     */
    private function account(): array
    {
        $seller = Seller::factory()->active()->create();
        $marketplace = Marketplace::factory()->create(['code' => 'ozon', 'name' => 'Ozon']);
        $account = MarketplaceAccount::factory()->create([
            'seller_id' => $seller->id,
            'marketplace_id' => $marketplace->id,
            'external_client_id' => 'reconcile-ozon-test',
            'environment' => 'fake',
        ]);

        return [$account];
    }
}
