<?php

namespace Modules\Skedulr\Models;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * ExternalCalendar Model
 *
 * @package Modules\Skedulr\Models
 * @description Represents an external iCal calendar subscription
 *
 * @property int $id
 * @property string $name
 * @property string $ical_url
 * @property string $color
 * @property int $user_id
 * @property string $sync_frequency
 * @property Carbon|null $last_synced_at
 * @property Carbon|null $next_sync_at
 * @property bool $is_active
 * @property string|null $last_sync_error
 * @property int $sync_failure_count
 * @property string|null $auth_username
 * @property string|null $auth_password
 * @property array|null $metadata
 * @property-read User $user
 * @property-read CalendarEvent[] $events
 */
class ExternalCalendar extends Model
{
    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'skedulr_external_calendars';

    /**
     * Sync frequency constants
     */
    public const SYNC_MANUAL = 'manual';
    public const SYNC_HOURLY = 'hourly';
    public const SYNC_DAILY = 'daily';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'ical_url',
        'color',
        'user_id',
        'sync_frequency',
        'last_synced_at',
        'next_sync_at',
        'is_active',
        'last_sync_error',
        'sync_failure_count',
        'auth_username',
        'auth_password',
        'metadata',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'last_synced_at' => 'datetime',
        'next_sync_at' => 'datetime',
        'is_active' => 'boolean',
        'sync_failure_count' => 'integer',
        'metadata' => 'array',
    ];

    /**
     * The attributes that should be hidden.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'auth_username',
        'auth_password',
    ];

    /**
     * Get the user who owns this calendar.
     *
     * @return BelongsTo<User, ExternalCalendar>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get events from this calendar.
     *
     * @return HasMany<CalendarEvent>
     */
    public function events(): HasMany
    {
        return $this->hasMany(CalendarEvent::class);
    }

    /**
     * Check if the calendar needs syncing.
     */
    public function needsSync(): bool
    {
        if (!$this->is_active || $this->sync_frequency === self::SYNC_MANUAL) {
            return false;
        }

        if (!$this->next_sync_at) {
            return true;
        }

        return $this->next_sync_at->isPast();
    }

    /**
     * Calculate next sync time based on frequency.
     */
    public function calculateNextSyncAt(): Carbon
    {
        return match ($this->sync_frequency) {
            self::SYNC_HOURLY => now()->addHour(),
            self::SYNC_DAILY => now()->addDay(),
            default => now()->addHour(),
        };
    }

    /**
     * Get available sync frequencies.
     *
     * @return array<string, string>
     */
    public static function getSyncFrequencies(): array
    {
        return [
            self::SYNC_MANUAL => 'Manual',
            self::SYNC_HOURLY => 'Hourly',
            self::SYNC_DAILY => 'Daily',
        ];
    }
}
