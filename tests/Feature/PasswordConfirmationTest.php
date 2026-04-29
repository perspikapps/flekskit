<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasswordConfirmationTest extends TestCase
{
    use RefreshDatabase;

    public function test_confirm_password_screen_can_be_rendered(): void
    {
        $this->markTestSkipped('Password confirmation route (/user/confirm-password) is not registered; auth uses Filament panels.');
    }

    public function test_password_can_be_confirmed(): void
    {
        $this->markTestSkipped('Password confirmation route (/user/confirm-password) is not registered; auth uses Filament panels.');
    }

    public function test_password_is_not_confirmed_with_invalid_password(): void
    {
        $this->markTestSkipped('Password confirmation route (/user/confirm-password) is not registered; auth uses Filament panels.');
    }
}
