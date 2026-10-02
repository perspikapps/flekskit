<?php

namespace Modules\Kontext\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A single-use PKCE authorization code (stored hashed).
 *
 * @property int $id
 * @property string $code_hash
 * @property int $client_id
 * @property int $user_id
 * @property int $server_id
 * @property string $redirect_uri
 * @property string $code_challenge
 * @property string|null $scope
 * @property Carbon $expires_at
 * @property Carbon|null $used_at
 */
class OAuthCode extends Model
{
    protected $table = 'kontext_oauth_codes';

    protected $fillable = [
        'code_hash',
        'client_id',
        'user_id',
        'server_id',
        'redirect_uri',
        'code_challenge',
        'scope',
        'expires_at',
        'used_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(OAuthClient::class, 'client_id');
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(McpServer::class, 'server_id');
    }
}
