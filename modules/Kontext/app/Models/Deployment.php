<?php

namespace Modules\Kontext\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\Kontext\Database\Factories\DeploymentFactory;
use Modules\Kontext\Enums\DeploymentStatus;
use Modules\Kontext\Enums\TriggeredBy;

/**
 * One build + run of a container server on a runtime host. Exactly one
 * deployment per server is `is_current`: the one the gateway proxies to.
 *
 * @property int $id
 * @property int $server_id
 * @property int|null $host_id
 * @property int|null $user_id
 * @property array<string, mixed>|null $source_snapshot
 * @property string|null $image_ref
 * @property DeploymentStatus $status
 * @property string|null $external_id
 * @property string|null $fly_app
 * @property string|null $internal_url
 * @property string|null $upstream_token
 * @property string|null $build_log
 * @property string|null $error
 * @property TriggeredBy $triggered_by
 * @property string|null $release_tag
 * @property int $restart_count
 * @property bool $is_current
 * @property Carbon|null $started_at
 * @property Carbon|null $finished_at
 * @property-read McpServer $server
 * @property-read RuntimeHost|null $host
 */
class Deployment extends Model
{
    use HasFactory;

    protected $table = 'kontext_deployments';

    protected $fillable = [
        'server_id',
        'host_id',
        'user_id',
        'source_snapshot',
        'image_ref',
        'status',
        'external_id',
        'fly_app',
        'internal_url',
        'upstream_token',
        'build_log',
        'error',
        'triggered_by',
        'release_tag',
        'restart_count',
        'is_current',
        'started_at',
        'finished_at',
    ];

    protected $hidden = ['upstream_token'];

    protected function casts(): array
    {
        return [
            'source_snapshot' => 'array',
            'status' => DeploymentStatus::class,
            'upstream_token' => 'encrypted',
            'triggered_by' => TriggeredBy::class,
            'restart_count' => 'integer',
            'is_current' => 'boolean',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    protected static function newFactory(): DeploymentFactory
    {
        return DeploymentFactory::new();
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(McpServer::class, 'server_id');
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(RuntimeHost::class, 'host_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Append a line to the build log, redacting any known secret values.
     *
     * @param  array<int, string>  $secrets
     */
    public function appendLog(string $line, array $secrets = []): void
    {
        foreach (array_filter($secrets) as $secret) {
            $line = str_replace($secret, '********', $line);
        }

        $this->build_log = ltrim(($this->build_log ?? '')."\n".rtrim($line));
        $this->save();
    }

    public function transitionTo(DeploymentStatus $status, ?string $error = null): void
    {
        $this->status = $status;

        if ($error !== null) {
            $this->error = $error;
        }

        if (in_array($status, [DeploymentStatus::Healthy, DeploymentStatus::Failed], true) && $this->finished_at === null) {
            $this->finished_at = now();
        }

        $this->save();
    }
}
