<?php

namespace Modules\Adikt\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Adikt\Actions\ServeAd;
use Modules\Adikt\Models\Ad;
use Modules\Adikt\Models\Token;
use App\Models\User;

/**
 * Tests for ServeAd Action
 *
 * @package Modules\Adikt\Tests\Feature
 * @description Feature tests for ad serving logic
 */
class ServeAdActionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test successful ad serving with valid token.
     *
     * @return void
     */
    public function test_can_serve_ad_with_valid_token(): void
    {
        $user = User::factory()->withPersonalTeam()->create();
        $team = $user->ownedTeams->first();

        // Create a published ad
        $ad = Ad::create([
            'team_id' => $team->id,
            'title' => 'Test Ad',
            'banner_path' => 'test.jpg',
            'link' => 'https://example.com',
            'status' => 'published',
            'tags' => ['travel'],
        ]);

        // Create a token
        $token = Token::create([
            'team_id' => $team->id,
            'user_id' => $user->id,
            'app_name' => 'Test App',
            'domain' => 'testapp.com',
            'tags' => ['travel'],
            'status' => 'active',
        ]);

        $action = new ServeAd();
        $servedAd = $action->handle(['token' => $token->token]);

        $this->assertNotNull($servedAd);
        $this->assertEquals($ad->id, $servedAd->id);
    }

    /**
     * Test ad serving fails with invalid token.
     *
     * @return void
     */
    public function test_cannot_serve_ad_with_invalid_token(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('ServeAd.handle: Invalid or inactive token');

        $action = new ServeAd();
        $action->handle(['token' => 'invalid_token']);
    }

    /**
     * Test ad serving returns null when no matching ads exist.
     *
     * @return void
     */
    public function test_returns_null_when_no_matching_ads_exist(): void
    {
        $user = User::factory()->withPersonalTeam()->create();
        $team = $user->ownedTeams->first();

        // Create a token without any matching ads
        $token = Token::create([
            'team_id' => $team->id,
            'user_id' => $user->id,
            'app_name' => 'Test App',
            'domain' => 'testapp.com',
            'tags' => ['travel'],
            'status' => 'active',
        ]);

        $action = new ServeAd();
        $servedAd = $action->handle(['token' => $token->token]);

        $this->assertNull($servedAd);
    }

    /**
     * Test ad serving with draft ad.
     *
     * @return void
     */
    public function test_does_not_serve_draft_ads(): void
    {
        $user = User::factory()->withPersonalTeam()->create();
        $team = $user->ownedTeams->first();

        // Create a draft ad
        Ad::create([
            'team_id' => $team->id,
            'title' => 'Draft Ad',
            'banner_path' => 'test.jpg',
            'link' => 'https://example.com',
            'status' => 'draft',
            'tags' => ['travel'],
        ]);

        // Create a token
        $token = Token::create([
            'team_id' => $team->id,
            'user_id' => $user->id,
            'app_name' => 'Test App',
            'domain' => 'testapp.com',
            'tags' => ['travel'],
            'status' => 'active',
        ]);

        $action = new ServeAd();
        $servedAd = $action->handle(['token' => $token->token]);

        $this->assertNull($servedAd);
    }
}
