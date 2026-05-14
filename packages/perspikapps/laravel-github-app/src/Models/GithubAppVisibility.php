<?php

/**
 * GithubAppVisibility model
 *
 * @description Tracks per-tenant opt-in visibility for a GitHub App.
 *              No record means the app is hidden for that tenant (opt-in default).
 *              A record with `enabled = false` keeps an audit trail of a previously
 *              enabled app that was explicitly disabled.
 *
 *              The `tenant` relation is polymorphic so there is no hardcoded reference
 *              to any application model (e.g. App\Models\Team).
 */

namespace Perspikapps\LaravelGithubApp\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class GithubAppVisibility extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'github_app_id',
        'tenant_type',
        'tenant_id',
        'enabled',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'github_app_id' => 'integer',
            'tenant_id' => 'integer',
            'enabled' => 'boolean',
        ];
    }

    /**
     * Get the table associated with the model.
     */
    public function getTable(): string
    {
        return config('github-app.table_names.visibility_records', 'github_app_visibilities');
    }

    /**
     * Get the GitHub App that this visibility record belongs to.
     */
    public function githubApp(): BelongsTo
    {
        return $this->belongsTo(GithubApp::class, 'github_app_id');
    }

    /**
     * Get the polymorphic tenant (e.g. Team) this record is scoped to.
     */
    public function tenant(): MorphTo
    {
        return $this->morphTo('tenant');
    }

    /**
     * Get the
     */
}
