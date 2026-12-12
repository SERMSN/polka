<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\MemberStatus;
use App\Enums\SellerRole;
use App\Enums\SyncStatus;
use App\Enums\SyncType;
use App\Models\Marketplace;
use App\Models\MarketplaceAccount;
use App\Models\MarketplaceReconciliation;
use App\Models\Seller;
use App\Models\SyncRun;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class HistoryScreensTest extends TestCase
{
    use RefreshDatabase;

    public function test_sync_runs_screen_shows_runs_and_filters_by_account(): void
    {
        [$user, $seller, $first] = $this->tenant('Кабинет A', 'client-a');
        [, $second] = $this->tenantAccount($seller, 'Кабинет B', 'client-b');

        $this->syncRun($seller, $first, SyncStatus::Success, ['products' => 4, 'orders' => 3, 'finance' => 3]);
        $this->syncRun($seller, $second, SyncStatus::Failed, [], 'Кабинет B недоступен');

        $this->actingAs($user)
            ->get('/seller/'.$seller->public_id.'/sync-runs')
            ->assertOk()
            ->assertSee('client-a')
            ->assertSee('client-b');

        $this->actingAs($user)
            ->get('/seller/'.$seller->public_id.'/sync-runs?account='.$first->id)
            ->assertOk()
            ->assertSee('client-a')
            ->assertDontSee('client-b');
    }

    public function test_reconciliations_screen_shows_records_and_filters_by_account(): void
    {
        [$user, $seller, $first] = $this->tenant('Кабинет A', 'client-a');
        [, $second] = $this->tenantAccount($seller, 'Кабинет B', 'client-b');

        $this->reconciliation($seller, $first);
        $this->reconciliation($seller, $second);

        $this->actingAs($user)
            ->get('/seller/'.$seller->public_id.'/reconciliations')
            ->assertOk()
            ->assertSee('Сверки')
            ->assertSee('client-a')
            ->assertSee('client-b');

        $this->actingAs($user)
            ->get('/seller/'.$seller->public_id.'/reconciliations?account='.$first->id)
            ->assertOk()
            ->assertSee('client-a')
            ->assertDontSee('client-b');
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

        [$seller, $account] = $this->tenantAccount($seller, $sellerName, $clientId);

        return [$user, $seller, $account];
    }

    /**
     * @return array{Seller, MarketplaceAccount}
     */
    private function tenantAccount(Seller $seller, string $name, string $clientId): array
    {
        $marketplace = Marketplace::query()->firstOrCreate(
            ['code' => 'ozon'],
            ['name' => 'Ozon', 'is_active' => true, 'capabilities' => ['products' => true]],
        );

        $account = MarketplaceAccount::factory()->create([
            'seller_id' => $seller->id,
            'marketplace_id' => $marketplace->id,
            'name' => $name,
            'external_client_id' => $clientId,
            'environment' => 'fake',
        ]);

        return [$seller, $account];
    }

    /**
     * @param  array<string, int>  $stats
     */
    private function syncRun(Seller $seller, MarketplaceAccount $account, SyncStatus $status, array $stats, ?string $error = null): SyncRun
    {
        return SyncRun::query()->create([
            'seller_id' => $seller->id,
            'marketplace_account_id' => $account->id,
            'type' => SyncType::Full,
            'status' => $status,
            'started_at' => now()->subMinute(),
            'finished_at' => now(),
            'stats' => $stats,
            'error_message' => $error,
        ]);
    }

    private function reconciliation(Seller $seller, MarketplaceAccount $account): MarketplaceReconciliation
    {
        return MarketplaceReconciliation::query()->create([
            'seller_id' => $seller->id,
            'marketplace_account_id' => $account->id,
            'period_from' => now()->subDays(30)->toDateString(),
            'period_to' => now()->toDateString(),
            'status' => 'success',
            'stats' => [
                'products' => ['expected' => 4, 'actual' => 4, 'missing' => [], 'extra' => []],
                'orders' => ['expected' => 3, 'actual' => 3, 'missing' => [], 'extra' => [], 'expected_total' => 0, 'actual_total' => 0],
                'finance' => ['expected' => 3, 'actual' => 3, 'missing' => [], 'extra' => [], 'expected_total' => 0, 'actual_total' => 0],
            ],
            'discrepancies' => [],
            'started_at' => now()->subMinute(),
            'finished_at' => now(),
        ]);
    }
}
