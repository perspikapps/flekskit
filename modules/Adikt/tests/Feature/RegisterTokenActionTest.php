<?php

namespace Modules\Adikt\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Adikt\Actions\RegisterToken;
use App\Models\User;
use App\Models\Team;
use Illuminate\Support\Facades\Auth;

/**
 * Tests for RegisterToken Action
 *
 * @package Modules\Adikt\Tests\Feature
 * @description Feature tests for token registration
 */
class RegisterTokenActionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test successful token registration.
     *
     * @return void
     */
    public function test_can_register_token_with_valid_data(): void
    {
        $user = User::factory()->withPersonalTeam()->create();
        Auth::login($user);

        $action = new RegisterToken();
        $token = $action->handle([
            'app_name' => 'Test App',
            'domain' => 'testapp.com',
            'tags' => ['travel', 'technology'],
        ]);

        $this->assertNotNull($token);
        $this->assertEquals('Test App', $token->app_name);
        $this->assertEquals('testapp.com', $token->domain);
        $this->assertNotEmpty($token->token);
        $this->assertNotEmpty($token->tracker_id);
        $this->assertEquals('active', $token->status);
    }

    /**
     * Test token registration fails without authentication.
     *
     * @return void
     */
    public function test_cannot_register_token_without_authentication(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('RegisterToken.handle: User must be authenticated');

        $action = new RegisterToken();
        $action->handle([
            'app_name' => 'Test App',
            'domain' => 'testapp.com',
        ]);
    }

    /**
     * Test token registration fails without app name.
     *
     * @return void
     */
    public function test_cannot_register_token_without_app_name(): void
    {
        $user = User::factory()->withPersonalTeam()->create();
        Auth::login($user);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('RegisterToken.handle: App name is required');

        $action = new RegisterToken();
        $action->handle([
            'domain' => 'testapp.com',
        ]);
    }

    /**
     * Test token registration fails without domain.
     *
     * @return void
     */
    public function test_cannot_register_token_without_domain(): void
    {
        $user = User::factory()->withPersonalTeam()->create();
        Auth::login($user);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('RegisterToken.handle: Domain is required');

        $action = new RegisterToken();
        $action->handle([
            'app_name' => 'Test App',
        ]);
    }
}
