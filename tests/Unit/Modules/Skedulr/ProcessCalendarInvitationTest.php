<?php

namespace Tests\Unit\Modules\Skedulr;

use App\Models\User;
use Modules\Skedulr\Actions\ProcessCalendarInvitation;
use Modules\Skedulr\Models\Task;
use PHPUnit\Framework\TestCase;
use Sabre\VObject\Reader;

class ProcessCalendarInvitationTest extends TestCase
{
    public function test_it_extracts_reply_details_and_maps_an_accepted_status(): void
    {
        $action = new class extends ProcessCalendarInvitation
        {
            public function parse(string $rawIcal, string $fromEmail): array
            {
                $calendar = Reader::read($rawIcal);

                return $this->extractEventDetails($calendar, $calendar->VEVENT, $fromEmail);
            }

            public function reply(array $eventDetails, string $fromEmail): array
            {
                return $this->handleReply($eventDetails, $fromEmail);
            }
        };

        $eventDetails = $action->parse($this->replyIcal('task-accepted@example.test', 'ACCEPTED'), 'assignee@example.com');

        $this->assertSame('REPLY', $eventDetails['method']);
        $this->assertSame(Task::STATUS_ACCEPTED, $eventDetails['response_status']);
        $this->assertSame('assignee@example.com', $eventDetails['attendees'][0]['email']);
    }

    public function test_it_updates_task_status_for_the_assigned_user_reply(): void
    {
        $task = new class extends Task
        {
            protected $guarded = [];

            public function update(array $attributes = [], array $options = []): bool
            {
                $this->fill($attributes);

                return true;
            }
        };

        $task->id = 42;
        $task->status = Task::STATUS_PENDING;
        $task->email_participants = ['assignee@example.com'];
        $task->metadata = [];
        $task->setRelation('assignedUser', new User(['email' => 'assignee@example.com']));

        $action = new class($task) extends ProcessCalendarInvitation
        {
            public function __construct(private readonly Task $task) {}

            public function parse(string $rawIcal, string $fromEmail): array
            {
                $calendar = Reader::read($rawIcal);

                return $this->extractEventDetails($calendar, $calendar->VEVENT, $fromEmail);
            }

            public function reply(array $eventDetails, string $fromEmail): array
            {
                return $this->handleReply($eventDetails, $fromEmail);
            }

            protected function findTaskByUid(string $uid): ?Task
            {
                return $this->task;
            }
        };

        $result = $action->reply(
            $action->parse($this->replyIcal('task-accepted@example.test', 'ACCEPTED'), 'assignee@example.com'),
            'assignee@example.com',
        );

        $this->assertTrue($result['success']);
        $this->assertTrue($result['processed_reply']);
        $this->assertTrue($result['task_status_updated']);
        $this->assertFalse($result['should_send_response']);
        $this->assertSame(Task::STATUS_ACCEPTED, $task->status);
        $this->assertSame(
            Task::STATUS_ACCEPTED,
            $task->metadata['participant_responses']['assignee@example.com']['status'],
        );
    }

    public function test_it_tracks_secondary_participant_replies_without_overwriting_task_status(): void
    {
        $task = new class extends Task
        {
            protected $guarded = [];

            public function update(array $attributes = [], array $options = []): bool
            {
                $this->fill($attributes);

                return true;
            }
        };

        $task->id = 77;
        $task->status = Task::STATUS_PENDING;
        $task->email_participants = ['assignee@example.com', 'observer@example.com'];
        $task->metadata = [];
        $task->setRelation('assignedUser', new User(['email' => 'assignee@example.com']));

        $action = new class($task) extends ProcessCalendarInvitation
        {
            public function __construct(private readonly Task $task) {}

            public function parse(string $rawIcal, string $fromEmail): array
            {
                $calendar = Reader::read($rawIcal);

                return $this->extractEventDetails($calendar, $calendar->VEVENT, $fromEmail);
            }

            public function reply(array $eventDetails, string $fromEmail): array
            {
                return $this->handleReply($eventDetails, $fromEmail);
            }

            protected function findTaskByUid(string $uid): ?Task
            {
                return $this->task;
            }
        };

        $result = $action->reply(
            $action->parse($this->replyIcal('task-refused@example.test', 'DECLINED', 'observer@example.com'), 'observer@example.com'),
            'observer@example.com',
        );

        $this->assertTrue($result['success']);
        $this->assertFalse($result['task_status_updated']);
        $this->assertSame(Task::STATUS_PENDING, $task->status);
        $this->assertSame(
            Task::STATUS_REFUSED,
            $task->metadata['participant_responses']['observer@example.com']['status'],
        );
    }

    protected function replyIcal(string $uid, string $partstat, string $email = 'assignee@example.com'): string
    {
        return <<<ICS
BEGIN:VCALENDAR
VERSION:2.0
PRODID:-//FleksKit//Skedulr//EN
METHOD:REPLY
BEGIN:VEVENT
UID:{$uid}
SUMMARY:Mailbox Reply
DTSTART:20260527T100000Z
DTEND:20260527T110000Z
ATTENDEE;CN=Participant;PARTSTAT={$partstat};ROLE=REQ-PARTICIPANT:mailto:{$email}
ORGANIZER;CN=Manager:mailto:manager@example.com
END:VEVENT
END:VCALENDAR
ICS;
    }
}
