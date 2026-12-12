<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\SyncStatus;
use App\Models\Marketplace;
use App\Models\MarketplaceAccount;
use App\Models\Seller;
use App\Services\Marketplace\MarketplaceApiException;
use App\Services\Marketplace\MarketplaceClientFactory;
use App\Services\Marketplace\Ozon\OzonHttpClient;
use App\Services\Marketplace\Ozon\Transport\FakeOzonTransport;
use App\Services\Marketplace\Ozon\Transport\HttpOzonTransport;
use App\Services\Marketplace\Ozon\Transport\OzonTransport;
use App\Services\Marketplace\SyncMarketplaceAccount;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class MarketplaceFakeSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_fake_ozon_client_returns_connection_and_snapshot(): void
    {
        [$account] = $this->account();

        $client = app(MarketplaceClientFactory::class)->for($account);
        $connection = $client->testConnection($account);
        $snapshot = $client->snapshot($account);

        $this->assertTrue($connection->ok);
        $this->assertSame('ozon', $client->code());
        $this->assertCount(4, $snapshot->products);
        $this->assertCount(3, $snapshot->orders);
        $this->assertCount(3, $snapshot->finance);
    }

    public function test_fake_sync_creates_products_run_and_raw_payload(): void
    {
        [$account] = $this->account();

        $run = app(SyncMarketplaceAccount::class)->run($account);

        $this->assertSame(SyncStatus::Success, $run->status);
        $this->assertSame(4, $run->stats['products']);
        $this->assertSame(3, $run->stats['orders']);
        $this->assertSame(3, $run->stats['finance']);
        $this->assertArrayHasKey('from', $run->stats);
        $this->assertArrayHasKey('to', $run->stats);

        $this->assertDatabaseCount('products', 4);
        $this->assertDatabaseCount('orders', 3);
        $this->assertDatabaseCount('order_items', 3);
        $this->assertDatabaseCount('finance_transactions', 3);
        $this->assertDatabaseHas('products', [
            'marketplace_account_id' => $account->id,
            'external_sku' => 'OZ-FAKE-01',
        ]);
        $this->assertDatabaseHas('marketplace_raw_payloads', [
            'marketplace_account_id' => $account->id,
            'entity_type' => 'snapshot',
        ]);
        $this->assertNotNull($account->refresh()->last_success_at);
        $this->assertSame('success', $account->sync_status);
        $this->assertArrayHasKey('products', $account->sync_cursors);
        $this->assertArrayHasKey('orders', $account->sync_cursors);
        $this->assertArrayHasKey('finance', $account->sync_cursors);
    }

    public function test_fake_sync_is_idempotent(): void
    {
        [$account] = $this->account();

        $sync = app(SyncMarketplaceAccount::class);
        $sync->run($account);
        $sync->run($account);

        $this->assertDatabaseCount('products', 4);
        $this->assertDatabaseCount('orders', 3);
        $this->assertDatabaseCount('finance_transactions', 3);
        $this->assertDatabaseCount('sync_runs', 2);
        $this->assertDatabaseCount('marketplace_raw_payloads', 2);
    }

    public function test_ozon_http_client_maps_fake_transport_payload(): void
    {
        [$account] = $this->account();
        $client = new OzonHttpClient(new FakeOzonTransport);

        $this->assertTrue($client->testConnection($account)->ok);

        $snapshot = $client->snapshot($account);

        $this->assertCount(1, $snapshot->products);
        $this->assertCount(1, $snapshot->orders);
        $this->assertCount(1, $snapshot->finance);
        $this->assertSame('FAKE-SKU-1', $snapshot->products[0]->sku);
        $this->assertSame(107_500, $snapshot->orders[0]->total);
        $this->assertSame('FAKE-TX-1', $snapshot->finance[0]->externalId);
    }

    public function test_http_client_uses_expected_contract_paths_and_bodies(): void
    {
        [$account] = $this->account();
        $transport = new FakeOzonTransport;
        $client = new OzonHttpClient($transport);

        $client->snapshot($account, CarbonImmutable::parse('2026-11-01'), CarbonImmutable::parse('2026-11-30'));

        $this->assertSame([
            '/v3/product/list',
            '/v4/posting/fbs/list',
            '/v3/posting/fbo/list',
            '/v3/finance/transaction/list',
        ], array_column($transport->calls, 'path'));

        $this->assertArrayHasKey('last_id', $transport->calls[0]['payload']);
        $this->assertSame('2026-11-01T00:00:00+00:00', $transport->calls[1]['payload']['filter']['since']);
        $this->assertSame('2026-11-30', $transport->calls[3]['payload']['filter']['date']['to']);
    }

    public function test_http_client_paginates_products_by_last_id(): void
    {
        [$account] = $this->account();
        $transport = new class implements OzonTransport
        {
            public int $productCalls = 0;

            public function post(string $path, array $payload): array
            {
                if ($path === '/v3/product/list') {
                    $this->productCalls++;

                    if ($this->productCalls === 1) {
                        return ['result' => [
                            'items' => array_map(fn (int $i): array => [
                                'product_id' => 'p-'.$i,
                                'offer_id' => 'o-'.$i,
                                'sku' => 's-'.$i,
                                'name' => 'Товар '.$i,
                                'price' => '100.00',
                            ], range(1, 100)),
                            'last_id' => 'next-page',
                        ]];
                    }

                    return ['result' => [
                        'items' => [[
                            'product_id' => 'p-101',
                            'offer_id' => 'o-101',
                            'sku' => 's-101',
                            'name' => 'Товар 101',
                            'price' => '100.00',
                        ]],
                        'last_id' => '',
                    ]];
                }

                return ['result' => []];
            }
        };

        $snapshot = (new OzonHttpClient($transport))->snapshot($account);

        $this->assertCount(101, $snapshot->products);
        $this->assertSame(2, $transport->productCalls);
    }

    public function test_http_transport_sends_ozon_headers(): void
    {
        [$account] = $this->account(['credentials' => ['client_id' => 'fake-ozon-test', 'api_key' => 'demo-key']]);
        Http::fake(['*' => Http::response(['result' => ['name' => 'Ozon test']], 200)]);

        $payload = (new HttpOzonTransport($account))->post('/v1/seller/info', []);

        $this->assertSame('Ozon test', $payload['result']['name']);
        Http::assertSent(fn ($request): bool => $request->hasHeader('Client-Id', 'fake-ozon-test')
            && $request->hasHeader('Api-Key', 'demo-key')
            && $request->url() === 'https://api-seller.ozon.ru/v1/seller/info');
    }

    public function test_http_transport_reports_rate_limit(): void
    {
        [$account] = $this->account();
        config(['services.ozon.retries' => 0]);
        Http::fake(['*' => Http::response([], 429)]);

        try {
            (new HttpOzonTransport($account))->post('/v1/seller/info', []);
        } catch (MarketplaceApiException $exception) {
            $this->assertSame('rate_limit', $exception->category);
            $this->assertSame(429, $exception->status);
            $this->assertTrue($exception->retryable);

            return;
        }

        $this->fail('Ожидалась ошибка 429.');
    }

    public function test_second_sync_uses_cursor_window(): void
    {
        [$account] = $this->account();
        $sync = app(SyncMarketplaceAccount::class);

        $sync->run($account);
        $second = $sync->run($account->refresh());

        $this->assertNotNull($second->stats['from'] ?? null);
        $this->assertLessThan($second->stats['to'], $second->stats['from']);
    }

    public function test_fake_sync_fails_without_credentials(): void
    {
        [$account] = $this->account(['credentials' => []]);

        $this->expectException(\RuntimeException::class);

        try {
            app(SyncMarketplaceAccount::class)->run($account);
        } finally {
            $this->assertDatabaseHas('sync_runs', [
                'marketplace_account_id' => $account->id,
                'status' => SyncStatus::Failed->value,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array{0: MarketplaceAccount, 1: Seller}
     */
    private function account(array $overrides = []): array
    {
        $seller = Seller::factory()->active()->create();
        $marketplace = Marketplace::factory()->create(['code' => 'ozon', 'name' => 'Ozon']);

        $account = MarketplaceAccount::factory()->create([
            'seller_id' => $seller->id,
            'marketplace_id' => $marketplace->id,
            'external_client_id' => 'fake-ozon-test',
            'environment' => 'fake',
            ...$overrides,
        ]);

        return [$account, $seller];
    }
}
