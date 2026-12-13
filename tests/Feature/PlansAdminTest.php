<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Admin\Resources\Plans\Pages\CreatePlan;
use App\Filament\Admin\Resources\Plans\Pages\EditPlan;
use App\Models\Plan;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class PlansAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::query()->create(['name' => 'super_admin', 'guard_name' => 'web']);

        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_plan_can_be_edited_in_admin(): void
    {
        $plan = Plan::factory()->create([
            'code' => 'start',
            'name' => 'Старт',
            'price_monthly' => 149_000,
            'price_yearly' => 1_430_400,
            'limits' => ['skus' => 500, 'accounts' => 1, 'users' => 3, 'exports_per_month' => 20],
        ]);

        Livewire::test(EditPlan::class, ['record' => $plan->getRouteKey()])
            ->assertFormSet([
                'price_monthly_rub' => 1490.0,
                'limit_skus' => 500,
            ])
            ->fillForm([
                'price_monthly_rub' => 1990,
                'limit_skus' => 800,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $plan->refresh();

        $this->assertSame(199_000, $plan->price_monthly);
        $this->assertSame(800, $plan->limit('skus'));
    }

    public function test_plan_can_be_created_in_admin(): void
    {
        Livewire::test(CreatePlan::class)
            ->fillForm([
                'code' => 'scale',
                'name' => 'Масштаб',
                'price_monthly_rub' => 12_990,
                'price_yearly_rub' => 124_700,
                'limit_skus' => 50_000,
                'limit_accounts' => 20,
                'limit_users' => 50,
                'limit_exports' => 1000,
                'sort_order' => 40,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $plan = Plan::query()->where('code', 'scale')->firstOrFail();

        $this->assertSame(1_299_000, $plan->price_monthly);
        $this->assertSame(50_000, $plan->limit('skus'));
    }
}
