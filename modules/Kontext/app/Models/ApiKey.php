<?php

namespace Modules\Kontext\Models;

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Modules\Kontext\Database\Factories\ApiKeyFactory;

/**
 * A bearer API key for MCP endpoints. `server_id = null` means the key is
 * valid for every server of its team. Only the SHA-256 hash is stored.
 *
 * @property int $id
 * @property int $team_id
 * @property int|null $server_id
 * @property int|null $user_id
 * @property string $name
 * @property string $prefix
 * @property string $token_hash
 * @property int|null $monthly_quota
 * @property Carbon|null $last_used_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $revoked_at
 */
class ApiKey extends Model
{
    use HasFactory;

    public const PREFIX = 'kx_';

    protected $table = 'kontext_api_keys';

    protected $fillable = [
        'team_id',
        'server_id',
        'user_id',
        'name',
        'prefix',
        'token_hash',
        'monthly_quota',
        'last_used_at',
        'expires_at',
        'revoked_at',
    ];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'monthly_quota' => 'integer',
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    protected static function newFactory(): ApiKeyFactory
    {
        return ApiKeyFactory::new();
    }

    public static function generateToken(): string
    {
        return self::PREFIX.Str::random(40);
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(McpServer::class, 'server_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isUsable(): bool
    {
        return $this->revoked_at === null
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function canAccess(McpServer $server): bool
    {
        return $this->team_id === $server->team_id
            && ($this->server_id === null || $this->server_id === $server->id);
    }
}
