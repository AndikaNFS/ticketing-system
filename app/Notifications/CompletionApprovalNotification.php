<?php

namespace App\Notifications;

use App\Models\CompletionApproval;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
// use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CompletionApprovalNotification extends Notification
{
    // use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public CompletionApproval $approval)
    {
        //
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toDatabase(object $notifiable): array
    {
        $approval = $this->approval;

        $reference = $approval->ticket?->ticketing ?? 'Visit #' . $approval->visit_id;

        $outlet = $approval->visit?->outlet?->name ?? '-';

        $submitter = $approval->submitter?->name ?? '-';

        $reviewer = $approval->reviewer?->name ?? '-';

        $title = match ($approval->status) {
            'Pending' => 'New Completion Request',
            'Approved' => 'Completion Request Approved',
            'Rejected' => 'Completion Request Rejected',
            default => 'Completion Request Update',
        };

        $message = match ($approval->status) {
            'Pending' => "{$submitter} submitted {$reference} for approval.",
            'Approved' => "Your completion request for {$reference} has been approved by {$reviewer}.",
            'Rejected' => "Your completion request for {$reference} has been rejected by {$reviewer}.",
            default => "Your completion request for {$reference} has been updated.",
        };

        return [
            'event' => 'completion_approval',
            'title' => $title,
            'message' => $message,
            'status' => $approval->status,

            'approval_id' => $approval->id,
            'visit_id' => $approval->visit_id,
            'ticket_id' => $approval->ticket_id,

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
