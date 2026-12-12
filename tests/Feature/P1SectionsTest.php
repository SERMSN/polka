<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\MemberStatus;
use App\Enums\SellerRole;
use App\Models\Marketplace;
use App\Models\MarketplaceAccount;
use App\Models\Order;
use App\Models\PriceHistory;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use App\Services\Analytics\UnitEconomics;
use App\Services\Marketplace\SyncMarketplaceAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class P1SectionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_unit_economics_calculation(): void
    {
        $product = new Product([
            'price' => 100_000,
            'cost_price' => 40_000,
            'commission_rate' => 20,
            'logistics_cost' => 20_000,
            'storage_cost' => 1_000,
            'tax_rate' => 6,
        ]);

        $result = app(UnitEconomics::class)->forProduct($product);

        $this->assertSame(20_000, $result['commission']);
        $this->assertSame(4_800, $result['tax']);
        $this->assertSame(14_200, $result['profit']);
        $this->assertSame(14.2, $result['margin']);
        $this->assertSame(35.5, $result['roi']);
        $this->assertSame(82_432, $result['break_even_price']);
    }

    public function test_sync_writes_price_history_and_tracks_changes(): void
    {
        $seller = Seller::factory()->active()->create();
        $marketplace = Marketplace::query()->firstOrCreate(
            ['code' => 'ozon'],
            ['name' => 'Ozon', 'is_active' => true, 'capabilities' => ['products' => true]],
        );

        $account = MarketplaceAccount::factory()->create([
            'seller_id' => $seller->id,
            'marketplace_id' => $marketplace->id,
            'external_client_id' => 'p1-price-client',
            'environment' => 'fake',
        ]);

        $sync = app(SyncMarketplaceAccount::class);
        $sync->run($account);

        $this->assertSame(4, PriceHistory::query()->where('seller_id', $seller->id)->count());

        $product = Product::query()->where('marketplace_account_id', $account->id)->firstOrFail();
        $product->update(['price' => 1]);

        $sync->run($account);

        $this->assertSame(5, PriceHistory::query()->where('seller_id', $seller->id)->count());
        $this->assertSame(1, PriceHistory::query()->where('product_id', $product->id)->where('source', 'sync')->count() - 1);
    }

    public function test_reports_export_returns_csv(): void
    {
        [$user, $seller, $account] = $this->tenant('Кабинет A', 'client-a');

        Order::factory()->create([
            'seller_id' => $seller->id,
            'marketplace_account_id' => $account->id,
            'marketplace_id' => $account->marketplace_id,
            'ordered_at' => now()->subDay(),
        ]);

        $response = $this->actingAs($user)->get('/seller/'.$seller->public_id.'/reports/export?type=orders&period=30');

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('Заказ', $response->streamedContent());
    }

    public function test_export_requires_membership(): void
    {
        [$user] = $this->tenant('Кабинет A', 'client-a');
        [, $otherSeller] = $this->tenant('Кабинет B', 'client-b');

        $this->actingAs($user)
            ->get('/seller/'.$otherSeller->public_id.'/reports/export?type=orders')
            ->assertForbidden();
    }

    public function test_p1_pages_are_available(): void
    {
        [$user, $seller] = $this->tenant('Кабинет A', 'client-a');

        foreach (['unit-economics', 'prices', 'reviews', 'advertising', 'reports'] as $slug) {
            $this->actingAs($user)
                ->get('/seller/'.$seller->public_id.'/'.$slug)
                ->assertOk();
        }
    }

    /**
     * @return array{User, Seller, MarketplaceAccount}
     */
    private function tenant(string $sellerName, string $clientId): array
    {
        $user = User::factory()->create();
        $seller = Seller::factory()->create(['name' => $sellerName, 'status' => 'active']);

        $seller->users()->attach($user, [
            'role' => SellerRole::Owner->value,
            'status' => MemberStatus::Active->value,
        ]);
        $user->update(['last_seller_id' => $seller->id]);

        $marketplace = Marketplace::query()->firstOrCreate(
            ['code' => 'ozon'],
            ['name' => 'Ozon', 'is_active' => true, 'capabilities' => ['products' => true]],
        );

        $account = MarketplaceAccount::factory()->create([
            'seller_id' => $seller->id,
            'marketplace_id' => $marketplace->id,
            'external_client_id' => $clientId,
            'environment' => 'fake',
        ]);

        return [$user, $seller, $account];
    }
}
