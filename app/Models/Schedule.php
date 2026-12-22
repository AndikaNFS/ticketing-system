<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Schedule extends Model
{
    public const STATUSES = ['Work', 'Off', 'Izin', 'Sakit', 'Cuti', 'Libur Nasional'];

    protected $fillable = [
        'employee_id', 'date', 'status', 'remarks',
        'shift_code', 'duty_note', 'duty_start', 'duty_end',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
