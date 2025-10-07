<?php

namespace Modules\Reflekt\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\User;

/**
 * Session Model
 *
 * @package Modules\Reflekt\Models
 * @description Represents an exploration session in Reflekt
 * 
 * @property int $id
 * @property string $session_identifier
 * @property string $root_objective
 * @property string $status
 * @property \Carbon\Carbon|null $committed_at
 * @property \Carbon\Carbon|null $expires_at
 * @property int|null $user_id
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class Session extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'reflekt_sessions';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'session_identifier',
        'root_objective',
        'status',
        'committed_at',
        'expires_at',
        'user_id',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'committed_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    /**
     * Get the user who owns this session.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get all tasks in this session.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * Get all hierarchy links created in this session.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function hierarchyLinks(): HasMany
    {
        return $this->hasMany(HierarchyLink::class);
    }

    /**
     * Check if the session is expired.
     *
     * @return bool
     */
    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    /**
     * Check if the session is active.
     *
     * @return bool
     */
    public function isActive(): bool
    {
        return $this->status === 'active' && !$this->isExpired();
    }
}
