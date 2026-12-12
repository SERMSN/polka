<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class LoginPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_uses_branded_auth_design(): void
    {
        $this->get('/seller/login')
            ->assertOk()
            ->assertSee('Вход в кабинет')
            ->assertSee('Ozon и WB в одном окне')
            ->assertSee('Создать бесплатно')
            ->assertSee('Посмотреть демо-кабинет')
            ->assertDontSee('polka-app-footer');
    }
}
