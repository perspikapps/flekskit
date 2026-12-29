<?php

/**
 * GithubTarget model
 *
 * @description Represents a GitHub user or organisation that has authorised the
 *              GitHub App via OAuth. Created during the OAuth callback (not during
 *              an installation webhook). Linked to a GitHub App via `app_id`.
 *
 *              `id` is the GitHub numeric target ID (non-auto-increment) found in
 *              the `X-Github-Hook-Installation-Target-Id` webhook header and in the
 *              GitHub user/org API response. This allows direct FK joins from
 *              `github_installations.target_id`.
 *
 *              After creation, a RefreshTargetInstallations action is dispatched
 *              automatically to pull any existing installations from the GitHub API.
 */

namespace Perspikapps\LaravelGithubApp\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\Log;
use Perspikapps\LaravelGithubApp\Events\GithubTargetUpdatedEvent;
use Perspikapps\LaravelGithubApp\GithubApp as GithubAppManager;

class GithubTarget extends Model
{
    /**
     * The primary key is the GitHub numeric target ID (user or org).
     * Not auto-incrementing — GitHub assigns this value.
     *
     * @var string
     */
    protected $primaryKey = 'id';

    /**
     * GitHub assigns the target ID; it is not auto-incremented by the DB.
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * @var string
     */
    protected $keyType = 'integer';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'id',
        'app_id',
        'owner_id',
        'tenant_type',
        'tenant_id',
        'github_target_type',
        'github_target_login',
        'access_token',
        'refresh_token',
        'token_expires_at',
        'metadata',
    ];

    /**
     * The attributes kept out of arrays and JSON.
     *
     * @var array<string>
     */
    protected $hidden = ['access_token', 'refresh_token'];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'app_id' => 'integer',
            'owner_id' => 'integer',
            'tenant_id' => 'integer',
            'metadata' => 'array',
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'token_expires_at' => 'datetime',
        ];
    }

    /**
     * Get the table associated with the model.
     */
    public function getTable(): string
    {
        return config('github-app.table_names.targets', 'github_targets');
    }

    /**
     * Boot the model.
     *
     * After a GithubTarget is created (OAuth authorisation completed), automatically
     * trigger a refresh of existing GitHub App installations for this target so that
     * any pre-existing installations are immediately visible.
     */
    protected static function booted(): void
    {
        static::created(function (self $target) {
            try {
                GithubTargetUpdatedEvent::dispatch($target);
            } catch (\Throwable $e) {
                // Non-fatal: the refresh will succeed later via a manual action or webhook.
                Log::warning('GithubTargetUpdatedEvent failed after target creation', [
                    'target_id' => $target->id,
                    'error' => $e->getMessage(),
                ]);
            }
        });
    }

    /**
     * Boot the model.
     *
     * @return void
     */
    public static function boot()
    {
        parent::boot();

        // Register model event listeners for saving
        static::saving(
            function (self $model) {}
        );

        // Register model event listeners for deleting
        static::deleting(
            function (self $model) {
                $model->installations()->delete();
            }
        );
    }

    /**
     * Get the GitHub App that this target authorised.
     */
    public function app(): BelongsTo
    {
        return $this->belongsTo(GithubApp::class, 'app_id');
    }

    /**
     * Get the local user that performed the OAuth authorisation for this target.
     * Used to resolve visibility through the user → tenant relations.
     */
    public function owner(): BelongsTo
    {
        $userModel = config('auth.providers.users.model', User::class);

        return $this->belongsTo($userModel, 'owner_id');
    }

    /**
     * Scope to targets that are visible for the given tenant.
     *
     * The tenant must be allowed to use the linked GithubApp (`GithubApp::visibleForTenant()`), the
     * target must have been connected in that tenant, and its owner must still belong to it
     * through one of the relations named in `config('github-app.tenant_relation')`.
     *
     * Only the signed-in owner sees a target connected in a personal tenant (Jetstream's
     * `personal_team`, even when others are invited to it) or with no recorded tenant.
     *
     * When teams are off (see `GithubApp::tenantModel()`), everyone sees their own targets only.
     *
     * @param  Model|null  $tenant  Any tenant model instance (polymorphic via getMorphClass); null shows nothing while teams are on.
     */
    public function scopeVisibleForTenant(Builder $query, ?Model $tenant): Builder
    {
        $viewerId = auth()->id();

        if (! GithubAppManager::tenantModel()) {
            return $query->whereNotNull('owner_id')->where('owner_id', $viewerId);
        }

        if (! $tenant) {
            return $query->whereRaw('1 = 0');
        }

        $morphClass = $tenant->getMorphClass();
        $tenantKey = $tenant->getKey();
        $isPersonal = (bool) ($tenant->getAttributes()['personal_team'] ?? false);
        $tenantRelations = (array) config('github-app.tenant_relation', ['teams', 'ownedTeams']);

        return $query
            ->where(fn (Builder $q) => $q
                ->where(fn (Builder $connected) => $connected
                    ->where('tenant_type', $morphClass)
                    ->where('tenant_id', $tenantKey)
                    ->when($isPersonal, fn (Builder $own) => $own->whereNotNull('owner_id')->where('owner_id', $viewerId)))
                ->orWhere(fn (Builder $unplaced) => $unplaced
                    ->whereNull('tenant_id')
                    ->whereNotNull('owner_id')
                    ->where('owner_id', $viewerId)))
            ->whereHas('app', fn (Builder $app) => $app->visibleForTenant($tenant))
            ->whereHas('owner', function (Builder $ownerQ) use ($tenantRelations, $tenant) {
                $ownerQ->where(function (Builder $q) use ($tenantRelations, $tenant) {
                    foreach ($tenantRelations as $relation) {
                        // Qualified with the tenant's own table: an unqualified key column
                        // is ambiguous once whereHas joins in a pivot table (e.g. team_user)
                        // that also has its own `id` column.
                        $q->orWhereHas($relation, fn (Builder $teamQ) => $teamQ
                            ->where($tenant->getTable().'.'.$tenant->getKeyName(), $tenant->getKey()));
                    }
                });
            });
    }

    /**
     * The organisations this account brought: same app, same owner, same tenant.
     *
     * @return Builder<self>
     */
    public function organizations(): Builder
    {
        return static::query()
            ->where('github_target_type', 'organization')
            ->where($this->only(['app_id', 'owner_id', 'tenant_type', 'tenant_id']));
    }

    /**
     * Get the installations associated with this target.
     * Joins via github_installations.target_id = github_targets.id
     */
    public function installations(): HasMany
    {
        return $this->hasMany(GithubAppInstallation::class, 'target_id', 'id');
    }

    /**
     * Get the repositories accessible through this target's installations.
     * Joins via github_installations.target_id = github_targets.id
     */
    public function repositories(): HasManyThrough
    {
        return $this->hasManyThrough(
            GithubRepository::class,
            GithubAppInstallation::class,
            'target_id',       // Foreign key on installations table
            'installation_id', // Foreign key on repositories table
            'id',              // Local key on targets table
            'id'               // Local key on installations table
        );
    }
}
