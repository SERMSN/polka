<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\MemberStatus;
use App\Enums\SellerRole;
use App\Models\DailyProductMetric;
use App\Models\Marketplace;
use App\Models\MarketplaceAccount;
use App\Models\Order;
use App\Models\PriceHistory;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use App\Services\Analytics\UnitEconomics;
use App\Services\Marketplace\SyncMarketplaceAccount;
use App\Support\Filters\PeriodFilter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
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

    public function test_monthly_economics_uses_daily_metrics(): void
    {
        [$user, $seller, $account] = $this->tenant('Кабинет A', 'client-a');

        $product = Product::factory()->create([
            'seller_id' => $seller->id,
            'marketplace_account_id' => $account->id,
            'marketplace_id' => $account->marketplace_id,
            'price' => 100_000,
            'cost_price' => 50_000,
            'commission_rate' => 20,
            'logistics_cost' => 5_000,
            'storage_cost' => 1_000,
            'tax_rate' => 6,
        ]);

        DailyProductMetric::query()->create([
            'seller_id' => $seller->id,
            'product_id' => $product->id,
            'date' => now()->subDay()->toDateString(),
            'revenue' => 200_000,
            'orders_count' => 2,
            'units_sold' => 2,
            'units_returned' => 0,
            'commission_amount' => 20_000,
            'logistics_amount' => 10_000,
            'storage_amount' => 2_000,
            'ads_spend' => 5_000,
            'tax_amount' => 9_600,
            'net_profit' => 53_400,
            'drr' => 2.5,
        ]);

        $monthly = app(UnitEconomics::class)->monthly($product, 30);

        $this->assertSame(2, $monthly['units']);
        $this->assertSame(200_000, $monthly['revenue']);
        $this->assertSame(53_400, $monthly['profit']);
        $this->assertSame(26_700, $monthly['profit_per_unit']);
        $this->assertSame(26.7, $monthly['margin']);
        $this->assertSame(2.5, $monthly['drr']);
        $this->assertSame(100_000, $monthly['structure'][0]['amount']);
        $this->assertCount(9, $monthly['waterfall']);
        $this->assertCount(4, $monthly['scenarios']);

        $this->actingAs($user)
            ->get('/seller/'.$seller->public_id.'/unit-economics?marketplace=ozon&period=30')
            ->assertOk();
    }

    public function test_period_filter_resolves_presets_and_custom_range(): void
    {
        $preset = PeriodFilter::fromRequest(Request::create('/x', 'GET', ['period' => '14']));
        $this->assertFalse($preset->isCustom);
        $this->assertSame(14, $preset->days());
        $this->assertSame('Последние 14 дней', $preset->label());

        $custom = PeriodFilter::fromRequest(Request::create('/x', 'GET', ['from' => '2026-11-01', 'to' => '2026-11-20']));
        $this->assertTrue($custom->isCustom);
        $this->assertSame(20, $custom->days());
        $this->assertSame('01.11.2026 — 20.11.2026', $custom->label());
        $this->assertSame(['from' => '2026-11-01', 'to' => '2026-11-20'], $custom->query());

        $broken = PeriodFilter::fromRequest(Request::create('/x', 'GET', ['from' => '2026-11-20', 'to' => '2026-11-01']));
        $this->assertFalse($broken->isCustom);

        [$user, $seller] = $this->tenant('Кабинет A', 'client-a');

        $this->actingAs($user)
            ->get('/seller/'.$seller->public_id.'/unit-economics?from=2026-11-01&to=2026-11-20')
            ->assertOk()
            ->assertSee('01.11.2026 — 20.11.2026');
    }

    public function test_store_summary_returns_price_structure(): void
    {
        [$user, $seller, $account] = $this->tenant('Кабинет A', 'client-a');

        $product = Product::factory()->create([
            'seller_id' => $seller->id,
            'marketplace_account_id' => $account->id,
            'marketplace_id' => $account->marketplace_id,
            'price' => 100_000,
            'cost_price' => 50_000,
            'commission_rate' => 20,
            'logistics_cost' => 5_000,
            'storage_cost' => 1_000,
            'tax_rate' => 6,
        ]);

        DailyProductMetric::query()->create([
            'seller_id' => $seller->id,
            'product_id' => $product->id,
            'date' => now()->subDay()->toDateString(),
            'revenue' => 200_000,
            'orders_count' => 2,
            'units_sold' => 2,
            'units_returned' => 0,
            'commission_amount' => 20_000,
            'logistics_amount' => 10_000,
            'storage_amount' => 2_000,
            'ads_spend' => 5_000,
            'tax_amount' => 9_600,
            'net_profit' => 53_400,
        ]);

        $summary = app(UnitEconomics::class)->summary(Product::query()->get(), 30);

        $this->assertSame(200_000, $summary['revenue']);
        $this->assertSame(53_400, $summary['profit']);
        $this->assertSame(146_600, $summary['expenses']);
        $this->assertCount(8, $summary['structure']);
        $this->assertSame('Себестоимость', $summary['structure'][0]['label']);
        $this->assertSame(100_000, $summary['structure'][0]['amount']);
        $this->assertSame('Прибыль', $summary['structure'][7]['label']);
        $this->assertSame(53_400, $summary['structure'][7]['amount']);

        $this->actingAs($user)
            ->get('/seller/'.$seller->public_id.'/unit-economics')
            ->assertOk()
            ->assertSee('Из чего состоит цена')
            ->assertSee('Себестоимость');
    }
}
