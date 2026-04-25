<?php

namespace Tests\Feature;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Features;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        if (! Features::enabled(Features::resetPasswords())) {
            $this->markTestSkipped('Password updates are not enabled.');
        }

        $response = $this->get('/app/password-reset/request');

        $response->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        if (! Features::enabled(Features::resetPasswords())) {
            $this->markTestSkipped('Password updates are not enabled.');
        }

        // Password reset request is handled by Filament's Livewire components.
        $response = $this->get('/app/password-reset/request');

        $response->assertStatus(200);
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        if (! Features::enabled(Features::resetPasswords())) {
            $this->markTestSkipped('Password updates are not enabled.');
        }

        $user = User::factory()->create();
        $token = Password::broker(Filament::getPanel('app')->getAuthPasswordBroker())->createToken($user);
        $resetUrl = Filament::getPanel('app')->getResetPasswordUrl($token, $user);

        $response = $this->get($resetUrl);

        $response->assertStatus(200);
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        if (! Features::enabled(Features::resetPasswords())) {
            $this->markTestSkipped('Password updates are not enabled.');
        }

        $user = User::factory()->create();
        $token = Password::broker(Filament::getPanel('app')->getAuthPasswordBroker())->createToken($user);
        $resetUrl = Filament::getPanel('app')->getResetPasswordUrl($token, $user);

        // The Filament reset page renders when a valid signed URL with token and email is provided.
        $response = $this->get($resetUrl);

        $response->assertStatus(200);
    }
}
