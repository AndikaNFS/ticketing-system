<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\CompletionApproval;

class TicketCompletionService
{
    public function syncAfterVisitChange(
        Ticket $ticket,
        int $editedBy
    ): void {

        // ==========================================
        // 1. GET ALL VISIT STATUSES
        // ==========================================

        $statuses = $ticket->visits()
            ->pluck('status');

        // Ticket Only tidak diproses oleh service ini
        if ($statuses->isEmpty()) {
            return;
        }

        // ==========================================
        // 2. CHECK PENDING APPROVAL
        // ==========================================

        $hasPendingApproval = $ticket
            ->completionApprovals()
            ->where(
                'status',
                CompletionApproval::STATUS_PENDING
            )
            ->exists();

        if (
            $statuses->contains('Pending')
            || $hasPendingApproval
        ) {

            $ticket->update([
                'status' => 'Pending',
                'date_finish' => null,
                'lama_pengerjaan' => null,
                'edited_by' => $editedBy,
            ]);

            return;
        }

        // ==========================================
        // 3. CHECK UNFINISHED VISITS
        // ==========================================

        $hasUnfinishedVisit = $statuses->contains(
            fn ($status) => !in_array(
                $status,
                ['Finished', 'Cancelled'],
                true
            )
        );

        $hasFinishedVisit = $statuses->contains(
            'Finished'
        );

        // Masih ada pekerjaan atau semua Visit dibatalkan
        if ($hasUnfinishedVisit || !$hasFinishedVisit) {

            $ticket->update([
                'status' => 'InProgress',
                'date_finish' => null,
                'lama_pengerjaan' => null,
                'edited_by' => $editedBy,
            ]);

            return;
        }

        // ==========================================
        // 4. GET LATEST APPROVED COMPLETION
        // ==========================================

        $approvedQuery = $ticket
            ->completionApprovals()
            ->where(
                'status',
                CompletionApproval::STATUS_APPROVED
            );

        // Ambil keputusan penyelesaian Ticket terbaru
        $latestDecision = (clone $approvedQuery)
            ->whereNotNull('visit_id')
            ->whereNotNull('ticket_completion_action')
            ->reorder('reviewed_at', 'desc')
            ->orderByDesc('id')
            ->first();

        // Jika belum ada keputusan baru,
        // gunakan flow approval lama.
        $latestApproved = $latestDecision
            ?? (clone $approvedQuery)
                ->whereHas('visit', function ($query) use ($ticket) {

                    $query->where('status', 'Finished')
                        ->where('ticket_id', $ticket->id);

                })
                ->reorder('submitted_at', 'desc')
                ->orderByDesc('id')
                ->first();

        // Pastikan approval berasal dari Visit valid
        // yang masih terhubung dan berstatus Finished.
        $hasValidFinishedVisit = $latestApproved
            && $ticket->visits()
                ->where('id', $latestApproved->visit_id)
                ->where('status', 'Finished')
                ->exists();

        $shouldKeepTicketOpen = $latestDecision
            && $latestDecision->ticket_completion_action
                !== CompletionApproval::TICKET_ACTION_COMPLETE;

        // Ticket tetap InProgress jika:
        // - Approval tidak valid
        // - Approver memilih Keep Ticket InProgress

        if (!$hasValidFinishedVisit || $shouldKeepTicketOpen) {

            $ticket->update([
                'status' => 'InProgress',
                'date_finish' => null,
                'lama_pengerjaan' => null,
                'edited_by' => $editedBy,
            ]);

            return;
        }

        // ==========================================
        // 5. CALCULATE WORK DURATION
        // ==========================================

        $dateFinish = $latestApproved->submitted_at;

        $startDate = $ticket->start_date;

        $lamaPengerjaan = null;

        if (
            $startDate
            && $dateFinish
            && $startDate->lte($dateFinish)
        ) {

            $lamaPengerjaan = $startDate
                ->diff($dateFinish)
                ->format('%a hari %h jam %i menit');

        }

        // ==========================================
        // 6. COMPLETE TICKET
        // ==========================================

        $ticket->update([
            'status' => 'Done',
            'date_finish' => $dateFinish,
            'lama_pengerjaan' => $lamaPengerjaan,
            'edited_by' => $editedBy,
        ]);
    }
}