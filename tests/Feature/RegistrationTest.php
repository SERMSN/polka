<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Seller;
use App\Models\User;
use App\Support\Identity\Inn;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_seller_can_register_and_gets_trial(): void
    {
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->seed(PlanSeeder::class);
        $inn = Inn::generate(false)->value;

        $response = $this->post('/register', [
            'name' => 'ИП Тестов',
            'legal_form' => 'ip',
            'inn' => $inn,
            'email' => 'new-seller@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $seller = Seller::query()->where('name', 'ИП Тестов')->firstOrFail();

        $response->assertRedirect('/seller/'.$seller->public_id);
        $this->assertDatabaseHas('users', ['email' => 'new-seller@example.com']);
        $this->assertDatabaseHas('seller_user', ['seller_id' => $seller->id, 'role' => 'owner']);
        $this->assertDatabaseHas('subscriptions', ['seller_id' => $seller->id, 'status' => 'trialing']);
        $this->assertSame('trial', $seller->status->value);
    }

    public function test_second_seller_with_same_inn_is_rejected(): void
    {
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->seed(PlanSeeder::class);
        $inn = Inn::generate(false)->value;

        $this->post('/register', [
            'name' => 'Первый кабинет',
            'legal_form' => 'ip',
            'inn' => $inn,
            'email' => 'first@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $this->post('/register', [
            'name' => 'Второй кабинет',
            'legal_form' => 'ip',
            'inn' => $inn,
            'email' => 'second@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertSessionHasErrors('inn');

        $this->assertSame(1, Seller::query()->count());
        $this->assertNull(User::query()->where('email', 'second@example.com')->first());
    }
}
