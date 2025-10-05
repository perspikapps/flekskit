<?php

namespace Modules\Skedulr\Actions;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Modules\Skedulr\Models\InvitationLog;

/**
 * Action for sending calendar invitation responses
 *
 * @package Modules\Skedulr\Actions
 * @description Sends automatic accept/decline responses to calendar invitations
 */
class SendInvitationResponse
{
    /**
     * Send a response to a calendar invitation.
     *
     * @param array $parameters Parameters containing invitation_log or invitation_log_id
     * @return array Response sending result
     * @throws \Exception If sending fails
     */
    public function handle(array $parameters = []): array
    {
        $invitationLog = $parameters['invitation_log'] ?? null;
        
        if (!$invitationLog && !isset($parameters['invitation_log_id'])) {
            throw new \Exception('SendInvitationResponse.handle: invitation_log or invitation_log_id is required');
        }

        if (!$invitationLog) {
            $invitationLog = InvitationLog::findOrFail($parameters['invitation_log_id']);
        }

        if ($invitationLog->response_sent) {
            return [
                'success' => true,
                'message' => 'Response already sent',
                'invitation_log_id' => $invitationLog->id,
                'sent_at' => $invitationLog->response_sent_at->toDateTimeString(),
            ];
        }

        try {
            // Build response email
            $responseData = $this->buildResponse($invitationLog);

            // Send email
            $this->sendEmail($responseData, $invitationLog);

            // Update invitation log
            $invitationLog->update([
                'response_sent' => true,
                'response_sent_at' => now(),
                'response_error' => null,
            ]);

            return [
                'success' => true,
                'message' => 'Response sent successfully',
                'invitation_log_id' => $invitationLog->id,
                'decision' => $invitationLog->decision,
                'sent_at' => now()->toDateTimeString(),
            ];

        } catch (\Exception $e) {
            $errorMessage = "Failed to send response: {$e->getMessage()}";
            
            $invitationLog->update([
                'response_error' => $errorMessage,
            ]);

            Log::error("Failed to send invitation response", [
                'invitation_log_id' => $invitationLog->id,
                'error' => $e->getMessage(),
            ]);

            throw new \Exception("SendInvitationResponse.handle: {$errorMessage}");
        }
    }

    /**
     * Build response email data.
     *
     * @param InvitationLog $invitationLog Invitation log
     * @return array Response data
     */
    protected function buildResponse(InvitationLog $invitationLog): array
    {
        $decision = $invitationLog->decision;
        $isAccepted = $decision === InvitationLog::DECISION_ACCEPTED;

        $subject = $isAccepted
            ? "Accepted: {$invitationLog->summary}"
            : "Declined: {$invitationLog->summary}";

        $body = $this->buildEmailBody($invitationLog, $isAccepted);

        return [
            'to' => $invitationLog->from_email,
            'from' => $invitationLog->to_email,
            'subject' => $subject,
            'body' => $body,
            'is_accepted' => $isAccepted,
        ];
    }

    /**
     * Build email body text.
     *
     * @param InvitationLog $invitationLog Invitation log
     * @param bool $isAccepted Whether invitation was accepted
     * @return string Email body
     */
    protected function buildEmailBody(InvitationLog $invitationLog, bool $isAccepted): string
    {
        $status = $isAccepted ? 'accepted' : 'declined';
        $systemName = config('app.name', 'Skedulr');

        $body = "This is an automated response from {$systemName}.\n\n";
        $body .= "Your calendar invitation has been {$status}.\n\n";
        $body .= "Event: {$invitationLog->summary}\n";
        $body .= "Start: {$invitationLog->event_start->format('Y-m-d H:i:s')}\n";
        $body .= "End: {$invitationLog->event_end->format('Y-m-d H:i:s')}\n\n";

        if ($invitationLog->decision_reason) {
            $body .= "Reason: {$invitationLog->decision_reason}\n\n";
        }

        if (!$isAccepted && $invitationLog->conflicts) {
            $body .= "Conflicts:\n";
            foreach ($invitationLog->conflicts as $conflict) {
                $body .= "- {$conflict['type']}: {$conflict['count']} conflict(s)\n";
            }
        }

        $body .= "\n---\n";
        $body .= "This is an automated message. Please do not reply.\n";

        return $body;
    }

    /**
     * Send the response email.
     *
     * @param array $responseData Response data
     * @param InvitationLog $invitationLog Invitation log
     * @throws \Exception If email fails to send
     */
    protected function sendEmail(array $responseData, InvitationLog $invitationLog): void
    {
        Mail::raw($responseData['body'], function ($message) use ($responseData) {
            $message->to($responseData['to'])
                ->from($responseData['from'])
                ->subject($responseData['subject']);
        });

        if (count(Mail::failures()) > 0) {
            throw new \Exception('Email failed to send');
        }
    }
}
