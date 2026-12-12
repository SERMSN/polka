<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Seller;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ReadOnlyModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_mode_blocks_model_writes(): void
    {
        session(['demo_mode' => true]);

        $this->expectException(AuthorizationException::class);

        Seller::factory()->create();
    }

    public function test_impersonation_read_only_blocks_model_writes(): void
    {
        session(['impersonated_by' => 1]);

        $this->expectException(AuthorizationException::class);

        Seller::factory()->create();
    }
}
