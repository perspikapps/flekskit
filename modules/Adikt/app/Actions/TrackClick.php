<?php

namespace Modules\Adikt\Actions;

use Modules\Adikt\Models\Click;

/**
 * Action for tracking ad clicks
 *
 * @package Modules\Adikt\Actions
 * @description Records an ad click
 */
class TrackClick
{
    /**
     * Execute the click tracking.
     *
     * @param array $parameters Action parameters
     * @return Click
     * @throws \Exception If tracking fails
     */
    public function handle(array $parameters = []): Click
    {
        if (empty($parameters['tracker_id'])) {
            throw new \Exception('TrackClick.handle: Tracker ID is required');
        }

        $click = Click::create([
            'tracker_id' => $parameters['tracker_id'],
            'clicked_at' => now(),
        ]);

        return $click;
    }
}
