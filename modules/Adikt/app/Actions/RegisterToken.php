<?php

namespace Modules\Adikt\Actions;

use Modules\Adikt\Models\Token;
use Illuminate\Support\Facades\Auth;

/**
 * Action for registering a new token for external apps
 *
 * @package Modules\Adikt\Actions
 * @description Registers an external app and returns token and tracker ID
 */
class RegisterToken
{
    /**
     * Execute the token registration.
     *
     * @param array $parameters Action parameters
     * @return Token
     * @throws \Exception If registration fails
     */
    public function handle(array $parameters = []): Token
    {
        $user = Auth::user();
        
        if (!$user) {
            throw new \Exception('RegisterToken.handle: User must be authenticated');
        }

        if (!$user->currentTeam) {
            throw new \Exception('RegisterToken.handle: User must belong to a team');
        }

        if (empty($parameters['app_name'])) {
            throw new \Exception('RegisterToken.handle: App name is required');
        }

        if (empty($parameters['domain'])) {
            throw new \Exception('RegisterToken.handle: Domain is required');
        }

        $token = Token::create([
            'team_id' => $user->currentTeam->id,
            'user_id' => $user->id,
            'app_name' => $parameters['app_name'],
            'domain' => $parameters['domain'],
            'tags' => $parameters['tags'] ?? [],
            'status' => 'active',
        ]);

        return $token;
    }
}
