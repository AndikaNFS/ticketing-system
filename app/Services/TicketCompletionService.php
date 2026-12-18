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
        // 4. GET LATEST COMPLETION DECISION
        // ==========================================

        $latestDecision = $ticket->completionApprovals()

            ->where(function ($query) {

                // Keputusan approval Visit + Ticket
                $query->where(function ($query) {

                    $query->where(
                        'status',
                        CompletionApproval::STATUS_APPROVED
                    )

                    ->whereNotNull('visit_id')

                    ->whereNotNull('ticket_completion_action');

                })

                // Keputusan Finalize Linked Ticket
                ->orWhere(function ($query) {

                    $query->where(
                        'request_kind',
                        CompletionApproval::REQUEST_KIND_LINKED_FINALIZATION
                    )

                    ->whereNull('visit_id')

                    ->whereIn('status', [
                        CompletionApproval::STATUS_APPROVED,
                        CompletionApproval::STATUS_REJECTED,
                    ]);

                });

            })

            ->reorder('reviewed_at', 'desc')

            ->orderByDesc('id')

            ->first();


        // ==========================================
        // FALLBACK FOR LEGACY APPROVALS
        // ==========================================

        $latestApproved = $latestDecision

            ?? $ticket->completionApprovals()

                ->where(
                    'status',
                    CompletionApproval::STATUS_APPROVED
                )

                ->whereHas('visit', function ($query) use ($ticket) {

                    $query->where('status', 'Finished')
                        ->where('ticket_id', $ticket->id);

                })

                ->reorder('submitted_at', 'desc')

                ->orderByDesc('id')

                ->first();


        // ==========================================
        // VALIDATE COMPLETION TARGET
        // ==========================================

        $isFinalization =
            $latestApproved?->isLinkedTicketFinalization()
            ?? false;

        $hasValidCompletion = false;

        if ($latestApproved) {

            if ($isFinalization) {

                $completedAt =
                    $latestApproved->work_completed_at;

                $startDate = $ticket->start_date;

                $hasValidCompletion =

                    $hasFinishedVisit

                    && $completedAt

                    && $startDate

                    && $latestApproved->submitted_at

                    && $startDate->lte($completedAt)

                    && $completedAt->lte(
                        $latestApproved->submitted_at
                    );

            } else {

                $hasValidCompletion = $ticket->visits()

                    ->where('id', $latestApproved->visit_id)

                    ->where('status', 'Finished')

                    ->exists();

            }

        }


        // ==========================================
        // CHECK LATEST DECISION
        // ==========================================

        $shouldKeepTicketOpen = $latestDecision

            && (

                $latestDecision->status
                    !== CompletionApproval::STATUS_APPROVED

                || $latestDecision->ticket_completion_action
                    !== CompletionApproval::TICKET_ACTION_COMPLETE

            );


        // ==========================================
        // KEEP TICKET INPROGRESS
        // ==========================================

        if (!$hasValidCompletion || $shouldKeepTicketOpen) {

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

        $dateFinish = $isFinalization

            ? $latestApproved->work_completed_at

            : $latestApproved->submitted_at;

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