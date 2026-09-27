<?php

namespace Modules\Kontext\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Modules\Kontext\Database\Factories\OAuthClientFactory;

/**
 * An OAuth 2.1 client registered through RFC 7591 dynamic registration.
 * Public clients (the norm for MCP) have no secret and must use PKCE.
 *
 * @property int $id
 * @property string $client_id
 * @property string $name
 * @property array<int, string> $redirect_uris
 * @property string|null $secret_hash
 * @property Carbon|null $revoked_at
 */
class OAuthClient extends Model
{
    use HasFactory;

    protected $table = 'kontext_oauth_clients';

    protected $fillable = [
        'client_id',
        'name',
        'redirect_uris',
        'secret_hash',
        'revoked_at',
    ];

    protected $hidden = ['secret_hash'];

    protected function casts(): array
    {
        return [
            'redirect_uris' => 'array',
            'revoked_at' => 'datetime',
        ];
    }

    protected static function newFactory(): OAuthClientFactory
    {
        return OAuthClientFactory::new();
    }

    public function allowsRedirect(string $uri): bool
    {
        return in_array($uri, $this->redirect_uris, true);
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }
}
