<?php

namespace Perspikapps\LaravelFlyio\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Perspikapps\LaravelFlyio\Client\FlyClient;
use Perspikapps\LaravelFlyio\Client\FlyCredentials;
use Perspikapps\LaravelFlyio\Database\Factories\FlyAccountFactory;

/**
 * A Fly.io organisation plus the API token used to manage it.
 *
 * The owner is polymorphic (a team, a user…); a null owner marks a platform
 * account shared by the application. The token is encrypted at rest and
 * hidden from serialisation.
 *
 * @property int $id
 * @property string|null $owner_type
 * @property int|null $owner_id
 * @property string $name
 * @property string $org_slug
 * @property string $api_token
 * @property string|null $region
 * @property string|null $network
 * @property bool $is_active
 * @property Carbon|null $last_checked_at
 * @property string|null $last_error
 * @property-read Model|null $owner
 */
class FlyAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'owner_type',
        'owner_id',
        'name',
        'org_slug',
        'api_token',
        'region',
        'network',
        'is_active',
        'last_checked_at',
        'last_error',
    ];

    protected $hidden = ['api_token'];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'owner_id' => 'integer',
            'api_token' => 'encrypted',
            'is_active' => 'boolean',
            'last_checked_at' => 'datetime',
        ];
    }

    public function getTable(): string
    {
        return config('flyio.table_names.accounts', 'flyio_accounts');
    }

    protected static function newFactory(): FlyAccountFactory
    {
        return FlyAccountFactory::new();
    }

    public function owner(): MorphTo
    {
        return $this->morphTo();
    }

    public function isPlatform(): bool
    {
        return $this->owner_type === null;
    }

    public function isPrivateNetwork(): bool
    {
        return $this->network === 'flycast';
    }

    public function isOwnedBy(Model $owner): bool
    {
        return $this->owner_type === $owner->getMorphClass() && $this->owner_id === (int) $owner->getKey();
    }

    /**
     * @param  Builder<FlyAccount>  $query
     */
    public function scopeOwnedBy(Builder $query, Model $owner): void
    {
        $query->where('owner_type', $owner->getMorphClass())->where('owner_id', $owner->getKey());
    }

    /**
     * @param  Builder<FlyAccount>  $query
     */
    public function scopePlatform(Builder $query): void
    {
        $query->whereNull('owner_type');
    }

    /**
     * Platform accounts plus the owner's own.
     *
     * @param  Builder<FlyAccount>  $query
     */
    public function scopeAvailableTo(Builder $query, Model $owner): void
    {
        $query->where(fn (Builder $query) => $query
            ->whereNull('owner_type')
            ->orWhere(fn (Builder $query) => $query->where('owner_type', $owner->getMorphClass())->where('owner_id', $owner->getKey())));
    }

    public function credentials(): FlyCredentials
    {
        return FlyCredentials::fromAccount($this);
    }

    public function client(): FlyClient
    {
        return new FlyClient($this->credentials());
    }
}
