<?php

namespace Modules\Kontext\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * An OAuth access / refresh token pair bound to one user and one server
 * (RFC 8707 audience restriction). Only hashes are stored.
 *
 * @property int $id
 * @property string $access_hash
 * @property string|null $refresh_hash
 * @property int $client_id
 * @property int $user_id
 * @property int $server_id
 * @property string|null $scope
 * @property Carbon $expires_at
 * @property Carbon|null $refresh_expires_at
 * @property Carbon|null $last_used_at
 * @property Carbon|null $revoked_at
 */
class OAuthToken extends Model
{
    protected $table = 'kontext_oauth_tokens';

    protected $fillable = [
        'access_hash',
        'refresh_hash',
        'client_id',
        'user_id',
        'server_id',
        'scope',
        'expires_at',
        'refresh_expires_at',
        'last_used_at',
        'revoked_at',
    ];

    protected $hidden = ['access_hash', 'refresh_hash'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'refresh_expires_at' => 'datetime',
            'last_used_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(OAuthClient::class, 'client_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(McpServer::class, 'server_id');
    }

    public function isAccessUsable(): bool
    {
        return $this->revoked_at === null && $this->expires_at->isFuture();
    }
}
