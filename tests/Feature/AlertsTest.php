<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AlertSeverity;
use App\Enums\AlertType;
use App\Enums\MemberStatus;
use App\Enums\SellerRole;
use App\Models\Alert;
use App\Models\Marketplace;
use App\Models\MarketplaceAccount;
use App\Models\Product;
use App\Models\Seller;
use App\Models\Stock;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Alerts\GenerateAlerts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AlertsTest extends TestCase
{
    use RefreshDatabase;

    public function test_generation_creates_low_stock_alert_and_dedupes(): void
    {
        [$seller, $account] = $this->tenantAccount();

        $product = Product::factory()->create([
            'seller_id' => $seller->id,
            'marketplace_account_id' => $account->id,
            'marketplace_id' => $account->marketplace_id,
        ]);

        $warehouse = Warehouse::factory()->create([
            'seller_id' => $seller->id,
            'marketplace_id' => $account->marketplace_id,
        ]);

        Stock::factory()->create([
            'seller_id' => $seller->id,
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 5,
            'available_quantity' => 5,
            'days_of_stock' => 2,
        ]);

        $generator = app(GenerateAlerts::class);

        $first = $generator->forSeller($seller);
        $second = $generator->forSeller($seller);

        $this->assertSame(1, $first['created']);
        $this->assertSame(0, $second['created']);
        $this->assertSame(1, $second['updated']);

        $this->assertDatabaseCount('alerts', 1);
        $this->assertDatabaseHas('alerts', [
            'seller_id' => $seller->id,
            'type' => AlertType::StockLow->value,
            'severity' => AlertSeverity::Critical->value,
            'entity_id' => $product->id,
        ]);
    }

    public function test_generation_resolves_alerts_that_are_no_longer_relevant(): void
    {
        [$seller, $account] = $this->tenantAccount();

        $alert = Alert::query()->create([
            'seller_id' => $seller->id,
            'type' => AlertType::StockLow->value,
            'severity' => AlertSeverity::Critical,
            'title' => 'Старый алерт',
            'entity_type' => 'product',
            'entity_id' => 999,
        ]);

        app(GenerateAlerts::class)->forSeller($seller);

        $this->assertNotNull($alert->refresh()->resolved_at);
    }

    public function test_alerts_page_lists_open_alerts(): void
    {
        [$seller] = $this->tenantAccount();
        [$user] = $this->member($seller);

        Alert::query()->create([
            'seller_id' => $seller->id,
            'type' => AlertType::ReviewUnanswered->value,
            'severity' => AlertSeverity::Warning,
            'title' => 'Тестовый алерт по отзывам',
            'description' => 'Описание алерта',
        ]);

        $this->actingAs($user)
            ->get('/seller/'.$seller->public_id.'/alerts')
            ->assertOk()
            ->assertSee('Тестовый алерт по отзывам')
            ->assertSee('Алерты');
    }

    /**
     * @return array{Seller, MarketplaceAccount}
     */
    private function tenantAccount(): array
    {
        $seller = Seller::factory()->create(['status' => 'active']);

        $marketplace = Marketplace::query()->firstOrCreate(
            ['code' => 'ozon'],
            ['name' => 'Ozon', 'is_active' => true, 'capabilities' => ['products' => true]],
        );

        $account = MarketplaceAccount::factory()->create([
            'seller_id' => $seller->id,
            'marketplace_id' => $marketplace->id,
            'external_client_id' => 'alerts-client-'.uniqid(),
            'environment' => 'fake',
        ]);

        return [$seller, $account];
    }

    /**
     * @return array{User}
     */
    private function member(Seller $seller): array
    {
        $user = User::factory()->create();
        $seller->users()->attach($user, [
            'role' => SellerRole::Owner->value,
            'status' => MemberStatus::Active->value,
        ]);
        $user->update(['last_seller_id' => $seller->id]);

        return [$user];
    }
}
