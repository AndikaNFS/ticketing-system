<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CompletionApproval extends Model
{
    public const STATUS_PENDING = "Pending";
    public const STATUS_APPROVED = "Approved";
    public const STATUS_REJECTED = "Rejected";

    public const TICKET_ACTION_CONTINUE = 'continue';
    public const TICKET_ACTION_COMPLETE = 'complete';

    public const TYPE_VISIT_TICKET = 'Visit + Ticket';
    public const TYPE_VISIT_ONLY = 'Visit Only';
    public const TYPE_TICKET_ONLY = 'Ticket Only';

    public const REQUEST_KIND_STANDARD = 'standard';

    public const REQUEST_KIND_LINKED_FINALIZATION =
        'linked_ticket_finalization';

    public const TYPE_LINKED_FINALIZATION =
    'Linked Ticket Finalization';

    protected $fillable = [
        'visit_id',
        'ticket_id',
        'submitted_by',
        'submitted_at',
        'status',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
        'completion_notes',
        'ticket_completion_action',
        'request_kind',
        'work_completed_at',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'work_completed_at' => 'datetime',
    ];

    public function visit()
    {
        return $this->belongsTo(Visit::class);
    }

    public function ticket()
    {
        return $this->belongsTo(Ticket::class);
    }

    public function submitter()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopePending(Builder $query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeApproved(Builder $query)
    {
        return $query->where('status', self::STATUS_APPROVED);
    }
    
    public function scopeRejected(Builder $query)
    {
        return $query->where('status', self::STATUS_REJECTED);
    }

    public function getApprovalTypeAttribute(): string
    {
        if ($this->isLinkedTicketFinalization()) {

            return self::TYPE_LINKED_FINALIZATION;

        }

        if ($this->isVisitTicket()) {

            return self::TYPE_VISIT_TICKET;

        }

        if ($this->isVisitOnly()) {

            return self::TYPE_VISIT_ONLY;

        }

        if ($this->isTicketOnly()) {

            return self::TYPE_TICKET_ONLY;

        }

        return 'Unknown';
    }

    public function isTicketOnly(): bool
    {
        return ($this->request_kind ?? self::REQUEST_KIND_STANDARD)
                === self::REQUEST_KIND_STANDARD

            && $this->visit_id === null

            && $this->ticket_id !== null;
    }

    public function isVisitOnly(): bool
    {
        return $this->visit_id !== null
            && $this->ticket_id === null;
    }

    public function isVisitTicket(): bool
    {
        return $this->visit_id !== null
            && $this->ticket_id !== null;
    }

    public function isLinkedTicketFinalization(): bool
    {
        return $this->request_kind
                === self::REQUEST_KIND_LINKED_FINALIZATION

            && $this->visit_id === null

            && $this->ticket_id !== null;
    }

    protected static function booted(): void
    {
        static::saving(function (CompletionApproval $approval) {

            if (
                $approval->visit_id === null
                && $approval->ticket_id === null
            ) {

                throw ValidationException::withMessages([
                    'approval' =>
                        'A completion approval must have a visit or ticket.',
                ]);

            }

            if (
                $approval->request_kind
                    === self::REQUEST_KIND_LINKED_FINALIZATION
            ) {

                if (
                    !$approval->isLinkedTicketFinalization()
                    || !$approval->work_completed_at
                ) {

                    throw ValidationException::withMessages([

                        'approval' =>
                            'Linked ticket finalization requires a valid ticket and work completion date.',

                    ]);

                }

            }

        });
    }



}
