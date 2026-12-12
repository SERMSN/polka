<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Jobs\ProcessMarketplaceWebhookEventJob;
use App\Models\Marketplace;
use App\Models\MarketplaceAccount;
use App\Models\MarketplaceWebhookEvent;
use App\Models\Order;
use App\Models\Seller;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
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
}
