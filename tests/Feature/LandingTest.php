<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Marketplace;
use App\Models\Plan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class LandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_shows_current_features_and_no_fake_numbers(): void
    {
        Marketplace::query()->create(['code' => 'ozon', 'name' => 'Ozon', 'is_active' => true]);

        Plan::factory()->create([
            'code' => 'start',
            'name' => 'Старт',
            'is_active' => true,
            'price_monthly' => 149_000,
            'price_yearly' => 1_430_000,
        ]);

        $response = $this->get('/');

        $response
            ->assertOk()
            ->assertSee('Юнит-экономика')
            ->assertSee('Синхронизация и сверки')
            ->assertSee('Алерты')
            ->assertSee('Экспорт данных')
            ->assertSee('Ключи только на чтение')
            ->assertDontSee('продавцов считают маржу')
            ->assertDontSee('оборота под аналитикой')
            ->assertDontSee('средняя оценка сервиса');
    }
}
