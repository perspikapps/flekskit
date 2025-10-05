<?php

namespace Modules\Skedulr\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * CalendarEvent Model
 *
 * @package Modules\Skedulr\Models
 * @description Represents an event from an external calendar
 *
 * @property int $id
 * @property int $external_calendar_id
 * @property string $uid
 * @property string $summary
 * @property string|null $description
 * @property string|null $location
 * @property Carbon $start_date
 * @property Carbon $end_date
 * @property bool $all_day
 * @property string|null $timezone
 * @property string|null $recurrence_rule
 * @property Carbon|null $recurrence_end
 * @property array|null $organizer
 * @property array|null $attendees
 * @property string $status
 * @property int $sequence
 * @property array|null $metadata
 * @property-read ExternalCalendar $externalCalendar
 */
class CalendarEvent extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'skedulr_calendar_events';

    /**
     * Status constants
     */
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_TENTATIVE = 'tentative';
    public const STATUS_CANCELLED = 'cancelled';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'external_calendar_id',
        'uid',
        'summary',
        'description',
        'location',
        'start_date',
        'end_date',
        'all_day',
        'timezone',
        'recurrence_rule',
        'recurrence_end',
        'organizer',
        'attendees',
        'status',
        'sequence',
        'metadata',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'recurrence_end' => 'datetime',
        'all_day' => 'boolean',
        'organizer' => 'array',
        'attendees' => 'array',
        'metadata' => 'array',
        'sequence' => 'integer',
    ];

    /**
     * Get the external calendar this event belongs to.
     *
     * @return BelongsTo<ExternalCalendar, CalendarEvent>
     */
    public function externalCalendar(): BelongsTo
    {
        return $this->belongsTo(ExternalCalendar::class);
    }

    /**
     * Check if event overlaps with a given time period.
     */
    public function overlapsWith(Carbon $startDate, Carbon $endDate): bool
    {
        return $this->start_date->lt($endDate) && $this->end_date->gt($startDate);
    }

    /**
     * Check if the event is cancelled.
     */
    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    /**
     * Get the event duration in minutes.
     */
    public function getDurationMinutes(): int
    {
        return $this->start_date->diffInMinutes($this->end_date);
    }

    /**
     * Get available statuses.
     *
     * @return array<string, string>
     */
    public static function getStatuses(): array
    {
        return [
            self::STATUS_CONFIRMED => 'Confirmed',
            self::STATUS_TENTATIVE => 'Tentative',
            self::STATUS_CANCELLED => 'Cancelled',
        ];
    }
}
