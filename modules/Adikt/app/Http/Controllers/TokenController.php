<?php

namespace Modules\Adikt\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Adikt\Actions\RegisterToken;
use Modules\Adikt\Actions\RefreshToken;
use Modules\Adikt\Actions\RevokeToken;
use Modules\Adikt\Models\Token;
use Illuminate\Support\Facades\Auth;

/**
 * Token Controller
 *
 * @package Modules\Adikt\Http\Controllers
 * @description Handles token registration and management
 */
class TokenController extends Controller
{
    /**
     * Register a new token.
     */
    public function register(Request $request, RegisterToken $registerToken)
    {
        $validated = $request->validate([
            'app_name' => 'required|string|max:255',
            'domain' => 'required|string|max:255',
            'tags' => 'nullable|array',
        ]);

        try {
            $token = $registerToken->handle($validated);

            return response()->json([
                'success' => true,
                'token' => $token->token,
                'tracker_id' => $token->tracker_id,
                'app_name' => $token->app_name,
                'domain' => $token->domain,
                'tags' => $token->tags,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Get current user's tokens.
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $tokens = Token::where('user_id', $user->id)
            ->where('team_id', $user->currentTeam->id)
            ->with(['impressions', 'impressions.ad'])
            ->get()
            ->map(function ($token) {
                $impressions = $token->impressions;
                $clicks = \Modules\Adikt\Models\Click::where('tracker_id', $token->tracker_id)->count();
                
                return [
                    'id' => $token->id,
                    'app_name' => $token->app_name,
                    'domain' => $token->domain,
                    'tags' => $token->tags,
                    'token' => $token->token,
                    'tracker_id' => $token->tracker_id,
                    'status' => $token->status,
                    'created_at' => $token->created_at,
                    'analytics' => [
                        'impressions' => $impressions->count(),
                        'clicks' => $clicks,
                        'ctr' => $impressions->count() > 0 ? round(($clicks / $impressions->count()) * 100, 2) : 0,
                    ],
                ];
            });

        return response()->json([
            'success' => true,
            'tokens' => $tokens,
        ]);
    }

    /**
     * Refresh a token.
     */
    public function refresh(Request $request, $id, RefreshToken $refreshToken)
    {
        try {
            $token = $refreshToken->handle(['token_id' => $id]);

            return response()->json([
                'success' => true,
                'token' => $token->token,
                'tracker_id' => $token->tracker_id,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Revoke a token.
     */
    public function revoke(Request $request, $id, RevokeToken $revokeToken)
    {
        try {
            $token = $revokeToken->handle(['token_id' => $id]);

            return response()->json([
                'success' => true,
                'status' => $token->status,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }
}
