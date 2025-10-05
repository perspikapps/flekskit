<?php

namespace Modules\Adikt\Actions;

use Modules\Adikt\Models\Token;
use Illuminate\Support\Str;

/**
 * Action for refreshing a token
 *
 * @package Modules\Adikt\Actions
 * @description Generates new token and tracker ID for an existing registration
 */
class RefreshToken
{
    /**
     * Execute the token refresh.
     *
     * @param array $parameters Action parameters
     * @return Token
     * @throws \Exception If refresh fails
     */
    public function handle(array $parameters = []): Token
    {
        if (empty($parameters['token_id'])) {
            throw new \Exception('RefreshToken.handle: Token ID is required');
        }

        $token = Token::find($parameters['token_id']);

        if (!$token) {
            throw new \Exception('RefreshToken.handle: Token not found');
        }

        $token->token = 'tok_' . Str::random(32);
        $token->tracker_id = 'trk_' . Str::random(32);
        $token->status = 'active';
        $token->save();

        return $token;
    }
}
