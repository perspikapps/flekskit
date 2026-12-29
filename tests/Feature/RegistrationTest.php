<?php

namespace Tests\Feature;

use App\Actions\Fortify\StartFirstUserWindow;
use App\Filament\App\Pages\Auth\Register;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Features;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        if (! Features::enabled(Features::registration())) {
            $this->markTestSkipped('Registration support is not enabled.');
        }

        $response = $this->get('/app/register');

        $response->assertStatus(200);
    }

    public function test_registration_screen_cannot_be_rendered_if_support_is_disabled(): void
    {
        if (Features::enabled(Features::registration())) {
            $this->markTestSkipped('Registration support is enabled.');
        }

        $response = $this->get('/app/register');

        $response->assertStatus(404);
    }

    public function test_new_users_can_register(): void
    {
        if (! Features::enabled(Features::registration())) {
            $this->markTestSkipped('Registration support is not enabled.');
        }

        Livewire::test(Register::class)
            ->set('data.name', 'Test User')
            ->set('data.email', 'test@example.com')
            ->set('data.password', 'Password1!')
            ->set('data.passwordConfirmation', 'Password1!')
            ->call('register')
            ->assertHasNoErrors();

        $this->assertTrue(User::where('email', 'test@example.com')->exists());
        $this->assertAuthenticated();
    }

    public function test_first_user_warning_is_only_shown_while_no_user_exists(): void
    {
        if (! Features::enabled(Features::registration())) {
            $this->markTestSkipped('Registration support is not enabled.');
        }

        $this->get('/app/register')->assertSee('This first account becomes the root user');

        User::factory()->create();

        $this->get('/app/register')->assertDontSee('This first account becomes the root user');
    }

    public function test_first_user_registered_in_production_gets_a_team_and_super_admin(): void
    {
        if (! Features::enabled(Features::registration())) {
            $this->markTestSkipped('Registration support is not enabled.');
        }

        $this->app['env'] = 'production';
        config(['filament-shield.super_admin.assign_to_first_user' => true]);
        @unlink(storage_path(StartFirstUserWindow::MARKER));

        try {
            $this->registerThroughPanel('root@example.com')->assertHasNoErrors();
        } finally {
            @unlink(storage_path(StartFirstUserWindow::MARKER));
        }

        $user = User::where('email', 'root@example.com')->firstOrFail();
        setPermissionsTeamId($user->personalTeam()->getKey());

        $this->assertTrue($user->hasRole(config('filament-shield.super_admin.name', 'super-admin')));
        $this->assertTrue($user->is_admin);
    }

    public function test_an_invite_only_production_site_refuses_strangers(): void
    {
        if (! Features::enabled(Features::registration())) {
            $this->markTestSkipped('Registration support is not enabled.');
        }

        $this->app['env'] = 'production';
        config(['app.invite_only' => true]);
        User::factory()->withPersonalTeam()->create();

        $this->registerThroughPanel('stranger@example.com')->assertHasErrors(['data.email']);

        $this->assertFalse(User::where('email', 'stranger@example.com')->exists());
    }

    private function registerThroughPanel(string $email): Testable
    {
        return Livewire::test(Register::class)
            ->set('data.name', 'Test User')
            ->set('data.email', $email)
            ->set('data.password', 'Password1!')
            ->set('data.passwordConfirmation', 'Password1!')
            ->call('register');
    }
}
