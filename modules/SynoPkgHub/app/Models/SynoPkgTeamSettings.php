<?php

namespace Modules\SynoPkgHub\Models;

use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\SynoPkgHub\Database\Factories\SynoPkgTeamSettingsFactory;

/**
 * Class SynoPkgTeamSettings
 *
 * Stores per-team configuration for the SynoPkgHub module.
 *
 * @property int $id
 * @property int $team_id
 * @property bool $allow_prerelease
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read Team $team
 */
class SynoPkgTeamSettings extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'synopkg_team_settings';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'team_id',
        'allow_prerelease',
    ];

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory(): SynoPkgTeamSettingsFactory
    {
        return SynoPkgTeamSettingsFactory::new();
    }

    /**
     * Get the attribute casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'allow_prerelease' => 'boolean',
        ];
    }

    /**
     * Get the team that owns these settings.
     *
     * @return BelongsTo<Team, SynoPkgTeamSettings>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }
}
