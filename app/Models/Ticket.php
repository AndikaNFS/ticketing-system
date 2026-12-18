<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    protected $fillable = [
        'ticketing', 
        'problem', 
        'outlet',
        'outlet_id',
        'status', 
        'employee_id', 
        'date_finish',
        'start_date',
        'lama_pengerjaan',
        'user',
        'description',
        'edited_by',
    ];

    protected $casts = [
        'start_date' => 'datetime',
        'date_finish' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function visits()
    {
        return $this->hasMany(Visit::class);
    }

    public function images()
    {
        return $this->hasMany(Image::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }

    public function editor()
    {
        return $this->belongsTo(User::class, 'edited_by');
    }

    public function scopeFilterStatus($query, $status)
    {
        if ($status && in_array($status, ['Open', 'InProgress', 'Pending', 'Done', 'Cancel'])) {
            return $query->where('status', $status);
        }
        return $query;
    }

    public function completionApprovals()
    {
        return $this->hasMany(CompletionApproval::class)->orderByDesc('submitted_at')->orderByDesc('id');
    }

    public function isPendingApproval(): bool
    {
        return $this->status === 'Pending';
    }

    public function requiresCompletionApproval(): bool
    {
        return $this->visits()->exists() || $this->completionApprovals()->exists();
    }

    public function latestCompletionApproval()
    {
        return $this->hasOne(CompletionApproval::class)
            ->latestOfMany('submitted_at');
    }

    public function hasLinkedVisits(): bool
    {
        return $this->visits()->exists();
    }

    public function hasPendingCompletionApproval(): bool
    {
        return $this->completionApprovals()
            ->where(
                'status',
                CompletionApproval::STATUS_PENDING
            )
            ->exists();
    }

    public function canSubmitStandaloneCompletion(): bool
    {
        return $this->status === 'InProgress'

            && !$this->hasLinkedVisits()

            && !$this->hasPendingCompletionApproval();
    }

    public function canSubmitLinkedFinalization(): bool
    {
        return static::query()
            ->whereKey($this->id)
            ->readyForLinkedFinalization()
            ->exists();
    }

    // ==========================================
    // READY FOR LINKED TICKET FINALIZATION
    // ==========================================

    public function scopeReadyForLinkedFinalization( Builder $query ): Builder 
    {
        return $query

            // Ticket masih dalam pengerjaan
            ->where('status', 'InProgress')

            // Minimal memiliki satu Visit Finished
            ->whereHas('visits', function ($query) {

                $query->where('status', 'Finished');

            })

            // Tidak memiliki Visit yang belum selesai
            ->whereDoesntHave('visits', function ($query) {

                $query->where(function ($query) {

                    $query->whereNull('status')

                        ->orWhereNotIn('status', [
                            'Finished',
                            'Cancelled',
                        ]);

                });

            })

            // Tidak memiliki approval yang sedang Pending
            ->whereDoesntHave(
                'completionApprovals',
                function ($query) {

                    $query->where(
                        'status',
                        CompletionApproval::STATUS_PENDING
                    );

                }
            );

    }

    public function scopeReadyForTicketOnlyCompletion(Builder $query): Builder 
    {
        return $query

            ->where('status', 'InProgress')

            ->whereDoesntHave('visits')

            ->whereDoesntHave(
                'completionApprovals',
                function ($query) {

                    $query->where(
                        'status',
                        CompletionApproval::STATUS_PENDING
                    );

                }
            );
    }
    
}
