<?php

namespace Modules\Skedulr\Actions;

use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Modules\Skedulr\Models\CalendarEvent;
use Modules\Skedulr\Models\ExternalCalendar;
use Sabre\VObject\Reader;

/**
 * Action for synchronizing external calendar
 *
 * @package Modules\Skedulr\Actions
 * @description Syncs events from an external iCal feed (RFC 5545 standard)
 */
class SyncExternalCalendar
{
    /**
     * Sync an external calendar.
     *
     * @param array $parameters Parameters containing calendar or calendar_id
     * @return array Sync result with statistics
     * @throws \Exception If sync fails
     */
    public function handle(array $parameters = []): array
    {
        $calendar = $parameters['calendar'] ?? null;
        
        if (!$calendar && !isset($parameters['calendar_id'])) {
            throw new \Exception('SyncExternalCalendar.handle: calendar or calendar_id is required');
        }

        if (!$calendar) {
            $calendar = ExternalCalendar::findOrFail($parameters['calendar_id']);
        }

        if (!$calendar->is_active) {
            throw new \Exception('SyncExternalCalendar.handle: calendar is not active');
        }

        $calendar->update(['last_sync_error' => null]);

        try {
            // Fetch iCal data from URL
            $icalData = $this->fetchICalData($calendar);

            // Parse iCal data
            $vcalendar = Reader::read($icalData);

            // Process events
            $stats = $this->processEvents($calendar, $vcalendar);

            // Update sync status
            $calendar->update([
                'last_synced_at' => now(),
                'next_sync_at' => $calendar->calculateNextSyncAt(),
                'sync_failure_count' => 0,
                'last_sync_error' => null,
            ]);

            return [
                'success' => true,
                'calendar_id' => $calendar->id,
                'calendar_name' => $calendar->name,
                'synced_at' => now()->toDateTimeString(),
                'statistics' => $stats,
            ];

        } catch (\Exception $e) {
            $errorMessage = "Sync failed: {$e->getMessage()}";
            
            $calendar->update([
                'last_sync_error' => $errorMessage,
                'sync_failure_count' => $calendar->sync_failure_count + 1,
                'next_sync_at' => $calendar->calculateNextSyncAt(),
            ]);

            Log::error("External calendar sync failed for calendar {$calendar->id}", [
                'calendar_id' => $calendar->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw new \Exception("SyncExternalCalendar.handle: {$errorMessage}");
        }
    }

    /**
     * Fetch iCal data from calendar URL.
     *
     * @param ExternalCalendar $calendar Calendar to fetch from
     * @return string iCal data
     * @throws \Exception If fetch fails
     */
    protected function fetchICalData(ExternalCalendar $calendar): string
    {
        $request = Http::timeout(30);

        // Add authentication if provided
        if ($calendar->auth_username && $calendar->auth_password) {
            $request = $request->withBasicAuth(
                decrypt($calendar->auth_username),
                decrypt($calendar->auth_password)
            );
        }

        $response = $request->get($calendar->ical_url);

        if (!$response->successful()) {
            throw new \Exception("Failed to fetch iCal data: HTTP {$response->status()}");
        }

        return $response->body();
    }

    /**
     * Process events from iCal data.
     *
     * @param ExternalCalendar $calendar Calendar these events belong to
     * @param \Sabre\VObject\Component\VCalendar $vcalendar Parsed calendar
     * @return array Statistics about processed events
     */
    protected function processEvents(ExternalCalendar $calendar, $vcalendar): array
    {
        $stats = [
            'processed' => 0,
            'created' => 0,
            'updated' => 0,
            'deleted' => 0,
            'errors' => 0,
        ];

        $processedUids = [];

        // Process each event
        foreach ($vcalendar->VEVENT as $vevent) {
            try {
                $uid = (string) $vevent->UID;
                $processedUids[] = $uid;

                $eventData = $this->parseEvent($vevent);
                $eventData['external_calendar_id'] = $calendar->id;

                // Find existing event or create new
                $event = CalendarEvent::where('uid', $uid)->first();

                if ($event) {
                    // Check if event was updated (sequence number)
                    $sequence = isset($vevent->SEQUENCE) ? (int) $vevent->SEQUENCE : 0;
                    
                    if ($sequence > $event->sequence) {
                        $event->update($eventData);
                        $stats['updated']++;
                    }
                } else {
                    CalendarEvent::create($eventData);
                    $stats['created']++;
                }

                $stats['processed']++;

            } catch (\Exception $e) {
                Log::warning("Failed to process event in calendar {$calendar->id}", [
                    'calendar_id' => $calendar->id,
                    'uid' => $uid ?? 'unknown',
                    'error' => $e->getMessage(),
                ]);
                $stats['errors']++;
            }
        }

        // Remove events that are no longer in the feed
        $deletedCount = CalendarEvent::where('external_calendar_id', $calendar->id)
            ->whereNotIn('uid', $processedUids)
            ->delete();

        $stats['deleted'] = $deletedCount;

        return $stats;
    }

    /**
     * Parse a VEVENT into event data array.
     *
     * @param \Sabre\VObject\Component\VEvent $vevent Event to parse
     * @return array Event data
     */
    protected function parseEvent($vevent): array
    {
        $data = [
            'uid' => (string) $vevent->UID,
            'summary' => isset($vevent->SUMMARY) ? (string) $vevent->SUMMARY : 'Untitled Event',
            'description' => isset($vevent->DESCRIPTION) ? (string) $vevent->DESCRIPTION : null,
            'location' => isset($vevent->LOCATION) ? (string) $vevent->LOCATION : null,
            'status' => isset($vevent->STATUS) ? strtolower((string) $vevent->STATUS) : CalendarEvent::STATUS_CONFIRMED,
            'sequence' => isset($vevent->SEQUENCE) ? (int) $vevent->SEQUENCE : 0,
        ];

        // Parse dates
        $dtstart = $vevent->DTSTART;
        $dtend = $vevent->DTEND ?? $vevent->DTSTART;

        $data['all_day'] = !$dtstart->hasTime();
        $data['start_date'] = Carbon::parse($dtstart->getDateTime());
        $data['end_date'] = Carbon::parse($dtend->getDateTime());
        
        if (isset($dtstart['TZID'])) {
            $data['timezone'] = (string) $dtstart['TZID'];
        }

        // Parse recurrence
        if (isset($vevent->RRULE)) {
            $data['recurrence_rule'] = (string) $vevent->RRULE;
        }

        // Parse organizer
        if (isset($vevent->ORGANIZER)) {
            $organizer = $vevent->ORGANIZER;
            $data['organizer'] = [
                'email' => str_replace('mailto:', '', (string) $organizer),
                'name' => isset($organizer['CN']) ? (string) $organizer['CN'] : null,
            ];
        }

        // Parse attendees
        $attendees = [];
        foreach ($vevent->ATTENDEE ?? [] as $attendee) {
            $attendees[] = [
                'email' => str_replace('mailto:', '', (string) $attendee),
                'name' => isset($attendee['CN']) ? (string) $attendee['CN'] : null,
                'role' => isset($attendee['ROLE']) ? (string) $attendee['ROLE'] : null,
                'status' => isset($attendee['PARTSTAT']) ? (string) $attendee['PARTSTAT'] : null,
            ];
        }
        $data['attendees'] = $attendees;

        return $data;
    }
}
