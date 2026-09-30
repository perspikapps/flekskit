<?php

namespace Perspikapps\KlickNative\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Foundation\Auth\Access\Authorizable;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;
use Perspikapps\KlickNative\Database\Factories\NativeDeviceFactory;
use Perspikapps\KlickNative\Enums\IntegrityStatus;
use Perspikapps\KlickNative\Enums\Platform;
use Perspikapps\KlickNative\Enums\RevocationReason;

/**
 * A phone paired with the server. It — not the user — owns the device's
 * Sanctum tokens, so a device can be revoked without touching the account
 * and a driver without an email can still hold a token.
 *
 * @property int $id
 * @property string $uuid
 * @property int|null $team_id
 * @property string $subject_type
 * @property int $subject_id
 * @property list<string>|null $abilities
 * @property Platform $platform
 * @property string|null $os_version
 * @property string|null $app_version
 * @property string|null $model
 * @property string|null $name
 * @property string|null $locale
 * @property string $secret
 * @property string|null $refresh_token_hash
 * @property string|null $previous_refresh_token_hash
 * @property string|null $refresh_family
 * @property Carbon|null $refresh_expires_at
 * @property string|null $push_token
 * @property IntegrityStatus $integrity_status
 * @property Carbon|null $last_seen_at
 * @property string|null $last_ip
 * @property Carbon|null $revoked_at
 * @property RevocationReason|null $revoked_reason
 * @property array<string, mixed>|null $meta
 * @property-read Model $subject
 */
class NativeDevice extends Model implements AuthenticatableContract, AuthorizableContract
{
    use Authenticatable, Authorizable, HasApiTokens, HasFactory;

    protected $table = 'klick_native_devices';

    protected $fillable = [
        'uuid', 'team_id', 'subject_type', 'subject_id', 'abilities', 'platform', 'os_version', 'app_version',
        'model', 'name', 'locale', 'secret', 'refresh_token_hash', 'previous_refresh_token_hash', 'refresh_family',
        'refresh_expires_at', 'push_token', 'integrity_status', 'last_seen_at', 'last_ip', 'revoked_at',
        'revoked_reason', 'meta',
    ];

    protected $hidden = ['secret', 'refresh_token_hash', 'previous_refresh_token_hash', 'push_token'];

    protected function casts(): array
    {
        return [
            'abilities' => 'array',
            'platform' => Platform::class,
            'secret' => 'encrypted',
            'push_token' => 'encrypted',
            'integrity_status' => IntegrityStatus::class,
            'refresh_expires_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'revoked_at' => 'datetime',
            'revoked_reason' => RevocationReason::class,
            'meta' => 'array',
        ];
    }

    protected static function newFactory(): NativeDeviceFactory
    {
        return NativeDeviceFactory::new();
    }

    /**
     * The user or module profile this device acts for.
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    /**
     * @param  Builder<static>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('revoked_at');
    }

    /**
     * @param  Builder<static>  $query
     */
    public function scopeForSubject(Builder $query, Model $subject): void
    {
        $query->where('subject_type', $subject->getMorphClass())->where('subject_id', $subject->getKey());
    }

    /**
     * Devices have no password; Sanctum tokens are their only credential.
     */
    public function getAuthPasswordName(): string
    {
        return 'secret';
    }

    public function getRememberTokenName(): ?string
    {
        return null;
    }
}
