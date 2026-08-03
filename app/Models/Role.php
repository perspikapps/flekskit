<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Jetstream\Jetstream;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * @property int $id
 * @property int|null $team_id
 * @property string $name
 * @property string $guard_name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Permission> $permissions
 * @property-read int|null $permissions_count
 * @property-read Team|null $team
 * @property-read Collection<int, User> $users
 * @property-read int|null $users_count
 *
 * @method static Builder<static>|Role newModelQuery()
 * @method static Builder<static>|Role newQuery()
 * @method static Builder<static>|Role permission($permissions, $without = false)
 * @method static Builder<static>|Role query()
 * @method static Builder<static>|Role whereCreatedAt($value)
 * @method static Builder<static>|Role whereGuardName($value)
 * @method static Builder<static>|Role whereId($value)
 * @method static Builder<static>|Role whereName($value)
 * @method static Builder<static>|Role whereTeamId($value)
 * @method static Builder<static>|Role whereUpdatedAt($value)
 * @method static Builder<static>|Role withoutPermission($permissions)
 *
 * @property string $description
 *
 * @method static Builder<static>|Role whereDescription($value)
 *
 * @mixin \Eloquent
 */
class Role extends SpatieRole
{
    /**
     * @return BelongsTo<Team, self>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Jetstream::teamModel());
    }

    /**
     * The `description` column is NOT NULL and, being a TEXT column, cannot
     * carry a database default. Roles are commonly created with just a name
     * (Shield, seeders, first-user registration), so mirror the backfill rule
     * of the migration and derive the description from the name.
     */
    protected static function booted(): void
    {
        static::creating(function (self $role): void {
            if (blank($role->description)) {
                $role->description = Str::ucfirst(Str::lower($role->name));
            }
        });
    }
}
