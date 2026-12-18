<?php

namespace App\Http\Controllers;

use App\Models\CompletionApproval;
use App\Models\Visit;
use App\Models\Ticket;
use App\Notifications\CompletionApprovalNotification;
use App\Services\TicketCompletionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CompletionApprovalController extends Controller
{
    
    public function index(Request $request)
    {
        abort_unless(
            $request->user()->canReviewCompletionApproval(),
            403
        );

        $search = trim((string) $request->input('search', ''));

        $status = $request->input('status', 'Pending');

        $type = $request->input('type', 'All');


        // ==========================================
        // VALIDATE STATUS FILTER
        // ==========================================

        $allowedStatuses = [
            'All',
            'Pending',
            'Approved',
            'Rejected',
        ];

        if (!in_array($status, $allowedStatuses, true)) {
            $status = 'Pending';
        }


        // ==========================================
        // VALIDATE TYPE FILTER
        // ==========================================

        $allowedTypes = [
            'All',
            'Ticket Only',
            'Visit Only',
            'Visit + Ticket',
            'Linked Ticket Finalizaton',
        ];

        if (!in_array($type, $allowedTypes, true)) {
            $type = 'All';
        }


        // ==========================================
        // ROWS PER PAGE
        // ==========================================

        $allowedPerPage = [10, 20, 50, 100];

        $perPage = (int) $request->input('per_page', 10);

        if (!in_array($perPage, $allowedPerPage, true)) {
            $perPage = 10;
        }


        // ==========================================
        // MAIN QUERY
        // ==========================================

        $query = CompletionApproval::query()
            ->with([
                'visit.outlet',
                'visit.employee',

                'ticket.outlet',
                'ticket.employee',

                'submitter',
                'reviewer',
            ]);


        // ==========================================
        // FILTER STATUS
        // ==========================================

        if ($status !== 'All') {
            $query->where('status', $status);
        }


        // ==========================================
        // FILTER APPROVAL TYPE
        // ==========================================

        switch ($type) {

            case 'Ticket Only':

                $query->whereNull('visit_id')
                    ->whereNotNull('ticket_id')
                    ->where(
                        'request_kind',
                        CompletionApproval::REQUEST_KIND_STANDARD
                    );

                break;

            case 'Visit Only':

                $query->whereNotNull('visit_id')
                    ->whereNull('ticket_id');

                break;

            case 'Visit + Ticket':

                $query->whereNotNull('visit_id')
                    ->whereNotNull('ticket_id');

                break;

            case 'Linked Ticket Finalization':

                $query->whereNull('visit_id')
                    ->whereNotNull('ticket_id')
                    ->where(
                        'request_kind',
                        CompletionApproval::REQUEST_KIND_LINKED_FINALIZATION
                    );

                break;

        }


        // ==========================================
        // SEARCH
        // ==========================================

        if ($search !== '') {

            $keyword = "%{$search}%";

            $query->where(function ($q) use ($keyword) {

                // Completion Notes
                $q->whereLike('completion_notes', $keyword)

                    // Ticket Number, Problem, Description
                    ->orWhereHas('ticket', function ($q) use ($keyword) {

                        $q->whereLike('ticketing', $keyword)
                            ->orWhereLike('problem', $keyword)
                            ->orWhereLike('description', $keyword);

                    })

                    // Visit Outlet
                    ->orWhereHas('visit.outlet', function ($q) use ($keyword) {

                        $q->whereLike('name', $keyword);

                    })

                    // Ticket Outlet
                    ->orWhereHas('ticket.outlet', function ($q) use ($keyword) {

                        $q->whereLike('name', $keyword);

                    })

                    // Visit PIC
                    ->orWhereHas('visit.employee', function ($q) use ($keyword) {

                        $q->whereLike('name', $keyword);

                    })

                    // Ticket PIC
                    ->orWhereHas('ticket.employee', function ($q) use ($keyword) {

                        $q->whereLike('name', $keyword);

                    })

                    // Visit Description
                    ->orWhereHas('visit', function ($q) use ($keyword) {

                        $q->whereLike('description', $keyword);

                    })

                    // Submitted By
                    ->orWhereHas('submitter', function ($q) use ($keyword) {

                        $q->whereLike('name', $keyword);

                    });

            });

        }


        // ==========================================
        // PAGINATION
        // ==========================================

        $approvals = $query
            ->latest('submitted_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();


        // ==========================================
        // SUMMARY CARDS
        // ==========================================

        $summary = [
            'pending' => CompletionApproval::where(
                'status', 'Pending'
            )->count(),

            'approved' => CompletionApproval::where(
                'status', 'Approved'
            )->count(),

            'rejected' => CompletionApproval::where(
                'status', 'Rejected'
            )->count(),
        ];


        return view('completion-approvals.index', [
            'approvals' => $approvals,
            'summary' => $summary,
            'search' => $search,
            'status' => $status,
            'type' => $type,
            'perPage' => $perPage
        ]);
    }

    public function show(Request $request, CompletionApproval $approval)
    {
        abort_unless(
            $request->user()->canReviewCompletionApproval(),
            403
        );

        $approval->load([
            'visit.outlet',
            'visit.employee',
            'visit.images',
            'ticket.outlet',
            'ticket.employee',
            'ticket.images',
            'submitter',
            'reviewer',
        ]);

        $canCompleteLinkedTicket =
            $approval->isVisitTicket()
            && $approval->ticket
            && $approval->visit
            && !$this->hasUnfinishedLinkedWork(
                $approval->ticket,
                $approval
            );

        return view(
            'completion-approvals.show',
            compact('approval', 'canCompleteLinkedTicket')
        );
    }

    public function approve(Request $request, CompletionApproval $approval) 
    {
        $this->reviewCompletion(
            $request,
            $approval,
            true
        );

        return redirect()
            ->route('completion-approvals.show', $approval->id)
            ->with(
                'success',
                'Completion has been approved successfully.'
            );
    }

    public function reject(Request $request, CompletionApproval $approval)
    {
        // dd([
        //     'approval_id' => $approval->id,
        //     'request' => $request->except('_token'),
        //     'rejection_reason' => $request->input('rejection_reason'),
        //     'has_reason' => $request->has('rejection_reason'),
        //     'filled_reason' => $request->filled('rejection_reason'),
        // ]);

        $validated = $request->validate([
            'rejection_reason' => ['required','string','max:5000',],
        ]);

        $this->reviewCompletion($request, $approval, false, trim($validated['rejection_reason']));

        return redirect()->route('completion-approvals.show', $approval->id)
            ->with(
                'success',
                'Completion has been rejected. The visit can be revised and resubmitted.'
            );
    }

    public function ready(Request $request)
    {
        abort_unless(
            $request->user()->canReviewCompletionApproval(),
            403
        );

        $search = trim((string) $request->input('search', ''));

        $type = $request->input('type', 'all');

        if (!in_array($type, [
            'all',
            'linked',
            'ticket_only',
        ], true)) {

            $type = 'all';

        }


        // ==========================================
        // SUMMARY
        // ==========================================

        $summary = [

            'linked' => Ticket::readyForLinkedFinalization()
                ->count(),

            'ticket_only' => Ticket::readyForTicketOnlyCompletion()
                ->count(),

        ];

        $summary['total'] =
            $summary['linked'] + $summary['ticket_only'];


        // ==========================================
        // READY TICKET QUERY
        // ==========================================

        $query = Ticket::query()

            ->with([
                'outlet',
                'employee',
            ])

            ->withCount([

                'visits',

                'visits as finished_visits_count' =>
                    fn ($query) =>
                        $query->where('status', 'Finished'),

                'visits as cancelled_visits_count' =>
                    fn ($query) =>
                        $query->where('status', 'Cancelled'),

            ]);


        // ==========================================
        // FILTER TYPE
        // ==========================================

        if ($type === 'linked') {

            $query->readyForLinkedFinalization();

        } elseif ($type === 'ticket_only') {

            $query->readyForTicketOnlyCompletion();

        } else {

            $query->where(function ($query) {

                $query->where(
                    fn ($q) => $q->readyForLinkedFinalization()
                )

                ->orWhere(
                    fn ($q) => $q->readyForTicketOnlyCompletion()
                );

            });

        }


        // ==========================================
        // SEARCH
        // ==========================================

        if ($search !== '') {

            $query->where(function ($query) use ($search) {

                $query->whereLike(
                    'ticketing',
                    "%{$search}%"
                )

                ->orWhereLike(
                    'problem',
                    "%{$search}%"
                )

                ->orWhereHas('outlet', function ($q) use ($search) {

                    $q->whereLike(
                        'name',
                        "%{$search}%"
                    );

                })

                ->orWhereHas('employee', function ($q) use ($search) {

                    $q->whereLike(
                        'name',
                        "%{$search}%"
                    );

                });

            });

        }


        // ==========================================
        // PAGINATION
        // ==========================================

        $tickets = $query

            ->orderBy('created_at', 'asc')

            ->orderBy('id', 'asc')

            ->paginate(15)

            ->withQueryString();

        return view('completion-approvals.ready', compact(
            'tickets',
            'summary',
            'search',
            'type'
        ));
    }

    private function reviewCompletion(Request $request, CompletionApproval $approval, bool $approved, ?string $rejectionReason = null ): void 
    {
        // ==========================================
        // 1. VALIDATE APPROVER ROLE
        // ==========================================

        abort_unless(
            $request->user()->canReviewCompletionApproval(),
            403,
            'You are not authorized to review completion requests.'
        );

        DB::transaction(function () use (
            $request,
            $approval,
            $approved,
            $rejectionReason
        ) {

            $visit = null;
            $ticket = null;


            // ==========================================
            // 2. LOCK VISIT IF AVAILABLE
            // ==========================================

            if ($approval->visit_id !== null) {

                $visit = Visit::query()
                    ->lockForUpdate()
                    ->findOrFail($approval->visit_id);

            }


            // ==========================================
            // 3. LOCK TICKET IF AVAILABLE
            // ==========================================

            if ($approval->ticket_id !== null) {

                $ticket = Ticket::query()
                    ->lockForUpdate()
                    ->findOrFail($approval->ticket_id);

            }


            // ==========================================
            // 4. LOCK COMPLETION APPROVAL
            // ==========================================

            $lockedApproval = CompletionApproval::query()
                ->lockForUpdate()
                ->findOrFail($approval->id);


            // ==========================================
            // 5. VALIDATE APPROVAL STATUS
            // ==========================================

            if ($lockedApproval->status !== 'Pending') {

                throw ValidationException::withMessages([
                    'approval' =>
                        'This completion request has already been reviewed.',
                ]);

            }


            // ==========================================
            // 6. SELF APPROVAL RULE
            // ==========================================

            $isOwnSubmission =
                (int) $lockedApproval->submitted_by
                === (int) $request->user()->id;

            // Self approval diperbolehkan.
            // Self rejection tidak diperbolehkan.

            abort_if(
                !$approved && $isOwnSubmission,
                403,
                'You cannot reject your own completion request.'
            );


            // ==========================================
            // 7. VALIDATE APPROVAL TARGET
            // ==========================================

            if (
                (int) $lockedApproval->visit_id
                    !== (int) $visit?->id

                || (int) $lockedApproval->ticket_id
                    !== (int) $ticket?->id
            ) {

                throw ValidationException::withMessages([
                    'approval' =>
                        'The completion approval target has changed.',
                ]);

            }

            if (!$visit && !$ticket) {

                throw ValidationException::withMessages([
                    'approval' =>
                        'This completion request has no valid visit or ticket.',
                ]);

            }


            // ==========================================
            // 8. VALIDATE VISIT
            // ==========================================

            if ($visit) {

                // Pastikan relasi Ticket masih sesuai
                if (
                    (int) $visit->ticket_id
                        !== (int) $lockedApproval->ticket_id
                ) {

                    throw ValidationException::withMessages([
                        'approval' =>
                            'The linked ticket does not match the completion request.',
                    ]);

                }

                if ($visit->status !== 'Pending') {

                    throw ValidationException::withMessages([
                        'approval' =>
                            'The visit is no longer waiting for approval.',
                    ]);

                }

            }


            // ==========================================
            // 9. VALIDATE TICKET
            // ==========================================

            if ($ticket) {

                if ($ticket->status !== 'Pending') {

                    throw ValidationException::withMessages([
                        'approval' =>
                            'The ticket is no longer waiting for approval.',
                    ]);

                }

                // Ticket Only tidak boleh memiliki Visit
                if (
                    $lockedApproval->isTicketOnly()
                    && $ticket->hasLinkedVisits()
                ) {

                    throw ValidationException::withMessages([
                        'approval' =>
                            'This standalone ticket has linked visits and cannot be reviewed as Ticket Only.',
                    ]);

                }

            }

            // ==========================================
            // 9A. VALIDATE LINKED TICKET FINALIZATION
            // ==========================================

            if (
                $approved
                && $lockedApproval->isLinkedTicketFinalization()
            ) {

                $hasFinishedVisit = $ticket->visits()
                    ->where('status', 'Finished')
                    ->exists();

                if (
                    !$hasFinishedVisit
                    || $this->hasUnfinishedLinkedWork(
                        $ticket,
                        $lockedApproval
                    )
                ) {

                    throw ValidationException::withMessages([

                        'approval' =>
                            'This ticket cannot be finalized because its visit requirements are no longer satisfied.',

                    ]);

                }

            }

            // ==========================================
            // 9B. VALIDATE TICKET COMPLETION ACTION
            // ==========================================

            $ticketCompletionAction = null;

            if (
                $approved
                && $lockedApproval->isLinkedTicketFinalization()
            ) {

                $ticketCompletionAction =
                    CompletionApproval::TICKET_ACTION_COMPLETE;

            } elseif ($approved && $visit && $ticket) { 

                $validated = $request->validate([

                    'ticket_completion_action' => [
                        'required',
                        'in:continue,complete',
                    ],

                ]);

                $ticketCompletionAction =
                    $validated['ticket_completion_action'];

                if (
                    $ticketCompletionAction
                        === CompletionApproval::TICKET_ACTION_COMPLETE

                    && $this->hasUnfinishedLinkedWork(
                        $ticket,
                        $lockedApproval
                    )
                ) {

                    throw ValidationException::withMessages([

                        'ticket_completion_action' =>
                            'The ticket cannot be completed because there are still unfinished visits or pending approvals.',

                    ]);

                }

            }


            // ==========================================
            // 10. VALIDATE REJECTION REASON
            // ==========================================

            if (
                !$approved
                && trim($rejectionReason ?? '') === ''
            ) {

                throw ValidationException::withMessages([
                    'rejection_reason' =>
                        'The rejection reason is required.',
                ]);

            }


            // ==========================================
            // 11. CALCULATE TICKET DURATION
            // ==========================================

            $dateFinish = null;
            $lamaPengerjaan = null;

            if ($approved && $ticket) {

                $dateFinish = $lockedApproval->isLinkedTicketFinalization()
                    ? $lockedApproval->work_completed_at
                    : $lockedApproval->submitted_at;

                $startDate = $ticket->start_date;

                $hasValidDuration =
                    $startDate
                    && $dateFinish
                    && $startDate->lte($dateFinish);

                // Ticket Only wajib memiliki Start Date valid
                if (
                    (
                        $lockedApproval->isTicketOnly()

                        || $lockedApproval->isLinkedTicketFinalization()
                    )

                    && (
                        !$hasValidDuration

                        || !$lockedApproval->submitted_at

                        || $dateFinish->gt($lockedApproval->submitted_at)
                    )
                ) {

                    throw ValidationException::withMessages([

                        'approval' =>
                            'The ticket does not have a valid work completion date or duration.',

                    ]);

                }

                if ($hasValidDuration) {

                    $lamaPengerjaan = $startDate
                        ->diff($dateFinish)
                        ->format('%a hari %h jam %i menit');

                }

            }


            // ==========================================
            // 12. UPDATE COMPLETION APPROVAL
            // ==========================================

            $lockedApproval->update([

                'status' => $approved
                    ? CompletionApproval::STATUS_APPROVED
                    : CompletionApproval::STATUS_REJECTED,

                'reviewed_by' => $request->user()->id,

                'reviewed_at' => now(),

                'rejection_reason' => $approved
                    ? null
                    : $rejectionReason,

                'ticket_completion_action' => $ticketCompletionAction,

            ]);


            // ==========================================
            // 13. UPDATE VISIT IF AVAILABLE
            // ==========================================

            if ($visit) {

                $visit->update([

                    'status' => $approved
                        ? 'Finished'
                        : 'InProgress',

                ]);

            }


            // ==========================================
            // 14. UPDATE TICKET IF AVAILABLE
            // ==========================================

            if ($ticket) {

                // Ticket Only Approval
                if (
                    $lockedApproval->isTicketOnly()

                    || $lockedApproval->isLinkedTicketFinalization()
                ) {
                    $ticket->update([

                        'status' => $approved
                            ? 'Done'
                            : 'InProgress',

                        'date_finish' => $approved
                            ? $dateFinish
                            : null,

                        'lama_pengerjaan' => $approved
                            ? $lamaPengerjaan
                            : null,

                        'edited_by' => $request->user()->id,

                    ]);

                } else {

                    // Visit + Ticket Approval
                    app(TicketCompletionService::class)
                        ->syncAfterVisitChange(
                            $ticket,
                            $request->user()->id
                        );

                }

            }

            // ==========================================
            // 15. SEND COMPLETION APPROVAL NOTIFICATION
            // ==========================================

            $lockedApproval->load([
                'visit.outlet',
                'ticket.outlet',
                'submitter',
                'reviewer',
            ]);

            $submitter = $lockedApproval->submitter;

            if ($submitter) {

                    $submitter->notify(
                        new CompletionApprovalNotification(
                            $lockedApproval
                        )
                    );

                }
        });
    }

    private function hasUnfinishedLinkedWork(Ticket $ticket, CompletionApproval $approval): bool 
    {
        $hasUnfinishedVisit = $ticket->visits()

            ->when(
                $approval->visit_id !== null,
                fn ($query) => $query->where(
                    'id',
                    '!=',
                    $approval->visit_id
                )
            )

            ->where(function ($query) {

                $query->whereNull('status')

                    ->orWhereNotIn('status', [
                        'Finished',
                        'Cancelled',
                    ]);

            })
            ->exists();

        $hasOtherPendingApproval = $ticket
            ->completionApprovals()
            ->where('id', '!=', $approval->id)
            ->where(
                'status',
                CompletionApproval::STATUS_PENDING
            )
            ->exists();

        return $hasUnfinishedVisit
            || $hasOtherPendingApproval;
    }

    public function submit(Request $request, Visit $visit)
    {
        // Validasi role
        abort_unless(
            $request->user()->hasAnyRole([
                'admin',
                'admin1',
                'superadmin',
            ]),
            403
        );

        $validated = $request->validate([
            'completion_notes' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ]);

        DB::transaction(function () use ($request, $visit, $validated) {

            // Lock data Visit
            $visit = Visit::query()
                ->lockForUpdate()
                ->findOrFail($visit->id);

            // Validasi status Visit
            if ($visit->status !== 'InProgress') {
                throw ValidationException::withMessages([
                    'completion' => 'Only InProgress visits can be submitted.',
                ]);
            }

            // Cegah pengajuan approval ganda
            $hasPendingApproval = CompletionApproval::query()
                ->where('visit_id', $visit->id)
                ->where('status', 'Pending')
                ->exists();

            if ($hasPendingApproval) {
                throw ValidationException::withMessages([
                    'completion' => 'This visit already has a pending approval.',
                ]);
            }

            $ticket = null;

            // Jika Visit memiliki Ticket
            if ($visit->ticket_id) {

                $ticket = Ticket::query()
                    ->lockForUpdate()
                    ->findOrFail($visit->ticket_id);

                // Validasi status Ticket
                if ($ticket->status !== 'InProgress') {
                    throw ValidationException::withMessages([
                        'completion' => 'The linked ticket must be InProgress.',
                    ]);
                }

                // Cegah Ticket memiliki approval Pending lainnya
                $hasPendingTicketApproval = CompletionApproval::query()
                    ->where('ticket_id', $ticket->id)
                    ->where('status', 'Pending')
                    ->exists();

                if ($hasPendingTicketApproval) {
                    throw ValidationException::withMessages([
                        'completion' => 'The linked ticket already has a pending approval.',
                    ]);
                }
            }

            // Buat record Completion Approval
            CompletionApproval::create([
                'visit_id' => $visit->id,
                'ticket_id' => $ticket?->id,
                'submitted_by' => $request->user()->id,
                'submitted_at' => now(),
                'status' => 'Pending',
                'completion_notes' => $validated['completion_notes'] ?? null,
            ]);

            // Update status Visit
            $visit->update([
                'status' => 'Pending',
            ]);

            // Update status Ticket jika tersedia
            if ($ticket) {
                $ticket->update([
                    'status' => 'Pending',
                    'edited_by' => $request->user()->id,
                ]);
            }
        });

        return redirect()
            ->route('visits.detail', $visit->id)
            ->with(
                'success',
                'Completion submitted successfully. Waiting for approval.'
            );
    }
}