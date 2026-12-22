<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Employee;
use App\Models\Schedule;
use App\Support\ScheduleLabel;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

trait SavesWeeklySchedule
{
    public function store(Request $request, $id)
    {
        $this->authorizeEditor();
        $employee = Employee::findOrFail($id);
        $rows = $request->input('schedule');
        if (!is_array($rows) || !$rows || count($rows) > 7) {
            throw ValidationException::withMessages(['schedule' => 'Pilih 1 sampai 7 tanggal.']);
        }

        $week = null;
        $rules = ['bulan' => ['nullable', 'date_format:Y-m']];
        foreach ($rows as $date => $row) {
            if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)
                || !checkdate((int) substr($date, 5, 2), (int) substr($date, 8), (int) substr($date, 0, 4))
                || !is_array($row)) {
                throw ValidationException::withMessages(['schedule' => 'Tanggal jadwal tidak valid.']);
            }
            $start = CarbonImmutable::parse($date)->startOfWeek(CarbonImmutable::SATURDAY)->toDateString();
            $week ??= $start;
            if ($start !== $week) {
                throw ValidationException::withMessages(['schedule' => 'Tanggal harus dalam satu minggu Sabtu–Jumat.']);
            }

            $key = "schedule.$date";
            $rules["$key.status"] = ['required', 'string', Rule::in(Schedule::STATUSES)];
            $rules["$key.remarks"] = ['sometimes', 'nullable', 'string', 'max:255'];
            $rules["$key.shift_code"] = ['nullable', 'string', Rule::in(array_keys(ScheduleLabel::SHIFTS))];
            $rules["$key.on_duty"] = ['required', 'boolean'];
            $active = in_array($row['on_duty'] ?? null, [true, 1, '1'], true);
            if ($active) {
                $rules["$key.duty_note"] = ['nullable', 'string', 'max:150'];
                $rules["$key.duty_start"] = ['required', 'date_format:H:i'];
                $rules["$key.duty_end"] = ['required', 'date_format:H:i', "after:$key.duty_start"];
            }
        }

        $data = $request->validate($rules, [
            'schedule.*.duty_end.after' => 'Jam selesai piket harus setelah jam mulai pada hari yang sama.',
            'schedule.*.duty_note.nullable' => 'Isi keterangan piket.',
            'schedule.*.duty_start.required' => 'Isi jam mulai piket.',
            'schedule.*.duty_end.required' => 'Isi jam selesai piket.',
        ]);

        DB::transaction(function () use ($employee, $data) {
            Employee::whereKey($employee->getKey())->lockForUpdate()->firstOrFail();
            foreach ($data['schedule'] as $date => $row) {
                $record = Schedule::firstOrNew(['employee_id' => $employee->id, 'date' => $date]);
                $record->status = $row['status'];
                if (array_key_exists('remarks', $row)) {
                    $record->remarks = $row['remarks'];
                }
                $record->shift_code = $row['status'] === 'Work' ? ($row['shift_code'] ?? null) : null;
                // $record->duty_note = $row['on_duty'] ? $row['duty_note'] : null;
                $record->duty_start = $row['on_duty'] ? $row['duty_start'] : null;
                $record->duty_end = $row['on_duty'] ? $row['duty_end'] : null;
                $record->save();
            }
        });

        $month = $data['bulan'] ?? CarbonImmutable::parse($week)->addDays(3)->format('Y-m');
        return redirect()->route('schedules.index', ['bulan' => $month])
            ->with('Success', 'Jadwal berhasil disimpan.');
    }
}
