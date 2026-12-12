<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Jobs\ProcessMarketplaceWebhookEventJob;
use App\Models\Marketplace;
use App\Models\MarketplaceAccount;
use App\Models\MarketplaceWebhookEvent;
use App\Models\Order;
use App\Models\Product;
use App\Models\Seller;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

final class OzonWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_webhook_rejects_invalid_secret(): void
    {
        config(['services.ozon.webhook_secret' => 'secret-123']);

        $this->postJson('/webhooks/ozon', ['type' => 'order_status_changed'], ['X-Ozon-Secret' => 'wrong'])
            ->assertForbidden();
    }

    public function test_webhook_job_updates_order_status(): void
    {
        $seller = Seller::factory()->active()->create();
        $marketplace = Marketplace::factory()->create(['code' => 'ozon', 'name' => 'Ozon']);
        $account = MarketplaceAccount::factory()->create([
            'seller_id' => $seller->id,
            'marketplace_id' => $marketplace->id,
            'external_client_id' => 'webhook-client-2',
            'environment' => 'fake',
        ]);

        $order = Order::factory()->create([
            'seller_id' => $seller->id,
            'marketplace_account_id' => $account->id,
            'marketplace_id' => $marketplace->id,
            'external_order_id' => 'WEBHOOK-2',
            'status' => OrderStatus::Pending,
        ]);

        $event = MarketplaceWebhookEvent::query()->create([
            'seller_id' => $seller->id,
            'marketplace_account_id' => $account->id,
            'marketplace_id' => $marketplace->id,
            'event_hash' => hash('sha256', 'webhook-job-test'),
            'event_type' => 'order_status_changed',
            'payload' => ['posting_number' => 'WEBHOOK-2', 'status' => 'delivered'],
            'status' => 'received',
            'received_at' => now(),
        ]);

        (new ProcessMarketplaceWebhookEventJob($event->id))->handle();

        $this->assertSame(OrderStatus::Delivered, $order->refresh()->status);
        $this->assertSame('processed', $event->refresh()->status);
        $this->assertNotNull($event->processed_at);
    }

    public function test_webhook_stores_event_and_is_idempotent(): void
    {
        config(['services.ozon.webhook_secret' => 'secret-123']);
        Queue::fake();

        $seller = Seller::factory()->active()->create();
        $marketplace = Marketplace::factory()->create(['code' => 'ozon', 'name' => 'Ozon']);
        $account = MarketplaceAccount::factory()->create([
            'seller_id' => $seller->id,
            'marketplace_id' => $marketplace->id,
            'external_client_id' => 'webhook-client-1',
            'environment' => 'fake',
        ]);

        $payload = [
            'client_id' => 'webhook-client-1',
            'type' => 'order_status_changed',
            'posting_number' => 'WEBHOOK-1',
            'status' => 'delivered',
        ];

        $this->postJson('/webhooks/ozon', $payload, ['X-Ozon-Secret' => 'secret-123'])
            ->assertOk()
            ->assertJsonPath('duplicate', false);

        $this->postJson('/webhooks/ozon', $payload, ['X-Ozon-Secret' => 'secret-123'])
            ->assertOk()
            ->assertJsonPath('duplicate', true);

        $this->assertDatabaseCount('marketplace_webhook_events', 1);
        $this->assertDatabaseHas('marketplace_webhook_events', [
            'marketplace_account_id' => $account->id,
            'event_type' => 'order_status_changed',
            'status' => 'received',
        ]);
        $this->assertArrayNotHasKey('x-ozon-secret', MarketplaceWebhookEvent::query()->firstOrFail()->headers);
        Queue::assertPushed(ProcessMarketplaceWebhookEventJob::class);
    }

    public function test_duplicate_is_detected_by_external_event_id(): void
    {
        config(['services.ozon.webhook_secret' => 'secret-123']);
        Queue::fake();

        $seller = Seller::factory()->active()->create();
        $marketplace = Marketplace::factory()->create(['code' => 'ozon', 'name' => 'Ozon']);
        MarketplaceAccount::factory()->create([
            'seller_id' => $seller->id,
            'marketplace_id' => $marketplace->id,
            'external_client_id' => 'webhook-client-3',
            'environment' => 'fake',
        ]);

        $base = [
            'client_id' => 'webhook-client-3',
            'event_id' => 'ozon-event-777',
            'type' => 'order_status_changed',
            'posting_number' => 'WEBHOOK-3',
            'status' => 'delivered',
        ];

        $this->postJson('/webhooks/ozon', $base, ['X-Ozon-Secret' => 'secret-123'])
            ->assertOk()
            ->assertJsonPath('duplicate', false);

        // Ozon переотправил событие с новым таймстампом: тело другое, event_id тот же.
        $this->postJson('/webhooks/ozon', $base + ['timestamp' => now()->toIso8601String()], ['X-Ozon-Secret' => 'secret-123'])
            ->assertOk()
            ->assertJsonPath('duplicate', true);

        $this->assertDatabaseCount('marketplace_webhook_events', 1);
        $this->assertDatabaseHas('marketplace_webhook_events', ['external_event_id' => 'ozon-event-777']);
        Queue::assertPushed(ProcessMarketplaceWebhookEventJob::class, 1);
    }

    public function test_stock_event_updates_stock_and_writes_movement(): void
    {
        [$seller, $marketplace, $account] = $this->sellerWithOzonAccount('webhook-stock-client');

        $product = Product::factory()->create([
            'seller_id' => $seller->id,
            'marketplace_account_id' => $account->id,
            'marketplace_id' => $marketplace->id,
            'external_sku' => 'SKU-STOCK-1',
        ]);

        $first = $this->webhookEvent($seller, $marketplace, $account, 'TYPE_PRODUCT_STOCK_UPDATED', [
            'sku' => 'SKU-STOCK-1',
            'warehouse_id' => 'wh-1',
            'stock' => 7,
        ]);

        (new ProcessMarketplaceWebhookEventJob($first->id))->handle();

        $warehouse = Warehouse::query()->where('external_id', 'wh-1')->firstOrFail();
        $stock = Stock::query()->where('product_id', $product->id)->where('warehouse_id', $warehouse->id)->firstOrFail();

        $this->assertSame(7, (int) $stock->quantity);
        $this->assertSame(7, (int) $stock->available_quantity);
        $this->assertSame('processed', $first->refresh()->status);
        $this->assertDatabaseHas('stock_movements', ['product_id' => $product->id, 'quantity' => 7]);

        $second = $this->webhookEvent($seller, $marketplace, $account, 'TYPE_PRODUCT_STOCK_UPDATED', [
            'sku' => 'SKU-STOCK-1',
            'warehouse_id' => 'wh-1',
            'stock' => 4,
        ]);

        (new ProcessMarketplaceWebhookEventJob($second->id))->handle();

        $this->assertSame(4, (int) $stock->refresh()->quantity);
        $this->assertSame(2, StockMovement::query()->where('product_id', $product->id)->count());
        $this->assertDatabaseHas('stock_movements', ['product_id' => $product->id, 'quantity' => -3]);
    }

    public function test_price_event_updates_product_price(): void
    {
        [$seller, $marketplace, $account] = $this->sellerWithOzonAccount('webhook-price-client');

        $product = Product::factory()->create([
            'seller_id' => $seller->id,
            'marketplace_account_id' => $account->id,
            'marketplace_id' => $marketplace->id,
            'external_sku' => 'SKU-PRICE-1',
            'price' => 100_000,
        ]);

        $event = $this->webhookEvent($seller, $marketplace, $account, 'TYPE_PRODUCT_PRICE_UPDATED', [
            'sku' => 'SKU-PRICE-1',
            'price' => '1299.50',
            'old_price' => '1599',
        ]);

        (new ProcessMarketplaceWebhookEventJob($event->id))->handle();

        $product->refresh();

        $this->assertSame(129_950, (int) $product->price);
        $this->assertSame(159_900, (int) $product->old_price);
        $this->assertSame('processed', $event->refresh()->status);
    }

    public function test_unknown_event_type_is_skipped(): void
    {
        [$seller, $marketplace, $account] = $this->sellerWithOzonAccount('webhook-unknown-client');

        $event = $this->webhookEvent($seller, $marketplace, $account, 'TYPE_SOMETHING_NEW', ['foo' => 'bar']);

        (new ProcessMarketplaceWebhookEventJob($event->id))->handle();

        $this->assertSame('skipped', $event->refresh()->status);
    }

    public function test_stock_event_fails_when_product_is_missing(): void
    {
        [$seller, $marketplace, $account] = $this->sellerWithOzonAccount('webhook-missing-client');

        $event = $this->webhookEvent($seller, $marketplace, $account, 'TYPE_PRODUCT_STOCK_UPDATED', [
            'sku' => 'SKU-UNKNOWN',
            'warehouse_id' => 'wh-9',
            'stock' => 3,
        ]);

        try {
            (new ProcessMarketplaceWebhookEventJob($event->id))->handle();
            $this->fail('Ожидалось исключение о ненайденном товаре.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('не найден', $exception->getMessage());
        }

        $this->assertSame('failed', $event->refresh()->status);
        $this->assertNotNull($event->error_message);
    }

    /**
     * @return array{Seller, Marketplace, MarketplaceAccount}
     */
    private function sellerWithOzonAccount(string $clientId): array
    {
        $seller = Seller::factory()->active()->create();
        $marketplace = Marketplace::factory()->create(['code' => 'ozon', 'name' => 'Ozon']);
        $account = MarketplaceAccount::factory()->create([
            'seller_id' => $seller->id,
            'marketplace_id' => $marketplace->id,
            'external_client_id' => $clientId,
            'environment' => 'fake',
        ]);

        return [$seller, $marketplace, $account];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function webhookEvent(
        Seller $seller,
        Marketplace $marketplace,
        MarketplaceAccount $account,
        string $type,
        array $payload,
    ): MarketplaceWebhookEvent {
        return MarketplaceWebhookEvent::query()->create([
            'seller_id' => $seller->id,
            'marketplace_account_id' => $account->id,
            'marketplace_id' => $marketplace->id,
            'event_hash' => hash('sha256', $type.json_encode($payload)),
            'external_event_id' => 'evt-'.uniqid(),
            'event_type' => $type,
            'payload' => $payload,
            'status' => 'received',
            'received_at' => now(),
        ]);
    }
}
