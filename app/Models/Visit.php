<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Visit extends Model
{
    protected $fillable = [
        'pic',
        'employee_id',
        'tanggal_visit',
        'ticket_id',
        'outlet_id',
        'status',
        'description',
    ];

    protected $casts = [
        'tanggal_visit' => 'datetime',
    ];

    public function outlet() {
        return $this->belongsTo(Outlet::class);
    }
    public function ticket() {
        return $this->belongsTo(Ticket::class);
    }
    public function images()
    {
        return $this->hasMany(ImageVisit::class);
    }
    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }
    
    public function completionApprovals()
    {
        return $this->hasMany(CompletionApproval::class)->orderbyDesc('submitted_at')->orderbyDesc('id');
    }

    public function latestCompletionApproval()
    {
        return $this->hasOne(CompletionApproval::class)->latestOfMany('submitted_at');
    }
}
