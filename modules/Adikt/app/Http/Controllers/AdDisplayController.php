<?php

namespace Modules\Adikt\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Adikt\Actions\ServeAd;
use Modules\Adikt\Actions\TrackImpression;
use Modules\Adikt\Actions\TrackClick;

/**
 * Ad Display Controller
 *
 * @package Modules\Adikt\Http\Controllers
 * @description Handles ad serving and click tracking
 */
class AdDisplayController extends Controller
{
    /**
     * Serve an ad for the given token.
     */
    public function show(Request $request, $token, ServeAd $serveAd, TrackImpression $trackImpression)
    {
        try {
            $ad = $serveAd->handle(['token' => $token]);

            if (!$ad) {
                return $this->renderNoAd();
            }

            // Get the token model to retrieve tracker_id
            $tokenModel = \Modules\Adikt\Models\Token::where('token', $token)->first();

            // Track the impression
            $domain = $request->header('referer') ? parse_url($request->header('referer'), PHP_URL_HOST) : '';
            $trackImpression->handle([
                'token' => $token,
                'ad_id' => $ad->id,
                'domain' => $domain,
            ]);

            return $this->renderAd($ad, $tokenModel->tracker_id ?? '');
        } catch (\Exception $e) {
            return $this->renderError($e->getMessage());
        }
    }

    /**
     * Track a click.
     */
    public function click(Request $request, TrackClick $trackClick)
    {
        $trackerId = $request->query('t');

        if (!$trackerId) {
            return redirect('/');
        }

        try {
            $trackClick->handle(['tracker_id' => $trackerId]);
        } catch (\Exception $e) {
            // Silent fail for tracking
        }

        $url = $request->query('url');
        if ($url) {
            return redirect($url);
        }

        return redirect('/');
    }

    /**
     * Render ad HTML.
     */
    private function renderAd($ad, $trackerId = '')
    {
        $bannerUrl = asset('storage/' . $ad->banner_path);
        $clickUrl = route('adikt.click') . '?t=' . urlencode($trackerId) . '&url=' . urlencode($ad->link);

        $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: system-ui, -apple-system, sans-serif; }
        .ad-container { 
            width: 100%; 
            max-width: 100%; 
            overflow: hidden; 
        }
        .ad-link { 
            display: block; 
            width: 100%; 
        }
        .ad-banner { 
            width: 100%; 
            height: auto; 
            display: block; 
        }
    </style>
</head>
<body>
    <div class="ad-container">
        <a href="{$clickUrl}" target="_top" class="ad-link" rel="noopener noreferrer">
            <img src="{$bannerUrl}" alt="Advertisement" class="ad-banner">
        </a>
    </div>
</body>
</html>
HTML;

        return response($html)->header('Content-Type', 'text/html');
    }

    /**
     * Render no ad HTML.
     */
    private function renderNoAd()
    {
        $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: system-ui, -apple-system, sans-serif; }
        .no-ad { 
            padding: 20px; 
            text-align: center; 
            color: #666; 
        }
    </style>
</head>
<body>
    <div class="no-ad">No ads available</div>
</body>
</html>
HTML;

        return response($html)->header('Content-Type', 'text/html');
    }

    /**
     * Render error HTML.
     */
    private function renderError($message)
    {
        $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: system-ui, -apple-system, sans-serif; }
        .error { 
            padding: 20px; 
            text-align: center; 
            color: #f00; 
        }
    </style>
</head>
<body>
    <div class="error">Error loading ad</div>
</body>
</html>
HTML;

        return response($html)->header('Content-Type', 'text/html');
    }
}
