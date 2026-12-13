<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\MemberStatus;
use App\Enums\SellerRole;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Models\Seller;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use STS\FilamentImpersonate\Facades\Impersonation;
use Tests\TestCase;

final class ImpersonationTest extends TestCase
{
    use RefreshDatabase;

    public function test_leave_impersonation_returns_admin_to_users_page(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $admin = User::factory()->create();

        $seller = Seller::factory()->create(['status' => 'active']);
        $owner = User::factory()->create();
        $seller->users()->attach($owner, [
            'role' => SellerRole::Owner->value,
            'status' => MemberStatus::Active->value,
        ]);
        $owner->update(['last_seller_id' => $seller->id]);

        $this->actingAs($admin);

        session()->put('impersonate.back_to', UserResource::getUrl('index'));

        $this->assertTrue(Impersonation::enter($admin, $owner, 'web'));

        $this->get('/filament-impersonate/leave')
            ->assertRedirect(UserResource::getUrl('index'));

        $this->assertAuthenticatedAs($admin);
    }
}
