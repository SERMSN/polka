<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\MemberStatus;
use App\Enums\SellerRole;
use App\Models\AccessLog;
use App\Models\PlatformError;
use App\Filament\Seller\Pages\SubscriptionPage;
use App\Filament\Seller\Resources\MarketplaceAccounts\MarketplaceAccountResource;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class SecurityAndMonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_sent(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Content-Security-Policy', "frame-ancestors 'self'; object-src 'none'; base-uri 'self'");
    }

    public function test_cabinet_pages_are_written_to_access_log(): void
    {
        [$seller, $user] = $this->tenant();

        $this->actingAs($user)
            ->get('/seller/'.$seller->public_id)
            ->assertOk();

        $this->assertDatabaseHas('access_logs', [
            'user_id' => $user->id,
            'seller_id' => $seller->id,
            'method' => 'GET',
            'path' => '/seller/'.$seller->public_id,
            'status' => 200,
        ]);

        $this->assertSame(1, AccessLog::query()->count());
    }

    public function test_errors_are_recorded_and_deduplicated(): void
    {
        $exception = new RuntimeException('Тестовая ошибка мониторинга');
        report($exception);
        report($exception);

        $this->assertSame(1, PlatformError::query()->count());

        $error = PlatformError::query()->firstOrFail();
        $this->assertSame(2, $error->count);
        $this->assertSame(RuntimeException::class, $error->class);
    }

    public function test_errors_page_is_available_to_support_but_not_sellers(): void
    {
        Role::query()->create(['name' => 'super_admin', 'guard_name' => 'web']);

        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $this->actingAs($admin)->get('/admin/errors')->assertOk()->assertSee('Ошибки');

        [$seller, $sellerUser] = $this->tenant();

        $this->actingAs($sellerUser)->get('/admin/errors')->assertForbidden();
    }

    public function test_export_endpoint_is_rate_limited(): void
    {
        $route = Route::getRoutes()->getByName('seller.reports.export');

        $this->assertNotNull($route);
        $this->assertContains('throttle:30,1', $route->gatherMiddleware());
    }


    public function test_trial_ending_banner_is_shown_on_dashboard(): void
    {
        [$seller, $user] = $this->tenant();
        $seller->update(['trial_ends_at' => now()->addDays(3)]);

        $this->actingAs($user)
            ->get('/seller/'.$seller->public_id)
            ->assertOk()
            ->assertSee('Пробный период заканчивается через 3');
    }

    public function test_access_log_csv_export_is_available_to_admins_only(): void
    {
        Role::query()->create(['name' => 'super_admin', 'guard_name' => 'web']);

        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        [$seller, $sellerUser] = $this->tenant();

        AccessLog::query()->create([
            'user_id' => $sellerUser->id,
            'seller_id' => $seller->id,
            'method' => 'GET',
            'path' => '/seller/'.$seller->public_id,
            'status' => 200,
            'ip' => '127.0.0.1',
            'duration_ms' => 12,
            'created_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get('/admin/access-logs/export');

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Пользователь', $csv);
        $this->assertStringContainsString($sellerUser->email, $csv);
        $this->assertStringContainsString('/seller/'.$seller->public_id, $csv);

        $this->actingAs($sellerUser)->get('/admin/access-logs/export')->assertForbidden();
    }

    public function test_subscription_and_settings_are_in_main_navigation(): void
    {
        $this->assertNull(SubscriptionPage::getNavigationGroup());
        $this->assertSame(65, SubscriptionPage::getNavigationSort());

        $this->assertNull(MarketplaceAccountResource::getNavigationGroup());
        $this->assertSame(999, MarketplaceAccountResource::getNavigationSort());
    }

    /**
     * @return array{Seller, User}
     */
    private function tenant(): array
    {
        $user = User::factory()->create();
        $seller = Seller::factory()->create(['status' => 'active']);

        $seller->users()->attach($user, [
            'role' => SellerRole::Owner->value,
            'status' => MemberStatus::Active->value,
        ]);
        $user->update(['last_seller_id' => $seller->id]);

        return [$seller, $user];
    }
}
