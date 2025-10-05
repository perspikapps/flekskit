<?php

namespace Modules\Adikt\Actions;

use Modules\Adikt\Models\Impression;
use Modules\Adikt\Models\Token;

/**
 * Action for tracking ad impressions
 *
 * @package Modules\Adikt\Actions
 * @description Records an ad impression
 */
class TrackImpression
{
    /**
     * Execute the impression tracking.
     *
     * @param array $parameters Action parameters
     * @return Impression
     * @throws \Exception If tracking fails
     */
    public function handle(array $parameters = []): Impression
    {
        if (empty($parameters['token'])) {
            throw new \Exception('TrackImpression.handle: Token is required');
        }

        if (empty($parameters['ad_id'])) {
            throw new \Exception('TrackImpression.handle: Ad ID is required');
        }

        // Find the token
        $token = Token::where('token', $parameters['token'])->first();

        if (!$token) {
            throw new \Exception('TrackImpression.handle: Token not found');
        }

        $impression = Impression::create([
            'token_id' => $token->id,
            'ad_id' => $parameters['ad_id'],
            'domain' => $parameters['domain'] ?? '',
            'viewed_at' => now(),
        ]);

        return $impression;
    }
}
