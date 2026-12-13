<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class GoalTest extends TestCase
{
    use RefreshDatabase;

    public function test_goal_is_saved_in_kopecks(): void
    {
        $seller = Seller::factory()->create(['status' => 'active']);
        $user = User::factory()->create();
        $seller->users()->attach($user, ['role' => 'owner', 'status' => 'active']);

        $this->actingAs($user)
            ->post('/seller/'.$seller->public_id.'/goal', ['goal' => 2_000_000])
            ->assertRedirect();

        $this->assertSame(200_000_000, $seller->refresh()->settings['revenue_goal'] ?? null);
    }
}
