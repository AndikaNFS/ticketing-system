<?php

namespace App\Http\Controllers;

use App\Models\CompletionApproval;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    // ==========================================
    // 1. ALL NOTIFICATIONS
    // ==========================================

    public function index(Request $request)
    {
        $user = $request->user();

        $filter = $request->input('filter', 'all');

        if (!in_array($filter, ['all', 'unread', 'read'], true)) {
            $filter = 'all';
        }

        $query = $user->notifications();

        if ($filter === 'unread') {
            $query->whereNull('read_at');
        }

        if ($filter === 'read') {
            $query->whereNotNull('read_at');
        }

        $notifications = $query
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'all' => $user->notifications()->count(),

            'unread' => $user->unreadNotifications()->count(),

            'read' => $user->readNotifications()->count(),
        ];

        return view('notifications.index', compact(
            'notifications',
            'filter',
            'summary'
        ));
    }


    // ==========================================
    // 2. MARK AS READ & REDIRECT
    // ==========================================

    public function open(Request $request, string $id)
    {
        $user = $request->user();

        // Hanya notifikasi milik user login
        $notification = $user->notifications()
            ->whereKey($id)
            ->firstOrFail();

        $data = $notification->data;

        $notification->markAsRead();

        if (($data['event'] ?? null) === 'completion_approval') {

            // ==========================================
            // GET APPROVAL
            // ==========================================

            $approval = CompletionApproval::with([
                'visit',
                'ticket',
            ])->find($data['approval_id'] ?? null);


            // ==========================================
            // VALIDATE APPROVAL TARGET
            // ==========================================

            if (
                !$approval
                || (!$approval->visit && !$approval->ticket)
            ) {

                return redirect()
                    ->route('notifications.index')
                    ->with(
                        'warning',
                        'The related completion request is no longer available.'
                    );

            }

            $status = $data['status'] ?? null;


            // ==========================================
            // PENDING APPROVAL
            // ==========================================

            if ($status === 'Pending') {

                if (!$user->canReviewCompletionApproval()) {

                    return redirect()
                        ->route('notifications.index')
                        ->with(
                            'warning',
                            'You do not have access to review this request.'
                        );

                }

                return redirect()->route(
                    'completion-approvals.show',
                    $approval->id
                );

            }


            // ==========================================
            // APPROVED / REJECTED
            // ==========================================

            if (in_array(
                $status,
                ['Approved', 'Rejected'],
                true
            )) {

                abort_unless(
                    (int) $approval->submitted_by
                        === (int) $user->id,
                    403
                );

                // Ticket Only
                if (
                    (
                        $approval->isTicketOnly()

                        || $approval->isLinkedTicketFinalization()
                    )

                    && $approval->ticket
                ) {

                    return redirect()->route(
                        'tickets.detail',
                        $approval->ticket_id
                    );

                }

                // Visit Only / Visit + Ticket
                if ($approval->visit) {

                    return redirect()->route(
                        'visits.detail',
                        $approval->visit_id
                    );

                }

            }

        }

        return redirect()->route('notifications.index');
    }

    // ==========================================
    // 3. MARK ALL AS READ
    // ==========================================

    public function markAllAsRead(Request $request)
    {
        $request->user()
            ->unreadNotifications()
            ->update([
                'read_at' => now(),
            ]);

        // AJAX Request
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'All notifications have been marked as read.',
            ]);
        }

        // Normal From Requuest
        return back()->with(
            'success',
            'All notifications have been marked as read.'
        );
    }

    public function latest(Request $request)
    {
        $user = $request->user();

        $unreadCount = $user
            ->unreadNotifications()
            ->count();

        $latestNotifications = $user
            ->notifications()
            ->latest('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $html = view('notifications.dropdown-content', [
            'unreadCount' => $unreadCount,
            'latestNotifications' => $latestNotifications,
        ])->render();

        return response()->json([
            'unread_count' => $unreadCount,
            'html' => $html,
        ])->header(
            'Cache-Control',
            'private, no-store'
        );
    }
}