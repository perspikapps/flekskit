<?php

namespace Modules\Kontext\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Modules\Kontext\Database\Factories\RuntimeHostFactory;
use Modules\Kontext\Enums\DriverType;

/**
 * A place containers are scheduled on: a Docker daemon (unix socket or TCP+TLS)
 * or a Fly.io organisation. Managed by platform admins.
 *
 * `credentials` (encrypted) holds, per driver:
 *  - docker: `ca_cert`, `client_cert`, `client_key` (PEM) for TCP+TLS endpoints
 *  - fly: `api_token`, `org_slug`
 *
 * @property int $id
 * @property string $name
 * @property DriverType $driver
 * @property string|null $endpoint
 * @property array<string, mixed>|null $credentials
 * @property string|null $region
 * @property string|null $network
 * @property string|null $public_host
 * @property int $max_containers
 * @property bool $is_builder
 * @property bool $is_active
 * @property Carbon|null $last_seen_at
 * @property string|null $last_error
 */
class RuntimeHost extends Model
{
    use HasFactory;

    protected $table = 'kontext_runtime_hosts';

    protected $fillable = [
        'name',
        'driver',
        'endpoint',
        'credentials',
        'region',
        'network',
        'public_host',
        'max_containers',
        'is_builder',
        'is_active',
        'last_seen_at',
        'last_error',
    ];

    protected $hidden = ['credentials'];

    protected function casts(): array
    {
        return [
            'driver' => DriverType::class,
            'credentials' => 'encrypted:array',
            'max_containers' => 'integer',
            'is_builder' => 'boolean',
            'is_active' => 'boolean',
            'last_seen_at' => 'datetime',
        ];
    }

    protected static function newFactory(): RuntimeHostFactory
    {
        return RuntimeHostFactory::new();
    }

    public function deployments(): HasMany
    {
        return $this->hasMany(Deployment::class, 'host_id');
    }

    public function credential(string $key): ?string
    {
        return $this->credentials[$key] ?? null;
    }

    /**
     * Whether the Docker endpoint is a local unix socket.
     */
    public function usesUnixSocket(): bool
    {
        return $this->endpoint === null || str_starts_with($this->endpoint, 'unix://') || str_starts_with($this->endpoint, '/');
    }

    /**
     * Whether the Fly host routes traffic over Fly's private network (Flycast).
     */
    public function usesPrivateNetwork(): bool
    {
        return $this->driver === DriverType::Docker || $this->network === 'flycast';
    }
}
