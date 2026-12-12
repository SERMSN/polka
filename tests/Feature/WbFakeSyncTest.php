<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\SyncStatus;
use App\Models\Marketplace;
use App\Models\MarketplaceAccount;
use App\Models\Order;
use App\Models\Product;
use App\Models\Seller;
use App\Services\Marketplace\MarketplaceClientFactory;
use App\Services\Marketplace\ReconcileMarketplaceAccount;
use App\Services\Marketplace\SyncMarketplaceAccount;
use App\Services\Marketplace\Wb\WbFakeClient;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

final class WbFakeSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_fake_wb_client_returns_snapshot(): void
    {
        [$seller, $account] = $this->account('wildberries');

        $client = app(MarketplaceClientFactory::class)->for($account);
        $connection = $client->testConnection($account);
        $snapshot = $client->snapshot($account);

        $this->assertInstanceOf(WbFakeClient::class, $client);
        $this->assertSame('wildberries', $client->code());
        $this->assertTrue($connection->ok);
        $this->assertCount(4, $snapshot->products);
        $this->assertCount(3, $snapshot->orders);
        $this->assertCount(3, $snapshot->finance);
        $this->assertStringStartsWith('WB-FAKE-', $snapshot->products[0]->sku);
    }

    public function test_wb_sync_does_not_touch_ozon_account(): void
    {
        [$seller, $ozon] = $this->account('ozon', 'ozon-client-1');
        [, $wb] = $this->account('wildberries', 'wb-client-1', $seller);

        $sync = app(SyncMarketplaceAccount::class);

        $ozonRun = $sync->run($ozon);
        $wbRun = $sync->run($wb);

        $this->assertSame(SyncStatus::Success, $ozonRun->status);
        $this->assertSame(SyncStatus::Success, $wbRun->status);

        $this->assertSame(4, Product::query()->where('marketplace_account_id', $ozon->id)->count());
        $this->assertSame(4, Product::query()->where('marketplace_account_id', $wb->id)->count());
        $this->assertSame(3, Order::query()->where('marketplace_account_id', $wb->id)->count());

        $wbSkus = Product::query()
            ->where('marketplace_account_id', $wb->id)
            ->pluck('external_sku')
            ->all();

        foreach ($wbSkus as $sku) {
            $this->assertStringStartsWith('WB-FAKE-', $sku);
        }

        $ozonSkus = Product::query()
            ->where('marketplace_account_id', $ozon->id)
            ->pluck('external_sku')
            ->all();

        foreach ($ozonSkus as $sku) {
            $this->assertStringStartsWith('OZ-FAKE-', $sku);
        }
    }

    public function test_wb_reconcile_is_success_after_sync(): void
    {
        [$seller, $account] = $this->account('wildberries', 'wb-client-2');

        app(SyncMarketplaceAccount::class)->run($account);

        $record = app(ReconcileMarketplaceAccount::class)->run(
            $account,
            CarbonImmutable::now()->subDays(30),
            CarbonImmutable::now(),
        );

        $this->assertSame('success', $record->status);
        $this->assertSame(4, $record->stats['products']['actual']);
        $this->assertSame(3, $record->stats['orders']['actual']);
        $this->assertSame(3, $record->stats['finance']['actual']);
    }

    public function test_live_wb_account_has_no_client_yet(): void
    {
        [$seller, $account] = $this->account('wildberries');
        $account->update(['environment' => 'live']);

        $this->expectException(RuntimeException::class);

        app(MarketplaceClientFactory::class)->for($account->refresh());
    }

    /**
     * @return array{Seller, MarketplaceAccount}
     */
    private function account(string $code, ?string $clientId = null, ?Seller $seller = null): array
    {
        $seller ??= Seller::factory()->active()->create();

        $marketplace = Marketplace::query()->firstOrCreate(
            ['code' => $code],
            ['name' => ucfirst($code), 'is_active' => true, 'capabilities' => ['products' => true]],
        );

        $account = MarketplaceAccount::factory()->create([
            'seller_id' => $seller->id,
            'marketplace_id' => $marketplace->id,
            'external_client_id' => $clientId ?? $code.'-client-'.uniqid(),
            'environment' => 'fake',
        ]);

        return [$seller, $account];
    }
}
