<?php

namespace Modules\SynoPkgHub\Models;

use App\Models\Team;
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
 * Used to authenticate requests to the Synology DSM package catalog endpoint.
 *
 * @property int $id
 * @property int $team_id
 * @property string $token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Team $team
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
        'token',
    ];

    /**
     * Get the factory for the model.
     */
    protected static function newFactory(): CatalogTokenFactory
    {
        return CatalogTokenFactory::new();
    }

    /**
     * Get the team that owns this catalog token.
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Generate a cryptographically random catalog token string.
     */
    public static function generateToken(): string
    {
        return Str::random(64);
    }
}
