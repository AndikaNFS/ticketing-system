<?php

namespace App\Http\Controllers;

use App\Exports\TicketsExport;
use App\Models\CompletionApproval;
use App\Models\Employee;
use App\Models\Image;
use App\Models\Outlet;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\CompletionApprovalNotification;
use App\Services\WhatsappService;
use Barryvdh\DomPDF\Facade\Pdf as FacadePdf;
// use PDF;
// use Barryvdh\DomPDF\PDF;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

// use Carbon\Carbon;

class TicketController extends Controller
{
    /**
     * Display a listing of the resource.
     */

    public function index(Request $request)
    {
        $status     = $request->query('status');
        $search     = $request->input('search');
        $startDate  = $request->input('start_date');
        $endDate    = $request->input('end_date');
        $outlet_id  = $request->input('outlet_id');
        $employee_id    = $request->input('employee_id');
        $specialOutlet = Outlet::find(22);
        $user = Auth::user(); // ambil dari user login


        $tickets = Ticket::query();

        // Filter status
        if ($status) {
            $tickets->where('status', $status);
        }

        // Filter outlet
        if ($outlet_id) {
            $tickets->where('outlet_id', $outlet_id);
        }

        // Filter IT Name
        if ($employee_id) {
            $tickets->where('employee_id', $employee_id->name);
        }

        // Filter pencarian bebas
        if ($search) {
            $tickets->where(function ($q) use ($search) {
                $q->where('ticketing', 'like', "%{$search}%")
                //   ->orWhere('employee_id', 'like', "%{$search}%")
                ->orWhere('problem', 'like', "%{$search}%")
                ->orWhereHas('outlet', function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%");
                })
                ->orWhereHas('employee', function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%");
                });
            });
        }

            // Filter by date range
        if ($request->filled('start') && $request->filled('end')) {
            $tickets->whereBetween('created_at', [
                $request->start,
                $request->end
            ]);
        }

        // Filter tanggal
        // if ($startDate && $endDate) {
        //     try {
        //         $start = Carbon::createFromFormat('Y-m-d', $startDate)->startOfDay();
        //         $end = Carbon::createFromFormat('Y-m-d', $endDate)->endOfDay();

        //         $tickets->whereBetween('created_at', [$start, $end]);
        //     } catch (\Exception $e) {
        //         return back()->with('error', 'Format tanggal tidak valid');
        //     }
        // }

        // Ambil data terakhir setelah semua filter
        $tickets = $tickets->orderBy('created_at', 'desc')->paginate(10)->withQueryString();

        // Data tambahan untuk filter dropdown
        // $outlets   = Outlet::whereNotIn('id', [22, 23, 24])->orderBy('name')->get();
        $outlets   = Outlet::whereNotIn('id', [22, 40, 41])->orderBy('name')->get();

        return view('tickets.index', compact('tickets', 'status', 'outlets', 'search', 'startDate', 'endDate', 'employee_id', 'outlet_id', 'specialOutlet', 'user'));
    }



    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        $specialOutlet = Outlet::find(22);
        // $outlets   = Outlet::whereNotIn('id', [22, 23, 24])->orderBy('name')->get();
        $outlets   = Outlet::whereNotIn('id', [22, 40, 41])->orderBy('name')->get();

        $user = Auth::user(); // ambil dari user login
        // dd($request->all());
        
        return view('tickets.create', compact('outlets','specialOutlet', 'user'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            // 'ticketing' => 'required|string|max:255',
            'problem' => 'required|string|max:255',
            // 'outlet' => 'nullable|string|max:255',
            'outlet_id' => 'required|exists:outlets,id',
            'status' => 'required|in:Open',
            'employee_id' => 'nullable|exists:employees,id',
            'date_finish' => 'nullable|string|max:255',
            'start_date' => 'nullable|string|max:255',
            'user' => 'required|string|max:50',
            'lama_pengerjaan' => 'nullable|string|max:225',
            'description' => 'nullable|string|max:225',
            'images.*' => 'file|mimes:jpg,jpeg,png,mp4|max:20480',
        ]);

         // Generate nomor tiket: "TICK-YYYYMMDD-XXX"
        $latestTicket = Ticket::latest()->first();
        $nextNumber = $latestTicket ? ((int)substr($latestTicket->ticketing, -3)) + 1 : 1;
        $ticketNumber = 'RR-' . date('Ymd') . '-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
        // dd($request->all());


        $ticket = Ticket::create([
            'ticketing' => $ticketNumber,
            'problem' => $request->problem,
            // 'outlet' => $request->outlet,
            'outlet_id' => $request->outlet_id,
            'status' => 'Open',
            'user' => $request->user,
            'employee_id' => null,
            'date_finish' => null,
            'start_date' => null,
            'lama_pengerjaan' => null,
            'description' => null,
            'images.*' => null, 
        ]);

        

        if ($ticket->date_finish) {
            $start = $ticket->created_at;
            $end = $ticket->date_finish;
            $ticket->lama_pengerjaan = $start->diffInDays($end);
            $ticket->save();
        }

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                $path =$file->store('ticket_images', 'public');
                 
                $ticket->images()->create([
                    'path' => $path,
                ]);
            }
        }

        return redirect()->route('tickets.index')->with('success', 'Data berhasil disimpan!');
    
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        // $ticket = Ticket::findOrFail($id);
        $ticket = Ticket::with([
            'outlet', 'employee', 'images', 
            'visits.employee', 
            'visits.outlet',
            'completionApprovals.submitter',
            'completionApprovals.reviewer',
            'completionApprovals.visit',  
            'completionApprovals.ticket',
        ])
        ->where('id', $id)
        ->get();
        
        // $ticket = Ticket::where('id', $id)->first();
        // $ticket = Ticket::findOrFail($id);
        // $employees= Employee::where('id', $id)->get();
        $edit = Ticket::with('editor')->findOrFail($id);

        return view('tickets.detail', compact('ticket', 'edit'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        // $ticket = Ticket::findOrFail($id);
        $ticket = Ticket::with([
            'latestCompletionApproval.submitter',
            'latestCompletionApproval.reviewer',
        ])->withExists(['visits'])->findOrFail($id);
        // $outlets   = Outlet::whereNotIn('id', [22, 23, 24])->orderBy('name')->get();
        $outlets   = Outlet::whereNotIn('id', [40, 41])->orderBy('name')->get();
        $employees = Employee::active()->get();
        // $employees = Employee::all()->where('name', '!=', 'All');

        // Cek apakah ini edit pertama kali
        if (!session()->has('edit_step_'.$id)) {
            session(['edit_step_'.$id => 1]); // Set edit pertama
        }

        return view('tickets.edit', compact('ticket', 'outlets', 'employees'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Ticket $ticket, $id)
    {
        $validated = $request->validate([
            'ticketing' => 'required|string|max:255',
            'problem' => 'required|string|max:255',
            'outlet_id' => 'required|exists:outlets,id',
            'employee_id' => 'required|exists:employees,id',

            'status' => 'required|in:Open,InProgress,Done,Cancel',

            'date_finish' => 'required_if:status,Done|nullable|date|after_or_equal:start_date',
            'start_date' => 'required_if:status,Done|nullable|date',
            'description' => 'nullable|string|max:255',
            'action' => 'nullable|in:save,submit_completion',
            'completion_notes' => 'nullable|string|max:5000',

            'images' => 'nullable|array',
            'images.*' => 'nullable|file|mimes:jpeg,png,jpg,mp4|max:20480',
        ]);

        $action = $validated['action'] ?? 'save';
        $submitCompletion = $action === 'submit_completion';

        $storedPaths = [];

        try {

            $ticket = DB::transaction(function () use (
                $request,
                $validated,
                $id,
                $submitCompletion,
                &$storedPaths
            ) {

                $ticket = Ticket::query()
                    ->lockForUpdate()
                    ->findOrFail($id);

                // ==========================================
                // 1. PROTEKSI TICKET PENDING
                // ==========================================

                if ($ticket->status === 'Pending' 
                    || $ticket->hasPendingCompletionApproval()) {
                    throw ValidationException::withMessages([
                        'status' => 'This ticket is waiting for approval and cannot be edited.',
                    ]);
                }

                // ==========================================
                // PROTECT FINALIZED TICKET
                // ==========================================

                $hasApprovedFinalization = $ticket
                    ->completionApprovals()
                    ->where(
                        'request_kind',
                        CompletionApproval::REQUEST_KIND_LINKED_FINALIZATION
                    )
                    ->where(
                        'status',
                        CompletionApproval::STATUS_APPROVED
                    )
                    ->exists();

                if (
                    $ticket->status === 'Done'
                    && $hasApprovedFinalization
                ) {

                    throw ValidationException::withMessages([

                        'status' =>
                            'This ticket has been finalized and cannot be edited.',

                    ]);

                }

                // ==========================================
                // 2. PROTEKSI HAK AKSES STATUS
                // ==========================================

                if (
                    $validated['status'] !== $ticket->status
                    && in_array($validated['status'], ['Done', 'Cancel'])
                    && !$request->user()->hasAnyRole([
                        'admin1',
                        'superadmin',
                    ])
                ) {
                    throw ValidationException::withMessages([
                        'status' => 'You are not allowed to select this status.',
                    ]);
                }

                // ==========================================
                // VALIDATE TICKET COMPLETION SUBMISSION
                // ==========================================

                if ($submitCompletion) {

                    // Validate user role
                    abort_unless(
                        $request->user()->canSubmitCompletionRequest(),
                        403,
                        'You are not authorized to submit completion requests.'
                    );

                    // Ticket harus InProgress
                    if ($ticket->status !== 'InProgress') {

                        throw ValidationException::withMessages([
                            'status' =>
                                'Only tickets with InProgress status can submit completion.',
                        ]);

                    }

                    // Status pada form juga harus InProgress
                    if ($validated['status'] !== 'InProgress') {

                        throw ValidationException::withMessages([
                            'status' =>
                                'The ticket status must remain InProgress before submission.',
                        ]);

                    }

                    // Ticket dengan Visit harus submit melalui Visit
                    if ($ticket->hasLinkedVisits()) {

                        throw ValidationException::withMessages([
                            'ticket' =>
                                'This ticket has linked visits. Please submit completion through the Visit module.',
                        ]);

                    }

                    // Prevent double submission
                    if ($ticket->hasPendingCompletionApproval()) {

                        throw ValidationException::withMessages([
                            'approval' =>
                                'This ticket already has a pending completion request.',
                        ]);

                    }

                    $submittedAt = now();

                    // Validate Start Date
                    $startDate = array_key_exists('start_date', $validated)
                        ? $validated['start_date']
                        : $ticket->start_date;

                    if (!$startDate) {

                        throw ValidationException::withMessages([
                            'start_date' =>
                                'Start Date is required before submitting completion.',
                        ]);

                    }

                    if (
                        \Illuminate\Support\Carbon::parse($startDate)
                            ->gt($submittedAt)
                    ) {

                        throw ValidationException::withMessages([
                            'start_date' =>
                                'Start Date cannot be later than the submission time.',
                        ]);

                    }

                }

                // ==========================================
                // 3. TICKET TERHUBUNG DENGAN VISIT
                // ==========================================

                if (
                    $validated['status'] === 'Done'
                    && $ticket->status !== 'Done'
                ) {
                    throw ValidationException::withMessages([
                        'status' => 'This ticket must be completed through Visit Completion Approval.',
                    ]);
                }

                // ==========================================
                // 4. HITUNG DURASI PENGERJAAN
                // ==========================================

                $startDate = !empty($validated['start_date'])
                    ? Carbon::parse($validated['start_date'])
                    : null;

                $dateFinish = !empty($validated['date_finish'])
                    ? Carbon::parse($validated['date_finish'])
                    : null;

                $lamaPengerjaan = null;

                if ($startDate && $dateFinish) {

                    $diff = $startDate->diff($dateFinish);

                    $lamaPengerjaan = $diff->format(
                        '%a hari %h jam %i menit'
                    );
                }

                // ==========================================
                // 5. UPDATE TICKET
                // ==========================================
                $ticketData = Arr::except($validated, [
                    'action',
                    'completion_notes',
                    'images',
                ]);

                $ticket->update([
                    'ticketing' => $ticketData['ticketing'],
                    'problem' => $ticketData['problem'],
                    'outlet_id' => $ticketData['outlet_id'],
                    'employee_id' => $ticketData['employee_id'],
                    'status' => $ticketData['status'],
                    'start_date' => $startDate,
                    'date_finish' => $dateFinish,
                    'lama_pengerjaan' => $lamaPengerjaan,
                    'description' => $ticketData['description'] ?? null,
                    'edited_by' => $request->user()->id,
                ]);

                // ==========================================
                // 6. UPLOAD DOKUMENTASI
                // ==========================================

                if ($request->hasFile('images')) {

                    foreach ($request->file('images') as $file) {

                        $path = $file->store(
                            'images/ticketing',
                            'public'
                        );

                        if (!$path) {
                            throw new \RuntimeException(
                                'Failed to store ticket documentation.'
                            );
                        }

                        $storedPaths[] = $path;

                        $ticket->images()->create([
                            'path' => $path,
                        ]);
                    }
                }

                // ==========================================
                // CREATE TICKET ONLY COMPLETION APPROVAL
                // ==========================================

                if ($submitCompletion) {

                    $approval = CompletionApproval::create([

                        'visit_id' => null,

                        'ticket_id' => $ticket->id,

                        'submitted_by' => $request->user()->id,

                        'submitted_at' => $submittedAt,

                        'status' => CompletionApproval::STATUS_PENDING,

                        'completion_notes' =>
                            $validated['completion_notes'] ?? null,

                    ]);

                    // Update Ticket Status
                    $ticket->update([

                        'status' => 'Pending',

                        'date_finish' => null,

                        'lama_pengerjaan' => null,

                        'edited_by' => $request->user()->id,

                    ]);
                    
                    // ==========================================
                    // SEND COMPLETION REQUEST NOTIFICATION
                    // ==========================================
    
                    $approval->load([
                        'visit.outlet',
                        'ticket.outlet',
                        'submitter',
                        'reviewer',
                    ]);
    
                    $approvers = User::role([
                        'admin1',
                        'superadmin',
                    ], 'web')
                        ->get()
                        ->filter(
                            fn ($user) => $user->canReviewCompletionApproval()
                        );
    
                    foreach ($approvers as $approver) {
    
                        $approver->notify(
                            new CompletionApprovalNotification($approval)
                        );
    
                    }
                }


                return $ticket;

            });

        } catch (\Throwable $e) {

            // Hapus file baru jika transaction gagal
            foreach ($storedPaths as $path) {
                Storage::disk('public')->delete($path);
            }

            throw $e;
        }

        if ($submitCompletion) {

            return redirect()
                ->route('tickets.edit', $id)
                ->with(
                    'success',
                    'Completion submitted successfully. Waiting for approval.'
                );

        }

        // ==========================================
        // 7. WHATSAPP NOTIFICATION
        // ==========================================

        $ticket->load(['employee', 'outlet']);

        $employee = $ticket->employee;

        $tanggal = $ticket->start_date
            ? Carbon::parse($ticket->start_date)->format('d-m-y')
            : '-';

        $message = "
        🎟️ *TICKETING*
        *======================*
        Tanggal : {$tanggal}
        Outlet  : {$ticket->outlet->name}
        Problem : {$ticket->problem}
        Ticket  : {$ticket->ticketing}
        Status  : {$ticket->status}
        Start Date : {$ticket->start_date}
        Finish Date : {$ticket->date_finish}
        Lama Pengerjaan : {$ticket->lama_pengerjaan}

        Description : {$ticket->description}
        ";

        if ($employee?->phone_number) {

            try {

                WhatsappService::send(
                    $employee->phone_number,
                    $message
                );

            } catch (\Throwable $e) {

                report($e);
            }
        }

        // Pertahankan session edit_step sebelumnya
        session([
            'edit_step_'.$id =>
                session('edit_step_'.$id, 1) + 1
        ]);

        return redirect()
            ->route('tickets.index')
            ->with('success', 'Data berhasil disimpan!');
    }

    public function submitFinalCompletion(Request $request,Ticket $ticket) 
    {

        // ==========================================
        // 1. AUTHORIZATION
        // ==========================================

        abort_unless(
            $request->user()->canSubmitCompletionRequest(),
            403,
            'You are not authorized to submit completion requests.'
        );


        // ==========================================
        // 2. VALIDATE INPUT
        // ==========================================

        $validated = $request->validate([

            'work_completed_at' => [
                'required',
                'date',
                'before_or_equal:now',
            ],

            'completion_notes' => [
                'nullable',
                'string',
                'max:5000',
            ],

        ]);


        // ==========================================
        // 3. DATABASE TRANSACTION
        // ==========================================

        DB::transaction(function () use (
            $request,
            $ticket,
            $validated
        ) {

            // Lock Ticket sebelum memeriksa eligibility
            $lockedTicket = Ticket::query()
                ->lockForUpdate()
                ->findOrFail($ticket->id);


            // ==========================================
            // 4. VALIDATE ELIGIBILITY
            // ==========================================

            if (!$lockedTicket->canSubmitLinkedFinalization()) {

                throw ValidationException::withMessages([

                    'completion' =>
                        'This ticket is not eligible for final completion. Please check its status, linked visits and pending approvals.',

                ]);

            }


            // ==========================================
            // 5. VALIDATE WORK DATE
            // ==========================================

            $submittedAt = now();

            $workCompletedAt =
                \Illuminate\Support\Carbon::parse(
                    $validated['work_completed_at']
                );

            $startDate = $lockedTicket->start_date;

            if (!$startDate) {

                throw ValidationException::withMessages([

                    'start_date' =>
                        'Please update the ticket Start Date before submitting final completion.',

                ]);

            }

            if (
                $workCompletedAt->lt($startDate)
                || $workCompletedAt->gt($submittedAt)
            ) {

                throw ValidationException::withMessages([

                    'work_completed_at' =>
                        'Work completion date must be between the ticket start date and submission date.',

                ]);

            }


            // ==========================================
            // 6. CREATE FINAL COMPLETION APPROVAL
            // ==========================================

            $approval = CompletionApproval::create([

                'visit_id' => null,

                'ticket_id' => $lockedTicket->id,

                'request_kind' =>
                    CompletionApproval::REQUEST_KIND_LINKED_FINALIZATION,

                'submitted_by' => $request->user()->id,

                'submitted_at' => $submittedAt,

                'work_completed_at' => $workCompletedAt,

                'status' => CompletionApproval::STATUS_PENDING,

                'completion_notes' =>
                    $validated['completion_notes'] ?? null,

            ]);


            // ==========================================
            // 7. UPDATE TICKET STATUS
            // ==========================================

            $lockedTicket->update([

                'status' => 'Pending',

                'date_finish' => null,

                'lama_pengerjaan' => null,

                'edited_by' => $request->user()->id,

            ]);


            // ==========================================
            // 8. NOTIFY APPROVERS
            // ==========================================

            $approval->load([
                'visit.outlet',
                'ticket.outlet',
                'submitter',
                'reviewer',
            ]);

            $approvers = User::role([
                'admin1',
                'superadmin',
            ], 'web')
                ->get()
                ->filter(
                    fn ($user) =>
                        $user->canReviewCompletionRequest()
                );

            foreach ($approvers as $approver) {

                $approver->notify(
                    new CompletionApprovalNotification(
                        $approval
                    )
                );

            }

        });


        return redirect()
            ->route('tickets.edit', $ticket->id)
            ->with(
                'success',
                'Final completion submitted successfully. Waiting for approval.'
            );

    }

    /**
     * Remove the specified resource from storage.
    */
    public function destroy(Ticket $ticket)
    {
        //
    }

    public function destroyImage($id)
    {
        DB::transaction(function () use ($id) {

            $image = Image::findOrFail($id);

            // Lock parent Ticket
            $ticket = Ticket::query()
                ->lockForUpdate()
                ->findOrFail($image->ticket_id);

            // Cegah hapus gambar saat Pending
            if ($ticket->isPendingApproval()) {
                throw ValidationException::withMessages([
                    'images' => 'Cannot delete documentation while the ticket is waiting for approval.',
                ]);
            }

            // Ambil ulang gambar setelah Ticket terkunci
            $image = $ticket->images()->findOrFail($id);

            $path = $image->path;

            // Hapus record database
            $image->delete();

            // Hapus file fisik setelah transaction berhasil
            DB::afterCommit(function () use ($path) {

                Storage::disk('public')->delete($path);

            });
        });

        return back()
            ->with('success', 'Gambar berhasil di hapus');
    }

    private function queryWithFilter(Request $request)
    {
        $tickets = Ticket::query();

        if($request->start_date && $request->end_date){
            $tickets->whereBetween('created_at', [
                $request->start_date, $request->end_date
            ]);
        }
        if($request->it_name){
            $tickets->where('it_name', $request->it_name);
        }
        if($request->outlet_id){
            $tickets->where('outlet_id', $request->outlet_id);
        }
        if($request->status){
            $tickets->where('status', $request->status);
        }

        return $tickets->get();
    }

    public function exportExcel(Request $request)
    {
        $tickets = Ticket::query();

        if ($request->filled('status')) {
            $tickets->where('status', $request->status);
        }
        if ($request->filled('outlet_id')) {
            $tickets->where('outlet_id', $request->outlet_id);
        }
        if ($request->filled('start') && $request->filled('end')) {
            $tickets->whereBetween('created_at', [$request->start, $request->end]);
        }

        $data = $tickets->get();

        return Excel::download(new TicketsExport($data), 'Ticketing-IT.xlsx');
        // $data = $this->queryWithFilter($request);
        // return Excel::download(new TicketsExport, 'Ticketing-IT.xlsx');
    }

    public function exportPDF(Request $request)
    {
        $tickets = Ticket::query();

        if ($request->filled('status')) {
            $tickets->where('status', $request->status);
        }
        if ($request->filled('outlet_id')) {
            $tickets->where('outlet_id', $request->outlet_id);
        }
        if ($request->filled('start') && $request->filled('end')) {
            $tickets->whereBetween('created_at', [$request->start, $request->end]);
        }

        $data = $tickets->get();

        $pdf = FacadePdf::loadView('tickets.export-pdf', compact('data'));
        return $pdf->download('RR-tickets.pdf');
    }

    
}
