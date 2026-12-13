<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BillingCycle;
use App\Enums\MemberStatus;
use App\Enums\SellerRole;
use App\Enums\SubscriptionStatus;
use App\Filament\Seller\Pages\SubscriptionPage;
use App\Models\Marketplace;
use App\Models\MarketplaceAccount;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Seller;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Billing\ChangePlan;
use App\Services\Billing\PlanLimits;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

final class BillingTest extends TestCase
{
    use RefreshDatabase;

    public function test_plan_limits_count_usage_and_percent(): void
    {
        [$seller] = $this->sellerWithPlan(['skus' => 10, 'accounts' => 2, 'users' => 3]);

        Product::factory()->count(5)->create([
            'seller_id' => $seller->id,
            'marketplace_account_id' => $seller->accounts()->first()?->id,
            'marketplace_id' => $seller->accounts()->first()?->marketplace_id,
        ]);

        $limits = app(PlanLimits::class);

        $this->assertSame(10, $limits->limits($seller)['skus']);
        $this->assertSame(5, $limits->usage($seller)['skus']);
        $this->assertSame(50, $limits->percent($seller, 'skus'));
        $this->assertTrue($limits->canAdd($seller, 'skus', 5));
        $this->assertFalse($limits->canAdd($seller, 'skus', 6));
    }

    public function test_change_plan_creates_subscription_and_pending_payment(): void
    {
        [$seller] = $this->sellerWithPlan(['skus' => 10, 'accounts' => 2, 'users' => 3]);

        $pro = Plan::factory()->create([
            'code' => 'pro',
            'name' => 'Про',
            'is_active' => true,
            'price_monthly' => 799_000,
            'price_yearly' => 7_670_000,
            'limits' => ['skus' => 20_000, 'accounts' => 10, 'users' => 30],
        ]);

        $subscription = app(ChangePlan::class)->change($seller, $pro, BillingCycle::Yearly);

        $this->assertSame(SubscriptionStatus::Active, $subscription->status);
        $this->assertSame(BillingCycle::Yearly, $subscription->billing_cycle);
        $this->assertSame(7_670_000, $subscription->price);
        $this->assertSame($pro->id, $seller->refresh()->plan_id);
        $this->assertNull($seller->trial_ends_at);

        $this->assertDatabaseHas('payments', [
            'seller_id' => $seller->id,
            'subscription_id' => $subscription->id,
            'amount' => 7_670_000,
            'status' => 'pending',
            'provider' => 'stub',
        ]);
    }

    public function test_subscription_page_renders_and_changes_plan(): void
    {
        [$seller, $user] = $this->sellerWithPlan(['skus' => 10, 'accounts' => 2, 'users' => 3]);

        $growth = Plan::factory()->create([
            'code' => 'growth',
            'name' => 'Рост',
            'is_active' => true,
            'price_monthly' => 399_000,
            'price_yearly' => 3_830_000,
            'limits' => ['skus' => 3_000, 'accounts' => 3, 'users' => 10],
        ]);

        $this->actingAs($user)
            ->get('/seller/'.$seller->public_id.'/subscription')
            ->assertOk()
            ->assertSee('Текущий тариф')
            ->assertSee('Использование лимитов');

        Filament::setCurrentPanel(Filament::getPanel('seller'));
        Filament::setTenant($seller);

        Livewire::test(SubscriptionPage::class)
            ->call('changePlan', $growth->id, 'monthly')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('subscriptions', [
            'seller_id' => $seller->id,
            'plan_id' => $growth->id,
            'status' => SubscriptionStatus::Active->value,
        ]);
    }

    /**
     * @param  array<string, int>  $limits
     * @return array{Seller, User}
     */
    private function sellerWithPlan(array $limits): array
    {
        $plan = Plan::factory()->create([
            'code' => 'start',
            'name' => 'Старт',
            'is_active' => true,
            'price_monthly' => 149_000,
            'price_yearly' => 1_430_000,
            'limits' => $limits,
        ]);

        $seller = Seller::factory()->create([
            'status' => 'active',
            'plan_id' => $plan->id,
        ]);

        $user = User::factory()->create();
        $seller->users()->attach($user, [
            'role' => SellerRole::Owner->value,
            'status' => MemberStatus::Active->value,
        ]);
        $user->update(['last_seller_id' => $seller->id]);

        Subscription::query()->create([
            'seller_id' => $seller->id,
            'plan_id' => $plan->id,
            'status' => SubscriptionStatus::Active,
            'billing_cycle' => BillingCycle::Monthly,
            'price' => 149_000,
            'currency' => 'RUB',
            'starts_at' => now()->subDay(),
        ]);

        $marketplace = Marketplace::query()->firstOrCreate(
            ['code' => 'ozon'],
            ['name' => 'Ozon', 'is_active' => true, 'capabilities' => ['products' => true]],
        );

        MarketplaceAccount::factory()->create([
            'seller_id' => $seller->id,
            'marketplace_id' => $marketplace->id,
            'external_client_id' => 'billing-client-'.uniqid(),
            'environment' => 'fake',
        ]);

        return [$seller, $user];
    }
}
