<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\MemberStatus;
use App\Enums\SellerRole;
use App\Models\Marketplace;
use App\Models\MarketplaceAccount;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_sees_only_own_seller_products(): void
    {
        [$user, $sellerA, $productA] = $this->tenantWithProduct('Кабинет A', 'Товар A');
        [, $sellerB, $productB] = $this->tenantWithProduct('Кабинет B', 'Товар B');

        $this->actingAs($user)
            ->get('/seller/'.$sellerA->public_id.'/products')
            ->assertOk()
            ->assertSee($productA->name)
            ->assertDontSee($productB->name);
    }

    public function test_user_cannot_open_another_tenant_dashboard(): void
    {
        [$user, $sellerA] = $this->tenantWithProduct('Кабинет A', 'Товар A');
        [, $sellerB] = $this->tenantWithProduct('Кабинет B', 'Товар B');

        $this->actingAs($user)
            ->get('/seller/'.$sellerB->public_id.'/products')
            ->assertNotFound();
    }

    /**
     * @return array{0: User, 1: Seller, 2: Product}
     */
    private function tenantWithProduct(string $sellerName, string $productName): array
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
            'name' => 'Ozon · Основной',
        ]);

        $product = Product::factory()->create([
            'seller_id' => $seller->id,
            'marketplace_account_id' => $account->id,
            'marketplace_id' => $marketplace->id,
            'name' => $productName,
            'external_sku' => 'SKU-'.uniqid(),
        ]);

        return [$user, $seller, $product];
    }
}
