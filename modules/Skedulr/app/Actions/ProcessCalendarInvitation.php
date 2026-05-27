<?php

namespace Modules\Skedulr\Actions;

use App\Models\User;
use Carbon\Carbon;
use Modules\Skedulr\Models\CalendarEvent;
use Modules\Skedulr\Models\ExternalCalendar;
use Modules\Skedulr\Models\InvitationLog;
use Modules\Skedulr\Models\Task;
use Sabre\VObject\Component\VCalendar;
use Sabre\VObject\Component\VEvent;
use Sabre\VObject\Reader;

/**
 * Action for processing calendar invitations
 *
 * @description Processes incoming calendar invitations and determines accept/decline decision
 */
class ProcessCalendarInvitation
{
    protected DetectSchedulingConflicts $conflictDetector;

    public function __construct()
    {
        $this->conflictDetector = new DetectSchedulingConflicts;
    }

    /**
     * Process a calendar invitation.
     *
     * @param  array  $parameters  Parameters containing raw_ical, from_email, to_email
     * @return array Processing result with decision
     *
     * @throws \Exception If processing fails
     */
    public function handle(array $parameters = []): array
    {
        if (! isset($parameters['raw_ical']) || ! isset($parameters['from_email']) || ! isset($parameters['to_email'])) {
            throw new \Exception('ProcessCalendarInvitation.handle: raw_ical, from_email, and to_email are required');
        }

        $rawIcal = $parameters['raw_ical'];
        $fromEmail = $parameters['from_email'];
        $toEmail = $parameters['to_email'];

        try {
            // Parse iCal invitation
            $vcalendar = Reader::read($rawIcal);
            $vevent = $vcalendar->VEVENT;

            if (! $vevent) {
                throw new \Exception('No VEVENT found in invitation');
            }

            // Extract event details
            $eventDetails = $this->extractEventDetails($vcalendar, $vevent, $fromEmail);

            if ($this->isReply($eventDetails)) {
                return $this->handleReply($eventDetails, $fromEmail);
            }

            // Check for conflicts
            $conflictResult = $this->conflictDetector->handle([
                'start_date' => $eventDetails['start_date'],
                'end_date' => $eventDetails['end_date'],
                'user_id' => $parameters['user_id'] ?? null,
            ]);

            // Determine decision
            $decision = $conflictResult['has_conflicts']
                ? InvitationLog::DECISION_DECLINED
                : InvitationLog::DECISION_ACCEPTED;

            $decisionReason = $this->buildDecisionReason($conflictResult);

            // Create invitation log
            $invitationLog = InvitationLog::create([
                'uid' => $eventDetails['uid'],
                'summary' => $eventDetails['summary'],
                'description' => $eventDetails['description'],
                'event_start' => $eventDetails['start_date'],
                'event_end' => $eventDetails['end_date'],
                'from_email' => $fromEmail,
                'to_email' => $toEmail,
                'raw_ical' => $rawIcal,
                'decision' => $decision,
                'decision_reason' => $decisionReason,
                'conflicts' => $conflictResult['conflicts'] ?? null,
                'response_sent' => false,
            ]);

            // If accepted, create calendar event
            $calendarEvent = null;
            if ($decision === InvitationLog::DECISION_ACCEPTED) {
                $calendarEvent = $this->createCalendarEvent(
                    $eventDetails,
                    $toEmail,
                    $parameters['user_id'] ?? null,
                );
                $invitationLog->update(['calendar_event_id' => $calendarEvent->id]);
            }

            return [
                'success' => true,
                'invitation_log_id' => $invitationLog->id,
                'decision' => $decision,
                'decision_reason' => $decisionReason,
                'has_conflicts' => $conflictResult['has_conflicts'],
                'conflict_count' => $conflictResult['total_conflicts'] ?? 0,
                'calendar_event_id' => $calendarEvent?->id,
                'event_details' => $eventDetails,
                'should_send_response' => true,
            ];

        } catch (\Exception $e) {
            // Log error
            $invitationLog = InvitationLog::create([
                'uid' => 'error-'.time(),
                'summary' => 'Error processing invitation',
                'description' => $e->getMessage(),
                'event_start' => now(),
                'event_end' => now(),
                'from_email' => $fromEmail,
                'to_email' => $toEmail,
                'raw_ical' => $rawIcal,
                'decision' => InvitationLog::DECISION_ERROR,
                'decision_reason' => "Processing error: {$e->getMessage()}",
                'conflicts' => null,
                'response_sent' => false,
            ]);

            throw new \Exception("ProcessCalendarInvitation.handle: {$e->getMessage()}");
        }
    }

    /**
     * Extract event details from VEVENT.
     *
     * @param  VCalendar  $vcalendar  Calendar component
     * @param  VEvent  $vevent  Event component
     * @param  string  $fromEmail  Mail sender
     * @return array Event details
     */
    protected function extractEventDetails($vcalendar, $vevent, string $fromEmail): array
    {
        $dtstart = $vevent->DTSTART;
        $dtend = $vevent->DTEND ?? $vevent->DTSTART;
        $attendees = $this->extractAttendees($vevent);

        return [
            'uid' => (string) $vevent->UID,
            'summary' => isset($vevent->SUMMARY) ? (string) $vevent->SUMMARY : 'Untitled Event',
            'description' => isset($vevent->DESCRIPTION) ? (string) $vevent->DESCRIPTION : null,
            'location' => isset($vevent->LOCATION) ? (string) $vevent->LOCATION : null,
            'start_date' => Carbon::parse($dtstart->getDateTime()),
            'end_date' => Carbon::parse($dtend->getDateTime()),
            'all_day' => ! $dtstart->hasTime(),
            'method' => strtoupper((string) ($vcalendar->METHOD ?? 'REQUEST')),
            'organizer' => isset($vevent->ORGANIZER) ? [
                'email' => str_replace('mailto:', '', (string) $vevent->ORGANIZER),
                'name' => isset($vevent->ORGANIZER['CN']) ? (string) $vevent->ORGANIZER['CN'] : null,
            ] : null,
            'attendees' => $attendees,
            'response_status' => $this->detectResponseStatus($attendees, $fromEmail),
        ];
    }

    /**
     * Extract attendee details from the VEVENT.
     *
     * @return array<int, array<string, string|null>>
     */
    protected function extractAttendees($vevent): array
    {
        $attendees = [];

        foreach ($vevent->select('ATTENDEE') as $attendee) {
            $attendees[] = [
                'email' => strtolower(str_replace('mailto:', '', (string) $attendee)),
                'name' => isset($attendee['CN']) ? (string) $attendee['CN'] : null,
                'partstat' => isset($attendee['PARTSTAT']) ? strtoupper((string) $attendee['PARTSTAT']) : null,
                'role' => isset($attendee['ROLE']) ? (string) $attendee['ROLE'] : null,
            ];
        }

        return $attendees;
    }

    /**
     * Detect participant response status from attendee metadata.
     */
    protected function detectResponseStatus(array $attendees, string $fromEmail): ?string
    {
        $normalizedEmail = strtolower(trim($fromEmail));

        foreach ($attendees as $attendee) {
            if (($attendee['email'] ?? null) !== $normalizedEmail) {
                continue;
            }

            return match ($attendee['partstat'] ?? null) {
                'ACCEPTED' => Task::STATUS_ACCEPTED,
                'DECLINED' => Task::STATUS_REFUSED,
                default => null,
            };
        }

        foreach ($attendees as $attendee) {
            $status = match ($attendee['partstat'] ?? null) {
                'ACCEPTED' => Task::STATUS_ACCEPTED,
                'DECLINED' => Task::STATUS_REFUSED,
                default => null,
            };

            if ($status !== null) {
                return $status;
            }
        }

        return null;
    }

    /**
     * Determine whether the message is a reply event.
     */
    protected function isReply(array $eventDetails): bool
    {
        return $eventDetails['method'] === 'REPLY' && $eventDetails['response_status'] !== null;
    }

    /**
     * Track an accepted or refused mailbox reply against a task.
     */
    protected function handleReply(array $eventDetails, string $fromEmail): array
    {
        $task = $this->findTaskByUid($eventDetails['uid']);

        if (! $task) {
            throw new \Exception("No task found for mailbox reply UID [{$eventDetails['uid']}]");
        }

        $previousStatus = $task->status;
        $task->recordParticipantResponse($fromEmail, $eventDetails['response_status'], [
            'method' => $eventDetails['method'],
            'summary' => $eventDetails['summary'],
        ]);

        if ($task->exists) {
            $task->refresh();
        }

        return [
            'success' => true,
            'task_id' => $task->id,
            'decision' => $eventDetails['response_status'],
            'event_details' => $eventDetails,
            'processed_reply' => true,
            'should_send_response' => false,
            'task_status_updated' => $previousStatus !== $task->status,
            'participant_status' => $task->metadata['participant_responses'][strtolower($fromEmail)] ?? null,
        ];
    }

    /**
     * Locate the task associated with a reply UID.
     */
    protected function findTaskByUid(string $uid): ?Task
    {
        return Task::query()
            ->where('ics_uid', $uid)
            ->first();
    }

    /**
     * Build decision reason based on conflict detection.
     *
     * @param  array  $conflictResult  Conflict detection result
     * @return string Decision reason
     */
    protected function buildDecisionReason(array $conflictResult): string
    {
        if (! $conflictResult['has_conflicts']) {
            return 'No scheduling conflicts detected - automatically accepted';
        }

        $reasons = [];
        foreach ($conflictResult['conflicts'] as $conflict) {
            $type = $conflict['type'];
            $count = $conflict['count'];
            $reasons[] = "{$count} conflicting {$type}(s)";
        }

        return 'Scheduling conflicts detected: '.implode(', ', $reasons);
    }

    /**
     * Create a calendar event from accepted invitation.
     *
     * @param  array  $eventDetails  Event details
     * @param  string  $toEmail  Recipient email
     * @return CalendarEvent Created event
     *
     * @throws \Exception If calendar not found
     */
    protected function createCalendarEvent(array $eventDetails, string $toEmail, ?int $userId = null): CalendarEvent
    {
        $resolvedUserId = $this->resolveCalendarUserId($toEmail, $userId);

        // Find or create "Invitations" calendar for this email
        $calendar = ExternalCalendar::firstOrCreate(
            [
                'name' => 'Email Invitations',
                'ical_url' => 'internal://invitations',
            ],
            [
                'user_id' => $resolvedUserId,
                'sync_frequency' => ExternalCalendar::SYNC_MANUAL,
                'is_active' => true,
                'color' => '#10B981',
            ]
        );

        return CalendarEvent::create([
            'external_calendar_id' => $calendar->id,
            'uid' => $eventDetails['uid'],
            'summary' => $eventDetails['summary'],
            'description' => $eventDetails['description'],
            'location' => $eventDetails['location'],
            'start_date' => $eventDetails['start_date'],
            'end_date' => $eventDetails['end_date'],
            'all_day' => $eventDetails['all_day'],
            'status' => CalendarEvent::STATUS_CONFIRMED,
            'organizer' => $eventDetails['organizer'],
            'sequence' => 0,
        ]);
    }

    /**
     * Resolve the owner of the internal invitations calendar.
     */
    protected function resolveCalendarUserId(string $toEmail, ?int $userId = null): int
    {
        if ($userId !== null && User::query()->whereKey($userId)->exists()) {
            return $userId;
        }

        $user = User::query()
            ->where('email', $toEmail)
            ->first();

        if ($user) {
            return $user->id;
        }

        throw new \Exception("No user found for invitation recipient [{$toEmail}]");
    }
}
