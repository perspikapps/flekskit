<?php

namespace Modules\Adikt\Actions;

use Modules\Adikt\Models\Token;

/**
 * Action for revoking a token
 *
 * @package Modules\Adikt\Actions
 * @description Revokes an active token
 */
class RevokeToken
{
    /**
     * Execute the token revocation.
     *
     * @param array $parameters Action parameters
     * @return Token
     * @throws \Exception If revocation fails
     */
    public function handle(array $parameters = []): Token
    {
        if (empty($parameters['token_id'])) {
            throw new \Exception('RevokeToken.handle: Token ID is required');
        }

        $token = Token::find($parameters['token_id']);

        if (!$token) {
            throw new \Exception('RevokeToken.handle: Token not found');
        }

        $token->status = 'revoked';
        $token->save();

        return $token;
    }
}
