<?php

namespace Modules\Skedulr\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * InvitationLog Model
 *
 * @package Modules\Skedulr\Models
 * @description Represents a log entry for calendar invitation processing
 *
 * @property int $id
 * @property string $uid
 * @property string $summary
 * @property string|null $description
 * @property Carbon $event_start
 * @property Carbon $event_end
 * @property string $from_email
 * @property string $to_email
 * @property string|null $raw_ical
 * @property string $decision
 * @property string|null $decision_reason
 * @property array|null $conflicts
 * @property bool $response_sent
 * @property Carbon|null $response_sent_at
 * @property string|null $response_error
 * @property int|null $calendar_event_id
 * @property-read CalendarEvent|null $calendarEvent
 */
class InvitationLog extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'skedulr_invitation_logs';

    /**
     * Decision constants
     */
    public const DECISION_ACCEPTED = 'accepted';
    public const DECISION_DECLINED = 'declined';
    public const DECISION_ERROR = 'error';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'uid',
        'summary',
        'description',
        'event_start',
        'event_end',
        'from_email',
        'to_email',
        'raw_ical',
        'decision',
        'decision_reason',
        'conflicts',
        'response_sent',
        'response_sent_at',
        'response_error',
        'calendar_event_id',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'event_start' => 'datetime',
        'event_end' => 'datetime',
        'response_sent_at' => 'datetime',
        'conflicts' => 'array',
        'response_sent' => 'boolean',
    ];

    /**
     * Get the calendar event created from this invitation (if accepted).
     *
     * @return BelongsTo<CalendarEvent, InvitationLog>
     */
    public function calendarEvent(): BelongsTo
    {
        return $this->belongsTo(CalendarEvent::class);
    }

    /**
     * Check if the invitation was accepted.
     */
    public function wasAccepted(): bool
    {
        return $this->decision === self::DECISION_ACCEPTED;
    }

    /**
     * Check if the invitation was declined.
     */
    public function wasDeclined(): bool
    {
        return $this->decision === self::DECISION_DECLINED;
    }

    /**
     * Check if there was an error processing the invitation.
     */
    public function hasError(): bool
    {
        return $this->decision === self::DECISION_ERROR;
    }

    /**
     * Get available decision types.
     *
     * @return array<string, string>
     */
    public static function getDecisions(): array
    {
        return [
            self::DECISION_ACCEPTED => 'Accepted',
            self::DECISION_DECLINED => 'Declined',
            self::DECISION_ERROR => 'Error',
        ];
    }
}
