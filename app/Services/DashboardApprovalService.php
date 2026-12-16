<?php

namespace App\Services;

use App\Models\CompletionApproval;
use App\Models\Ticket;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DashboardApprovalService
{
    /** Inclusive start, exclusive end. Null bounds mean all dates. */
    public function dateRange(Request $request): array
    {
        $input = $request->validate([
            'filter' => ['nullable', 'in:week,month'],
            'month' => ['nullable', 'date_format:Y-m'],
            'week' => ['nullable', 'regex:/^\d{4}-W(0[1-9]|[1-4][0-9]|5[0-3])$/'],
        ]);
        $now = CarbonImmutable::now(config('app.timezone'));

        if (($input['filter'] ?? null) === 'month') {
            $month = $input['month'] ?? $now->format('Y-m');
            $start = CarbonImmutable::createFromFormat('!Y-m', $month, $now->getTimezone());
            return [$start, $start->addMonth()];
        }

        if (($input['filter'] ?? null) === 'week') {
            $week = $input['week'] ?? $now->format('o-\\WW');
            [$year, $number] = explode('-W', $week);
            $start = $now->setISODate((int) $year, (int) $number, 1)->startOfDay();
            if ($start->format('o-\\WW') !== $week) {
                throw ValidationException::withMessages(['week' => 'Invalid ISO week.']);
            }
            return [$start, $start->addWeek()];
        }
        return [null, null];
    }

    /** Optional base queries MUST include the user's visibility restrictions, if any.
     * Supply unpaginated, ungrouped builders without date/status filters.
     */
    public function build(
        ?CarbonInterface $start = null,
        ?CarbonInterface $end = null,
        ?Builder $approvalBase = null,
        ?Builder $ticketBase = null
    ): array {
        $query = $approvalBase ? clone $approvalBase : CompletionApproval::query();
        $tickets = $ticketBase ? clone $ticketBase : Ticket::query();

        if ($start !== null && $end !== null) {
            $query->where('submitted_at', '>=', $start)->where('submitted_at', '<', $end);
            $tickets->where('date_finish', '>=', $start)->where('date_finish', '<', $end);
        }

        $counts = (clone $query)->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')->pluck('total', 'status');
        $pending = (int) ($counts['Pending'] ?? 0);
        $approved = (int) ($counts['Approved'] ?? 0);
        $rejected = (int) ($counts['Rejected'] ?? 0);
        $reviewed = $approved + $rejected;

        $typeCounts = [
            (clone $query)->whereNull('visit_id')->whereNotNull('ticket_id')->count(),
            (clone $query)->whereNotNull('visit_id')->whereNull('ticket_id')->count(),
            (clone $query)->whereNotNull('visit_id')->whereNotNull('ticket_id')->count(),
        ];

        $reviewRows = (clone $query)->whereIn('status', ['Approved', 'Rejected'])
            ->whereNotNull('submitted_at')->whereNotNull('reviewed_at')
            ->whereColumn('reviewed_at', '>=', 'submitted_at')
            ->select(['id', 'submitted_at', 'reviewed_at'])->reorder()->lazyById(500);
        [$reviewMinutes, $reviewCount] = $this->averageMinutes($reviewRows, 'submitted_at', 'reviewed_at');

        $workRows = $tickets->where('status', 'Done')
            ->whereNotNull('start_date')->whereNotNull('date_finish')
            ->whereColumn('date_finish', '>=', 'start_date')
            ->select(['id', 'start_date', 'date_finish'])->reorder()->lazyById(500);
        [$workMinutes, $workCount] = $this->averageMinutes($workRows, 'start_date', 'date_finish');

        return [
            'summary' => ['total' => (int) $counts->sum(), 'pending' => $pending,
                'approved' => $approved, 'rejected' => $rejected],
            'approval_rate' => $reviewed ? round($approved / $reviewed * 100, 1) : null,
            'average_review_minutes' => $reviewMinutes,
            'average_work_minutes' => $workMinutes,
            'valid_review_count' => $reviewCount,
            'valid_work_count' => $workCount,
            'types' => ['labels' => ['Ticket Only', 'Visit Only', 'Visit + Ticket'], 'series' => $typeCounts],
        ];
    }

    private function averageMinutes(iterable $rows, string $from, string $to): array
    {
        $seconds = 0;
        $count = 0;
        foreach ($rows as $row) {
            if (!$row->{$from} || !$row->{$to}) continue;
            $delta = $row->{$to}->getTimestamp() - $row->{$from}->getTimestamp();
            if ($delta < 0) continue;
            $seconds += $delta;
            $count++;
        }
        return [$count ? round($seconds / $count / 60, 1) : null, $count];
    }
}
