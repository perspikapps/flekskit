<?php

namespace Modules\SynoPkgHub\Models;

use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\SynoPkgHub\Database\Factories\ImportLogFactory;
use Modules\SynoPkgHub\Enums\ImportLogType;
use Modules\SynoPkgHub\Enums\ImportStatus;
use Modules\SynoPkgHub\Enums\TriggeredBy;

/**
 * Class ImportLog
 *
 * Records each import attempt for auditing purposes. One row per release tag
 * per phase: a "sync_release" entry (GitHub-only read, declares new Package/
 * Version rows) and, when it found something new, a follow-up
 * "import_package" entry (.spk download/extraction, populates Builds).
 *
 * @property int $id
 * @property int|null $github_repository_id
 * @property int $team_id
 * @property string|null $release_tag
 * @property TriggeredBy|null $triggered_by
 * @property ImportLogType $type
 * @property ImportStatus $status
 * @property int $packages_found
 * @property int $builds_created
 * @property bool $missing_flag
 * @property string|null $error_message
 * @property string|null $details
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read PackageGitRepository $githubRepository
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
        'type',
        'status',
        'packages_found',
        'builds_created',
        'missing_flag',
        'error_message',
        'details',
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
            'type' => ImportLogType::class,
            'status' => ImportStatus::class,
            'missing_flag' => 'boolean',
        ];
    }

    /**
     * Get the GitHub repository associated with this log entry.
     *
     * @return BelongsTo<PackageGitRepository, ImportLog>
     */
    public function githubRepository(): BelongsTo
    {
        return $this->belongsTo(PackageGitRepository::class);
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
