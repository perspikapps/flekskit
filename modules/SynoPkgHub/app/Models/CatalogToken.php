<?php

namespace Modules\SynoPkgHub\Models;

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Modules\SynoPkgHub\Database\Factories\CatalogTokenFactory;

/**
 * Class CatalogToken
 *
 * A per-team Synology DSM Package Center catalog access token. Only the
 * SHA-256 hash of the token is persisted; the plaintext is generated and
 * shown to the user once, then discarded. Revocation is a soft delete.
 *
 * @property int $id
 * @property int $team_id
 * @property int|null $user_id
 * @property string $name
 * @property string $token_hash
 * @property \Illuminate\Support\Carbon|null $last_used_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property-read Team $team
 * @property-read User|null $user
 */
class CatalogToken extends Model
{
    use HasFactory;
    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'synopkg_catalog_tokens';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'team_id',
        'user_id',
        'name',
        'token_hash',
        'last_used_at',
    ];

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory(): CatalogTokenFactory
    {
        return CatalogTokenFactory::new();
    }

    /**
     * Get the attribute casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
        ];
    }

    /**
     * Get the team that owns this token.
     *
     * @return BelongsTo<Team, CatalogToken>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Get the user who generated this token.
     *
     * @return BelongsTo<User, CatalogToken>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Generate a new plaintext token. The caller is responsible for hashing
     * it via hashToken() before persisting, and for showing the plaintext to
     * the user exactly once.
     */
    public static function generateToken(): string
    {
        return Str::random(40);
    }

    /**
     * Hash a plaintext token for storage/lookup.
     */
    public static function hashToken(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }

    /**
     * Find an active (non-revoked) token by its plaintext value.
     */
    public static function findByToken(string $plainToken): ?self
    {
        return static::where('token_hash', static::hashToken($plainToken))->first();
    }
}
