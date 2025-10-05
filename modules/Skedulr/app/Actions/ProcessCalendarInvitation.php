<?php

namespace Modules\Skedulr\Actions;

use Carbon\Carbon;
use Modules\Skedulr\Models\CalendarEvent;
use Modules\Skedulr\Models\ExternalCalendar;
use Modules\Skedulr\Models\InvitationLog;
use Sabre\VObject\Reader;

/**
 * Action for processing calendar invitations
 *
 * @package Modules\Skedulr\Actions
 * @description Processes incoming calendar invitations and determines accept/decline decision
 */
class ProcessCalendarInvitation
{
    protected DetectSchedulingConflicts $conflictDetector;

    public function __construct()
    {
        $this->conflictDetector = new DetectSchedulingConflicts();
    }

    /**
     * Process a calendar invitation.
     *
     * @param array $parameters Parameters containing raw_ical, from_email, to_email
     * @return array Processing result with decision
     * @throws \Exception If processing fails
     */
    public function handle(array $parameters = []): array
    {
        if (!isset($parameters['raw_ical']) || !isset($parameters['from_email']) || !isset($parameters['to_email'])) {
            throw new \Exception('ProcessCalendarInvitation.handle: raw_ical, from_email, and to_email are required');
        }

        $rawIcal = $parameters['raw_ical'];
        $fromEmail = $parameters['from_email'];
        $toEmail = $parameters['to_email'];

        try {
            // Parse iCal invitation
            $vcalendar = Reader::read($rawIcal);
            $vevent = $vcalendar->VEVENT;

            if (!$vevent) {
                throw new \Exception('No VEVENT found in invitation');
            }

            // Extract event details
            $eventDetails = $this->extractEventDetails($vevent);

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
                $calendarEvent = $this->createCalendarEvent($eventDetails, $toEmail);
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
            ];

        } catch (\Exception $e) {
            // Log error
            $invitationLog = InvitationLog::create([
                'uid' => 'error-' . time(),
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
     * @param \Sabre\VObject\Component\VEvent $vevent Event component
     * @return array Event details
     */
    protected function extractEventDetails($vevent): array
    {
        $dtstart = $vevent->DTSTART;
        $dtend = $vevent->DTEND ?? $vevent->DTSTART;

        return [
            'uid' => (string) $vevent->UID,
            'summary' => isset($vevent->SUMMARY) ? (string) $vevent->SUMMARY : 'Untitled Event',
            'description' => isset($vevent->DESCRIPTION) ? (string) $vevent->DESCRIPTION : null,
            'location' => isset($vevent->LOCATION) ? (string) $vevent->LOCATION : null,
            'start_date' => Carbon::parse($dtstart->getDateTime()),
            'end_date' => Carbon::parse($dtend->getDateTime()),
            'all_day' => !$dtstart->hasTime(),
            'organizer' => isset($vevent->ORGANIZER) ? [
                'email' => str_replace('mailto:', '', (string) $vevent->ORGANIZER),
                'name' => isset($vevent->ORGANIZER['CN']) ? (string) $vevent->ORGANIZER['CN'] : null,
            ] : null,
        ];
    }

    /**
     * Build decision reason based on conflict detection.
     *
     * @param array $conflictResult Conflict detection result
     * @return string Decision reason
     */
    protected function buildDecisionReason(array $conflictResult): string
    {
        if (!$conflictResult['has_conflicts']) {
            return 'No scheduling conflicts detected - automatically accepted';
        }

        $reasons = [];
        foreach ($conflictResult['conflicts'] as $conflict) {
            $type = $conflict['type'];
            $count = $conflict['count'];
            $reasons[] = "{$count} conflicting {$type}(s)";
        }

        return 'Scheduling conflicts detected: ' . implode(', ', $reasons);
    }

    /**
     * Create a calendar event from accepted invitation.
     *
     * @param array $eventDetails Event details
     * @param string $toEmail Recipient email
     * @return CalendarEvent Created event
     * @throws \Exception If calendar not found
     */
    protected function createCalendarEvent(array $eventDetails, string $toEmail): CalendarEvent
    {
        // Find or create "Invitations" calendar for this email
        $calendar = ExternalCalendar::firstOrCreate(
            [
                'name' => 'Email Invitations',
                'ical_url' => 'internal://invitations',
            ],
            [
                'user_id' => 1, // TODO: Map email to user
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
}
