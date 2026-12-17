<?php

namespace App\Notifications;

use App\Models\CompletionApproval;
use Illuminate\Notifications\Notification;

class CompletionApprovalNotification extends Notification
{
    public function __construct(
        public CompletionApproval $approval
    ) {
        //
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $approval = $this->approval;

        $approval->loadMissing([
            'visit.outlet',
            'ticket.outlet',
            'submitter',
            'reviewer',
        ]);

        $visit = $approval->visit;
        $ticket = $approval->ticket;

        // ==========================================
        // REFERENCE
        // ==========================================

        $ticketReference = $ticket
            ? ($ticket->ticketing ?? 'Ticket #' . $ticket->id)
            : null;

        $visitReference = $visit
            ? 'Visit #' . $visit->id
            : null;

        $reference = match (true) {

            $visit !== null && $ticket !== null =>
                $visitReference . ' / ' . $ticketReference,

            $ticket !== null => $ticketReference,

            $visit !== null => $visitReference,

            default => 'Approval #' . $approval->id,

        };


        // ==========================================
        // OUTLET & USER
        // ==========================================

        $outlet = $visit?->outlet?->name
            ?? $ticket?->getRelation('outlet')?->name
            ?? $ticket?->getRawOriginal('outlet')
            ?? '-';

        $submitter = $approval->submitter?->name ?? '-';

        $reviewer = $approval->reviewer?->name ?? '-';


        // ==========================================
        // APPROVAL TYPE & STATUS
        // ==========================================

        $approvalType = $approval->approval_type;

        $visitStatus = $visit?->status;

        $ticketStatus = $ticket?->status;

        $ticketAction = $approval->ticket_completion_action;


        // ==========================================
        // NOTIFICATION TITLE
        // ==========================================

        $title = match ($approval->status) {

            'Pending' => 'New Completion Request',

            'Approved' => 'Completion Request Approved',

            'Rejected' => 'Completion Request Rejected',

            default => 'Completion Request Update',

        };


        // ==========================================
        // NOTIFICATION MESSAGE
        // ==========================================

        $message = match ($approval->status) {

            'Pending' =>
                "{$submitter} submitted {$reference} for approval.",

            'Approved' =>
                "Your completion request for {$reference} has been approved by {$reviewer}.",

            'Rejected' =>
                "Your completion request for {$reference} has been rejected by {$reviewer}.",

            default =>
                "Your completion request for {$reference} has been updated.",

        };


        // ==========================================
        // ADDITIONAL STATUS INFORMATION
        // ==========================================

        if ($approval->status === 'Approved') {

            if ($visit) {

                $message .= " Visit status: {$visitStatus}.";

            }

            if ($ticket) {

                $message .= " Ticket status: {$ticketStatus}.";

                if (
                    $ticketAction === CompletionApproval::TICKET_ACTION_CONTINUE
                    && $ticketStatus === 'InProgress'
                ) {

                    $message .= ' Further work or another visit is required.';

                }

            }

        }

        if (
            $approval->status === 'Rejected'
            && $approval->rejection_reason
        ) {

            $message .= ' Reason: '
                . $approval->rejection_reason;

        }


        // ==========================================
        // DATABASE NOTIFICATION PAYLOAD
        // ==========================================

        return [

            'event' => 'completion_approval',

            'title' => $title,

            'message' => $message,

            'status' => $approval->status,

            'approval_id' => $approval->id,

            'approval_type' => $approvalType,

            'visit_id' => $approval->visit_id,

            'ticket_id' => $approval->ticket_id,

            'ticketing' => $ticket?->ticketing,

            'visit_status' => $visitStatus,

            'ticket_status' => $ticketStatus,

            'ticket_completion_action' => $ticketAction,

            'reference' => $reference,

            'outlet' => $outlet,

            'submitted_by' => $approval->submitted_by,

            'submitter_name' => $submitter,

            'reviewed_by' => $approval->reviewed_by,

            'reviewer_name' => $reviewer,

            'rejection_reason' => $approval->rejection_reason,

        ];
    }
}