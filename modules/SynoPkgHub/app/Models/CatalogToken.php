<?php

namespace Modules\SynoPkgHub\Models;

use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Modules\SynoPkgHub\Database\Factories\CatalogTokenFactory;

/**
 * Class CatalogToken
 *
 * Represents a team-scoped catalog access token for the SynoPkgHub module.
 * The plain token is shown once at creation and never stored; only its SHA-256
 * hash is persisted so that a database breach cannot expose working tokens.
 *
 * @property int $id
 * @property int $team_id
 * @property int|null $user_id
 * @property string $name
 * @property string $token_hash
 * @property Carbon|null $last_used_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Team $team
 * @property-read User|null $user
 */
class CatalogToken extends Model
{
    use HasFactory;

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
     * The attributes that should be hidden from serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = ['token_hash'];

    /**
     * Get the factory for the model.
     */
    protected static function newFactory(): CatalogTokenFactory
    {
        return CatalogTokenFactory::new();
    }

    /**
     * Attribute casts.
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
     * Get the team that owns this catalog token.
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Get the user who created this catalog token.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Generate a cryptographically random plain-text catalog token string.
     */
    public static function generateToken(): string
    {
        return Str::random(64);
    }

    /**
     * Return the SHA-256 hash of a plain-text token for secure storage and comparison.
     */
    public static function hashToken(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }

    /**
     * Find a token record that matches the given plain-text token.
     */
    public static function findByToken(string $plainToken): ?static
    {
        return static::where('token_hash', static::hashToken($plainToken))->first();
    }
}
