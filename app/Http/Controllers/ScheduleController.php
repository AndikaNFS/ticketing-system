<?php

namespace App\Http\Controllers;

use App\Exports\WeeklySupportExport;
use App\Http\Controllers\Concerns\SavesWeeklySchedule;
use App\Models\Employee;
use App\Models\Schedule;
use App\Support\ScheduleLabel;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ScheduleController extends Controller
{
    use SavesWeeklySchedule;

    private function authorizeEditor(): void
    {
        abort_unless(auth()->user()?->hasAnyRole(['superadmin', 'admin1', 'admin']), 403);
    }

    private function month(Request $request): string
    {
        return $request->validate(['bulan' => ['sometimes', 'date_format:Y-m']])['bulan']
            ?? now()->format('Y-m');
    }

    private function weeks(string $bulan): array
    {
        $first = CarbonImmutable::parse($bulan.'-01');
        $weeks = [];
        for ($start = $first->startOfWeek(CarbonImmutable::SATURDAY);
             $start->lte($first->endOfMonth()); $start = $start->addWeek()) {
            $weeks[] = [
                'start' => $start, 'end' => $start->addDays(6),
                'dates' => collect(range(0, 6))->map(fn ($n) => $start->addDays($n)->locale('id')),
            ];
        }
        return $weeks;
    }

    public function index(Request $request)
    {
        $bulan = $this->month($request);
        $weeks = $this->weeks($bulan);
        $range = [$weeks[0]['start']->toDateString(), end($weeks)['end']->toDateString()];
        $employees = Employee::active()->where('name', '!=', 'All')
            ->with(['schedules' => fn ($q) => $q->whereBetween('date', $range)])->get();
        foreach ($employees as $employee) {
            $employee->setRelation('schedules', $employee->schedules->toBase()->keyBy('date'));
        }
        $canEdit = auth()->user()?->hasAnyRole(['superadmin', 'admin1', 'admin']);
        return view('admin.schedules.index', compact('bulan', 'weeks', 'employees', 'canEdit'));
    }

    public function showMonth(Request $request)
    {
        return $this->index($request);
    }

    public function create()
    {
        return redirect()->route('schedules.index');
    }

    private function weeklyView($id, $start_date, string $view)
    {
        $employee = Employee::findOrFail($id);
        $day = $start_date ?: now()->toDateString();
        validator(['date' => $day], ['date' => 'required|date_format:Y-m-d'])->validate();
        $start = CarbonImmutable::parse($day)->startOfWeek(CarbonImmutable::SATURDAY);
        $end = $start->addDays(6);
        $bulan = request()->has('bulan') ? $this->month(request()) : $start->addDays(3)->format('Y-m');
        $dates = collect(range(0, 6))->map(fn ($n) => $start->addDays($n)->locale('id'));
        $existing = $employee->schedules()->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->get()->keyBy('date');
        return view('admin.schedules.'.$view, compact('employee', 'dates', 'existing', 'start', 'end', 'bulan'));
    }

    public function show($id, $start_date = null)
    {
        return $this->weeklyView($id, $start_date, 'detail');
    }

    public function edit($id, $start_date = null)
    {
        $this->authorizeEditor();
        return $this->weeklyView($id, $start_date, 'edit');
    }

    public function update(Request $request, string $id)
    {
        abort(405);
    }

    public function destroy(string $id)
    {
        abort(405);
    }

    public function exportPdf(Request $request)
    {
        $bulan = $this->month($request);
        $schedules = $this->getScheduleData($bulan);
        return Pdf::loadView('admin.schedules.exports.weekly-support', compact('bulan', 'schedules'))
            ->setPaper('a4', 'landscape')->download("jadwal-it-support-$bulan.pdf");
    }

    public function exportExcel(Request $request)
    {
        $bulan = $this->month($request);
        return Excel::download(new WeeklySupportExport($this->getScheduleData($bulan)), "jadwal-it-support-$bulan.xlsx");
    }

    public function getScheduleData($bulan)
    {
        $month = CarbonImmutable::parse($bulan.'-01');
        $records = Schedule::with('employee')
            ->whereBetween('date', [$month->toDateString(), $month->endOfMonth()->toDateString()])
            ->orderBy('employee_id')->orderBy('date')->get()->toBase()->groupBy('employee_id')
            ->map(fn ($rows) => $rows->keyBy('date'));
        $result = [];
        foreach ($this->weeks($bulan) as $week) {
            $dates = $week['dates']->filter(fn ($date) => $date->format('Y-m') === $bulan)
                ->map(fn ($date) => $date->toDateString())->values()->all();
            $employees = [];
            foreach ($records as $rows) {
                $employee = $rows->first()->employee;
                if (!$employee) {
                    continue;
                }
                $selected = $rows->only($dates);
                $employees[] = [
                    'name' => $employee->name, 'position' => $employee->position,
                    'days' => array_map(fn ($day) => ScheduleLabel::text($rows->get($day)), $dates),
                    'total_work' => $selected->where('status', 'Work')->count(),
                    'total_off' => $selected->where('status', 'Off')->count(),
                    'remarks' => $selected->pluck('remarks')->filter(fn ($v) => filled($v))->unique()->implode(', '),
                ];
            }
            $result[] = [
                'start' => $week['start']->format('d M'), 'end' => $week['end']->format('d M'),
                'dates' => $dates, 'employees' => $employees,
            ];
        }
        return $result;
    }
}
