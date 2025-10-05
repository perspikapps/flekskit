<?php

namespace Modules\Adikt\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Adikt\Actions\TrackImpression;
use Modules\Adikt\Models\Ad;
use Modules\Adikt\Models\Token;
use Modules\Adikt\Models\Impression;
use App\Models\User;

/**
 * Tests for TrackImpression Action
 *
 * @package Modules\Adikt\Tests\Feature
 * @description Feature tests for impression tracking
 */
class TrackImpressionActionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test successful impression tracking.
     *
     * @return void
     */
    public function test_can_track_impression_with_valid_data(): void
    {
        $user = User::factory()->withPersonalTeam()->create();
        $team = $user->ownedTeams->first();

        $ad = Ad::create([
            'team_id' => $team->id,
            'title' => 'Test Ad',
            'banner_path' => 'test.jpg',
            'link' => 'https://example.com',
            'status' => 'published',
        ]);

        $token = Token::create([
            'team_id' => $team->id,
            'user_id' => $user->id,
            'app_name' => 'Test App',
            'domain' => 'testapp.com',
            'status' => 'active',
        ]);

        $action = new TrackImpression();
        $impression = $action->handle([
            'token' => $token->token,
            'ad_id' => $ad->id,
            'domain' => 'testapp.com',
        ]);

        $this->assertNotNull($impression);
        $this->assertEquals($token->id, $impression->token_id);
        $this->assertEquals($ad->id, $impression->ad_id);
        $this->assertEquals('testapp.com', $impression->domain);
        $this->assertDatabaseHas('adikt_impressions', [
            'token_id' => $token->id,
            'ad_id' => $ad->id,
        ]);
    }

    /**
     * Test impression tracking fails without token.
     *
     * @return void
     */
    public function test_cannot_track_impression_without_token(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('TrackImpression.handle: Token is required');

        $action = new TrackImpression();
        $action->handle([
            'ad_id' => 1,
        ]);
    }

    /**
     * Test impression tracking fails without ad_id.
     *
     * @return void
     */
    public function test_cannot_track_impression_without_ad_id(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('TrackImpression.handle: Ad ID is required');

        $action = new TrackImpression();
        $action->handle([
            'token' => 'tok_test',
        ]);
    }
}
