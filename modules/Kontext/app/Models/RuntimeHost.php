<?php

namespace Modules\Kontext\Models;

use App\Models\Team;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Modules\Kontext\Database\Factories\RuntimeHostFactory;
use Modules\Kontext\Enums\DriverType;
use Perspikapps\LaravelFlyio\Models\FlyAccount;

/**
 * A place containers are scheduled on: a Docker daemon (unix socket or TCP+TLS)
 * or a Fly.io organisation. Platform hosts (`team_id` null) are managed by
 * admins; team hosts are a team's own Fly.io account (bring your own).
 *
 * `credentials` (encrypted) holds, per driver:
 *  - docker: `ca_cert`, `client_cert`, `client_key` (PEM) for TCP+TLS endpoints
 *  - fly: none; credentials live on the linked laravel-flyio FlyAccount
 *
 * @property int $id
 * @property int|null $team_id
 * @property int|null $fly_account_id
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
        'team_id',
        'fly_account_id',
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
            'team_id' => 'integer',
            'fly_account_id' => 'integer',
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

    /**
     * Fly.io account (laravel-flyio) holding the credentials of a `fly` host.
     */
    public function flyAccount(): BelongsTo
    {
        return $this->belongsTo(FlyAccount::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Hosts a team may deploy to: platform hosts and its own.
     *
     * @param  Builder<RuntimeHost>  $query
     */
    public function scopeAvailableTo(Builder $query, int $teamId): void
    {
        $query->where(fn (Builder $query) => $query->whereNull('team_id')->orWhere('team_id', $teamId));
    }

    public function isAvailableTo(int $teamId): bool
    {
        return $this->team_id === null || $this->team_id === $teamId;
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
