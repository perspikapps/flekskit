<?php

namespace Modules\Kontext\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Kontext\Database\Factories\ServerSourceFactory;
use Modules\Kontext\Enums\BuildStrategy;
use Modules\Kontext\Enums\SourceType;
use Modules\Kontext\Enums\Transport;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;

/**
 * What a container server runs.
 *
 * - npm / pypi: `package` + `version` run through `npx` / `uvx` inside the
 *   Kontext runtime image, bridged from stdio to Streamable HTTP.
 * - github: `github_repository_id` + `ref`, built with `build_strategy`.
 *
 * @property int $id
 * @property int $server_id
 * @property SourceType $type
 * @property string|null $package
 * @property string|null $version
 * @property array<int, string>|null $args
 * @property int|null $github_repository_id
 * @property string|null $ref
 * @property BuildStrategy|null $build_strategy
 * @property string|null $dockerfile_path
 * @property string|null $command
 * @property Transport $transport
 * @property int|null $container_port
 * @property bool $auto_deploy_on_release
 * @property bool $always_on
 * @property string $size
 * @property int|null $preferred_host_id
 * @property string|null $region
 * @property-read McpServer $server
 * @property-read GithubRepository|null $githubRepository
 */
class ServerSource extends Model
{
    use HasFactory;

    protected $table = 'kontext_server_sources';

    protected $fillable = [
        'server_id',
        'type',
        'package',
        'version',
        'args',
        'github_repository_id',
        'ref',
        'build_strategy',
        'dockerfile_path',
        'command',
        'transport',
        'container_port',
        'auto_deploy_on_release',
        'always_on',
        'size',
        'preferred_host_id',
        'region',
    ];

    protected function casts(): array
    {
        return [
            'type' => SourceType::class,
            'args' => 'array',
            'build_strategy' => BuildStrategy::class,
            'transport' => Transport::class,
            'container_port' => 'integer',
            'auto_deploy_on_release' => 'boolean',
            'always_on' => 'boolean',
        ];
    }

    protected static function newFactory(): ServerSourceFactory
    {
        return ServerSourceFactory::new();
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(McpServer::class, 'server_id');
    }

    public function githubRepository(): BelongsTo
    {
        return $this->belongsTo(GithubRepository::class, 'github_repository_id');
    }

    public function preferredHost(): BelongsTo
    {
        return $this->belongsTo(RuntimeHost::class, 'preferred_host_id');
    }

    /**
     * Whether the process in the container is wrapped by the Kontext bridge
     * (which enforces the upstream token), rather than serving HTTP itself.
     */
    public function usesBridge(): bool
    {
        return $this->type !== SourceType::GitHub
            || $this->build_strategy !== BuildStrategy::Dockerfile
            || $this->transport === Transport::Stdio;
    }
}
