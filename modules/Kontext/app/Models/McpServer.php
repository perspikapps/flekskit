<?php

namespace Modules\Kontext\Models;

use App\Models\Team;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\Kontext\Database\Factories\McpServerFactory;
use Modules\Kontext\Enums\AuthMode;
use Modules\Kontext\Enums\DeploymentStatus;
use Modules\Kontext\Enums\Runtime;
use Modules\Kontext\Enums\Visibility;

/**
 * A hosted MCP server, reachable at /mcp/{slug}.
 *
 * Built-in servers are answered by the Kontext gateway from the tools,
 * resources and prompts stored against them; container servers are proxied
 * to their current healthy deployment.
 *
 * @property int $id
 * @property int $team_id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string|null $instructions
 * @property string $version
 * @property Visibility $visibility
 * @property AuthMode $auth_mode
 * @property Runtime $runtime
 * @property int|null $rate_limit_per_minute
 * @property bool $is_active
 * @property-read Team $team
 * @property-read ServerSource|null $source
 * @property-read Deployment|null $currentDeployment
 */
class McpServer extends Model
{
    use HasFactory;

    protected $table = 'kontext_servers';

    protected $fillable = [
        'team_id',
        'name',
        'slug',
        'description',
        'instructions',
        'version',
        'visibility',
        'auth_mode',
        'runtime',
        'rate_limit_per_minute',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'visibility' => Visibility::class,
            'auth_mode' => AuthMode::class,
            'runtime' => Runtime::class,
            'rate_limit_per_minute' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): McpServerFactory
    {
        return McpServerFactory::new();
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function tools(): HasMany
    {
        return $this->hasMany(Tool::class, 'server_id');
    }

    public function resources(): HasMany
    {
        return $this->hasMany(McpResource::class, 'server_id');
    }

    public function prompts(): HasMany
    {
        return $this->hasMany(Prompt::class, 'server_id');
    }

    public function apiKeys(): HasMany
    {
        return $this->hasMany(ApiKey::class, 'server_id');
    }

    public function requestLogs(): HasMany
    {
        return $this->hasMany(RequestLog::class, 'server_id');
    }

    public function source(): HasOne
    {
        return $this->hasOne(ServerSource::class, 'server_id');
    }

    public function envVars(): HasMany
    {
        return $this->hasMany(ServerEnv::class, 'server_id');
    }

    public function deployments(): HasMany
    {
        return $this->hasMany(Deployment::class, 'server_id');
    }

    public function currentDeployment(): HasOne
    {
        return $this->hasOne(Deployment::class, 'server_id')->where('is_current', true);
    }

    /**
     * Servers listed in the public catalog.
     *
     * @param  Builder<McpServer>  $query
     */
    public function scopePubliclyListed(Builder $query): void
    {
        $query->where('visibility', Visibility::Public)->where('is_active', true);
    }

    public function isContainer(): bool
    {
        return $this->runtime === Runtime::Container;
    }

    /**
     * The current deployment when it is able to serve traffic.
     */
    public function servingDeployment(): ?Deployment
    {
        $deployment = $this->currentDeployment;

        return $deployment && $deployment->status === DeploymentStatus::Healthy ? $deployment : null;
    }

    /**
     * Absolute URL of the MCP endpoint.
     */
    public function endpointUrl(): string
    {
        return route('kontext.mcp', $this);
    }
}
