<?php

namespace Modules\KlickSplit\Models;

use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\KlickSplit\Database\Factories\MonorepoFactory;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;

/**
 * A team's monorepo whose sub-directories are split to, and merged back
 * from, their own repositories.
 *
 * @property int $id
 * @property int $team_id
 * @property int $github_repository_id
 * @property string $branch
 * @property bool $auto_split
 * @property bool $split_tags
 * @property bool $auto_merge_back
 * @property bool $enabled
 * @property-read GithubRepository $repository
 */
class Monorepo extends Model
{
    /** @use HasFactory<MonorepoFactory> */
    use HasFactory;

    protected $table = 'klicksplit_monorepos';

    protected $fillable = [
        'team_id',
        'github_repository_id',
        'branch',
        'auto_split',
        'split_tags',
        'auto_merge_back',
        'enabled',
    ];

    protected function casts(): array
    {
        return [
            'auto_split' => 'boolean',
            'split_tags' => 'boolean',
            'auto_merge_back' => 'boolean',
            'enabled' => 'boolean',
        ];
    }

    protected static function newFactory(): MonorepoFactory
    {
        return MonorepoFactory::new();
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function repository(): BelongsTo
    {
        return $this->belongsTo(GithubRepository::class, 'github_repository_id');
    }

    public function mappings(): HasMany
    {
        return $this->hasMany(Mapping::class);
    }
}
