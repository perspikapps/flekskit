<?php

namespace Modules\Adikt\Actions;

use Modules\Adikt\Models\Ad;
use Modules\Adikt\Models\Token;
use Illuminate\Support\Facades\DB;

/**
 * Action for serving advertisements
 *
 * @package Modules\Adikt\Actions
 * @description Selects and serves an appropriate ad based on token and tags
 */
class ServeAd
{
    /**
     * Execute the ad serving logic.
     *
     * @param array $parameters Action parameters
     * @return Ad|null
     * @throws \Exception If serving fails
     */
    public function handle(array $parameters = []): ?Ad
    {
        if (empty($parameters['token'])) {
            throw new \Exception('ServeAd.handle: Token is required');
        }

        $tokenString = $parameters['token'];
        
        // Find the token
        $token = Token::where('token', $tokenString)
            ->where('status', 'active')
            ->first();

        if (!$token) {
            throw new \Exception('ServeAd.handle: Invalid or inactive token');
        }

        // Get tags from token
        $tags = $token->tags ?? [];

        // Build query for active ads in the same team
        $query = Ad::active()
            ->where('team_id', $token->team_id);

        // Filter by tags if available
        if (!empty($tags)) {
            $query->withTags($tags);
        }

        // Get ads with impression counts (weighted toward low-impression ads)
        $ads = $query->leftJoin('adikt_impressions', 'adikt_ads.id', '=', 'adikt_impressions.ad_id')
            ->select(
                'adikt_ads.*',
                DB::raw('COUNT(adikt_impressions.id) as impression_count')
            )
            ->groupBy(
                'adikt_ads.id',
                'adikt_ads.team_id',
                'adikt_ads.title',
                'adikt_ads.banner_path',
                'adikt_ads.link',
                'adikt_ads.description',
                'adikt_ads.tags',
                'adikt_ads.status',
                'adikt_ads.start_date',
                'adikt_ads.end_date',
                'adikt_ads.created_at',
                'adikt_ads.updated_at'
            )
            ->orderBy('impression_count', 'asc')
            ->orderBy('adikt_ads.created_at', 'desc')
            ->limit(10)
            ->get();

        if ($ads->isEmpty()) {
            return null;
        }

        // Weighted random selection (newer and lower impressions have higher weight)
        $weights = [];
        $maxImpressions = $ads->max('impression_count') ?: 1;
        
        foreach ($ads as $index => $ad) {
            // Weight formula: higher weight for newer ads and lower impressions
            $ageWeight = ($ads->count() - $index);
            $impressionWeight = $maxImpressions - ($ad->impression_count ?? 0) + 1;
            $weights[] = $ageWeight * $impressionWeight;
        }

        $totalWeight = array_sum($weights);
        $random = mt_rand(1, $totalWeight);
        $currentWeight = 0;

        foreach ($ads as $index => $ad) {
            $currentWeight += $weights[$index];
            if ($random <= $currentWeight) {
                return $ad;
            }
        }

        return $ads->first();
    }
}
