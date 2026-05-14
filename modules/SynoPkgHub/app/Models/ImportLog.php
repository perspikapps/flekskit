<?php

namespace Modules\SynoPkgHub\Models;

use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\SynoPkgHub\Database\Factories\ImportLogFactory;
use Modules\SynoPkgHub\Enums\TriggeredBy;

/**
 * Class ImportLog
 *
 * Records each package import attempt for auditing purposes.
 *
 * @property int $id
 * @property int $github_repository_id
 * @property int $team_id
 * @property string $release_tag
 * @property TriggeredBy $triggered_by
 * @property int $packages_found
 * @property int $builds_created
 * @property bool $missing_flag
 * @property string|null $error_message
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read GithubRepository $githubRepository
 * @property-read Team $team
 */
class ImportLog extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'synopkg_import_logs';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'github_repository_id',
        'team_id',
        'release_tag',
        'triggered_by',
        'packages_found',
        'builds_created',
        'missing_flag',
        'error_message',
    ];

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory(): ImportLogFactory
    {
        return ImportLogFactory::new();
    }

    /**
     * Get the attribute casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'triggered_by' => TriggeredBy::class,
            'missing_flag' => 'boolean',
        ];
    }

    /**
     * Get the GitHub repository associated with this log entry.
     *
     * @return BelongsTo<GithubRepository, ImportLog>
     */
    public function githubRepository(): BelongsTo
    {
        return $this->belongsTo(GithubRepository::class);
    }

    /**
     * Get the team associated with this log entry.
     *
     * @return BelongsTo<Team, ImportLog>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }
}
