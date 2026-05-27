<?php

namespace Modules\Skedulr\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Modules\Skedulr\Actions\ProcessCalendarInvitation;
use Modules\Skedulr\Actions\SendInvitationResponse;

/**
 * Process Calendar Invitations Command
 *
 * @description Command to monitor email and process calendar invitations
 */
class ProcessCalendarInvitationsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'skedulr:process-invitations
                            {--daemon : Run continuously as a daemon}
                            {--interval=300 : Check interval in seconds for daemon mode}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Process incoming calendar invitations from email';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $isDaemon = $this->option('daemon');
        $interval = (int) $this->option('interval');

        if ($isDaemon) {
            $this->info('Starting invitation processing daemon...');
            $this->info("Check interval: {$interval} seconds");
            $this->info('Press Ctrl+C to stop');
            $this->newLine();

            while (true) {
                $this->processInvitations();
                sleep($interval);
            }
        } else {
            $this->info('Processing calendar invitations...');

            return $this->processInvitations();
        }
    }

    /**
     * Process invitations once.
     */
    protected function processInvitations(): int
    {
        $this->line('['.now()->toDateTimeString().'] Checking for new invitations...');

        try {
            $invitations = $this->fetchInvitations();

            if (empty($invitations)) {
                $this->line('  No new invitations found.');

                return Command::SUCCESS;
            }

            $this->info('  Found '.count($invitations).' invitation(s)');

            $processAction = new ProcessCalendarInvitation;
            $responseAction = new SendInvitationResponse;

            foreach ($invitations as $invitation) {
                try {
                    // Process invitation
                    $result = $processAction->handle([
                        'raw_ical' => $invitation['ical'],
                        'from_email' => $invitation['from'],
                        'to_email' => $invitation['to'],
                        'user_id' => $invitation['user_id'] ?? null,
                    ]);

                    $decision = $result['decision'];
                    $summary = $result['event_details']['summary'];

                    $this->line("  Processed: {$summary} - {$decision}");

                    if ($result['should_send_response'] ?? false) {
                        $responseAction->handle([
                            'invitation_log_id' => $result['invitation_log_id'],
                        ]);

                        $this->line('    Response sent successfully');
                    } else {
                        $this->line('    Mailbox reply tracked');
                    }

                    $this->markInvitationAsSeen($invitation['message_number']);

                } catch (\Exception $e) {
                    $this->error("  Error processing invitation: {$e->getMessage()}");
                    Log::error('Failed to process invitation', [
                        'error' => $e->getMessage(),
                        'invitation' => $invitation,
                    ]);
                }
            }

            return Command::SUCCESS;

        } catch (\Exception $e) {
            $this->error("Failed to fetch invitations: {$e->getMessage()}");
            Log::error('Invitation processing error', ['error' => $e->getMessage()]);

            return Command::FAILURE;
        }
    }

    /**
     * Fetch invitations from email.
     *
     * @return array Array of invitations
     */
    protected function fetchInvitations(): array
    {
        if (! config('skedulr.email_invitations.enabled')) {
            return [];
        }

        if (! function_exists('imap_open')) {
            throw new \RuntimeException('The PHP IMAP extension is required to process mailbox invitations.');
        }

        $mailbox = $this->openMailbox();

        try {
            $messageNumbers = imap_search(
                $mailbox,
                config('skedulr.email_invitations.search', 'UNSEEN'),
            ) ?: [];

            $invitations = [];

            foreach ($messageNumbers as $messageNumber) {
                $overview = imap_fetch_overview($mailbox, (string) $messageNumber, 0)[0] ?? null;
                $structure = imap_fetchstructure($mailbox, $messageNumber);
                $rawMessage = imap_fetchheader($mailbox, $messageNumber).imap_body($mailbox, $messageNumber);
                $ical = $this->extractCalendarPayload(
                    $rawMessage,
                    $this->extractCalendarPart($mailbox, $messageNumber, $structure),
                );

                if (! $ical) {
                    continue;
                }

                $invitations[] = [
                    'message_number' => $messageNumber,
                    'ical' => $ical,
                    'from' => $this->extractEmailAddress($overview->from ?? null),
                    'to' => $this->extractEmailAddress($overview->to ?? null) ?: config('skedulr.email_invitations.email_address'),
                    'user_id' => null,
                ];
            }

            return $invitations;
        } finally {
            imap_close($mailbox);
        }
    }

    /**
     * Mark a mailbox message as seen after successful processing.
     */
    protected function markInvitationAsSeen(int $messageNumber): void
    {
        if (! config('skedulr.email_invitations.enabled') || ! function_exists('imap_open')) {
            return;
        }

        $mailbox = $this->openMailbox();

        try {
            imap_setflag_full($mailbox, (string) $messageNumber, '\\Seen');
        } finally {
            imap_close($mailbox);
        }
    }

    /**
     * Open the configured IMAP mailbox.
     */
    protected function openMailbox()
    {
        $connection = sprintf(
            '{%s:%d/imap/%s}%s',
            config('skedulr.email_invitations.imap_host'),
            (int) config('skedulr.email_invitations.imap_port', 993),
            config('skedulr.email_invitations.imap_encryption', 'ssl'),
            config('skedulr.email_invitations.imap_mailbox', 'INBOX'),
        );

        $mailbox = @imap_open(
            $connection,
            (string) config('skedulr.email_invitations.imap_username'),
            (string) config('skedulr.email_invitations.imap_password'),
        );

        if (! $mailbox) {
            throw new \RuntimeException('Unable to connect to invitation mailbox: '.imap_last_error());
        }

        return $mailbox;
    }

    /**
     * Extract a text/calendar MIME part from the message structure.
     */
    protected function extractCalendarPart($mailbox, int $messageNumber, ?object $structure, string $partNumber = ''): ?string
    {
        if (! $structure) {
            return null;
        }

        $isCalendarPart = ($structure->type ?? null) === 0
            && strtoupper($structure->subtype ?? '') === 'CALENDAR';

        if ($isCalendarPart) {
            $part = imap_fetchbody($mailbox, $messageNumber, $partNumber === '' ? '1' : $partNumber);

            return $this->decodeMailboxPart($part, $structure->encoding ?? 0);
        }

        foreach ($structure->parts ?? [] as $index => $part) {
            $nestedPartNumber = $partNumber === ''
                ? (string) ($index + 1)
                : $partNumber.'.'.($index + 1);

            $calendarPart = $this->extractCalendarPart($mailbox, $messageNumber, $part, $nestedPartNumber);

            if ($calendarPart) {
                return $calendarPart;
            }
        }

        return null;
    }

    /**
     * Decode a mailbox body part according to its transfer encoding.
     */
    protected function decodeMailboxPart(string $body, int $encoding): string
    {
        return match ($encoding) {
            3 => base64_decode($body, true) ?: '',
            4 => quoted_printable_decode($body),
            default => $body,
        };
    }

    /**
     * Extract the VCALENDAR payload from a message body.
     */
    protected function extractCalendarPayload(?string ...$sources): ?string
    {
        foreach ($sources as $source) {
            if ($source === null || $source === '') {
                continue;
            }

            if (preg_match('/BEGIN:VCALENDAR.*?END:VCALENDAR/s', $source, $matches) === 1) {
                return trim($matches[0]);
            }
        }

        return null;
    }

    /**
     * Extract the first email address from a mailbox header field.
     */
    protected function extractEmailAddress(?string $value): string
    {
        if (! $value) {
            return '';
        }

        if (preg_match('/<([^>]+)>/', $value, $matches) === 1) {
            return strtolower($matches[1]);
        }

        if (preg_match('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $value, $matches) === 1) {
            return strtolower($matches[0]);
        }

        return strtolower(trim($value));
    }
}
