<?php

namespace Modules\KlickSplit\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\KlickSplit\Database\Factories\MappingFactory;
use Modules\KlickSplit\Enums\Direction;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;

/**
 * A monorepo sub-directory mapped to its own target repository.
 *
 * @property int $id
 * @property int $monorepo_id
 * @property string $path
 * @property int $target_repository_id
 * @property string $target_branch
 * @property Direction $direction
 * @property array<int, string>|null $exclude_paths
 * @property string|null $last_split_sha
 * @property string|null $last_merged_sha
 * @property bool $enabled
 * @property-read Monorepo $monorepo
 * @property-read GithubRepository $targetRepository
 */
class Mapping extends Model
{
    /** @use HasFactory<MappingFactory> */
    use HasFactory;

    protected $table = 'klicksplit_mappings';

    protected $fillable = [
        'monorepo_id',
        'path',
        'target_repository_id',
        'target_branch',
        'direction',
        'exclude_paths',
        'last_split_sha',
        'last_merged_sha',
        'enabled',
    ];

    protected function casts(): array
    {
        return [
            'direction' => Direction::class,
            'exclude_paths' => 'array',
            'enabled' => 'boolean',
        ];
    }

    protected static function newFactory(): MappingFactory
    {
        return MappingFactory::new();
    }

    public function monorepo(): BelongsTo
    {
        return $this->belongsTo(Monorepo::class);
    }

    public function targetRepository(): BelongsTo
    {
        return $this->belongsTo(GithubRepository::class, 'target_repository_id');
    }

    public function syncRuns(): HasMany
    {
        return $this->hasMany(SyncRun::class);
    }

    /**
     * Whether a monorepo-relative file path lives inside this mapping.
     */
    public function covers(string $file): bool
    {
        return str_starts_with($file, rtrim($this->path, '/').'/');
    }
}
