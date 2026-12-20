<?php

namespace App\Http\Controllers;

use App\Exports\VisitExport;
use App\Models\CompletionApproval;
use App\Models\Employee;
use App\Models\Image;
use App\Models\ImageVisit;
use App\Models\Outlet;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Visit;
use App\Notifications\CompletionApprovalNotification;
use App\Services\TicketCompletionService;
use App\Services\WhatsappService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class VisitController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // $visits = Visit::all();
        $status     = $request->query('status');
        $search     = $request->input('search');
        $startDate  = $request->input('start_date');
        $endDate    = $request->input('end_date');
        $outlet_id  = $request->input('outlet_id');
        $employee_id    = $request->input('employee_id');
        // $tickets = Ticket::orderBy('created_at', 'desc')->get();
        $tickets = Ticket::query()
            ->whereIn('status', ['Open','InProgress'])
            ->whereDoesntHave('completionApprovals', function ($query) {
                $query->where('status', 'Pending');
            })
            ->orderByDesc('id')
            ->get();


        

        $visits = Visit::with(['outlet', 'ticket', 'employee']);


        // Filter status
        if ($status) {
            $visits->where('status', $status);
        }

        // Filter outlet
        if ($outlet_id) {
            $visits->where('outlet_id', $outlet_id);
        }

        // Filter IT Name
        if ($employee_id) {
            $visits->where('employee_id', $employee_id);
        }


        // Search
    if ($search) {
        $visits->where(function ($q) use ($search) {

            $q->whereHas('employee', function ($q2) use ($search) {
                $q2->where('name', 'like', '%' . $search . '%');
            })

            ->orWhereHas('outlet', function ($q2) use ($search) {
                $q2->where('name', 'like', '%' . $search . '%');
            })

            ->orWhere('description', 'like', '%' . $search . '%')

            ->orWhereHas('ticket', function ($q2) use ($search) {
                $q2->where('ticketing', 'like', '%' . $search . '%')
                   ->orWhere('problem', 'like', '%' . $search . '%');
            });

        });
    }

        // Filter by date range
    if ($request->filled('start') && $request->filled('end')) {
        $visits->whereBetween('tanggal_visit', [
            $request->start,
            $request->end
        ]);
    }
    // Ambil data terakhir setelah semua filter
    $visits = $visits->orderBy('tanggal_visit', 'desc')->paginate(10)->withQueryString();
    $outlets = Outlet::whereNotIn('id', [22, 40, 41])->orderBy('name')->get();
    
    // $employees = Employee::all();
    $employees = Employee::active()
                ->where('name', '!=', 'All')
                ->orderBy('name')
                ->get();

        return view('visits.index', compact('visits', 'search', 'outlets', 'employees', 'search', 'startDate', 'endDate', 'outlet_id', 'tickets'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        // $tickets = Ticket::orderBy('created_at', 'desc')->get();
        // $outlets = Outlet::whereNotIn('id',[22, 23, 24])->orderBy('name')->get();
        $tickets = Ticket::query()
            ->whereIn('status', ['Open','InProgress'])
            ->whereDoesntHave('completionApprovals', function ($query) {
                $query->where('status', 'Pending');
            })
            ->orderByDesc('id')
            ->get();
        $outlets = Outlet::whereNotIn('id',[22, 40, 41])->orderBy('name')->get();
        $employees = Employee::where('name', '!=', 'All')->get();
        $employees = Employee::active()
                ->where('name', '!=', 'All')
                ->orderBy('name')
                ->get();
        return view('visits.create', compact('tickets', 'outlets', 'employees'));
    }


    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'pic' => 'nullable|string|max:255',
            'employee_id' => 'required|exists:employees,id',
            'tanggal_visit' => 'required|date',
            'outlet_id' => 'required|exists:outlets,id',
            'ticket_id' => 'nullable|exists:tickets,id',
            'description' => 'nullable|string|max:255',
            'status' => 'required|in:Open',
            // 'images.*' => 'file|mimes:jpg,jpeg,png|max:2048',
        ]);

        $visit = DB::transaction(function () use ($request) {

            if ($request->filled('ticket_id')) {

                $ticket = Ticket::query()
                    ->lockForUpdate()
                    ->findOrFail($request->ticket_id);

                if (in_array($ticket->status, [
                    'Pending',
                    'Done',
                    'Cancel',
                ])) {
                    throw ValidationException::withMessages([
                        'ticket_id' => 'Cannot create a visit for a pending or closed ticket.',
                    ]);
                }
                
                if (
                    in_array($ticket->status, [
                        'Pending',
                        'Done',
                        'Cancel',
                    ], true)
    
                    || $ticket->hasPendingCompletionApproval()
                ) {
    
                    throw ValidationException::withMessages([
    
                        'ticket_id' =>
                            'Cannot create a visit for a pending or closed ticket.',
    
                    ]);
    
                }
            }


            return Visit::create([
                'pic' => $request->pic,
                'employee_id' => $request->employee_id,
                'tanggal_visit' => $request->tanggal_visit,
                'outlet_id' => $request->outlet_id,
                'ticket_id' => $request->ticket_id,
                'description' => $request->description,
                'status' => 'Open',
            ]);
        });

        $employee = Employee::find($visit->employee_id);
        // $outlet = Outlet::find($visit->outlet_id);
        $tanggal = Carbon::parse($visit->tanggal_visit)->format('d-m-y');
        $jam = Carbon::parse($visit->tanggal_visit)->format('H:i');

        $ticketNumber = $visit->ticket?->ticketing ?? 'Tidak Ada';

        $message = "
        📅 *JADWAL VISIT*
        *======================*
        Tanggal : {$tanggal}
        Jam : {$jam}
        Outlet  : {$visit->outlet->name}
        Ticket  : {$ticketNumber}
        Status  : {$visit->status}
        Job Desk : {$visit->description}
        ";

        WhatsappService::send($employee->phone_number, $message);
        return redirect()->route('visits.index')->with('success', 'Data berhasil di simpan');
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        // $visits = Visit::where('id', $id)->get();
        $visits = Visit::with([
            'ticket', 'outlet', 'employee', 'images',
            'latestCompletionApproval.submitter',
            'latestCompletionApproval.reviewer',

            'completionApprovals.submitter',
            'completionApprovals.reviewer',
            'completionApprovals.ticket',
        ])
        ->where('id', $id)
        ->get();

        return view('visits.detail', compact('visits'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        // $visits = Visit::findOrFail($id);
        $visits = Visit::with([
            'latestCompletionApproval.submitter',
            'latestCompletionApproval.reviewer',
        ])->findOrFail($id);
        // $outlets = Outlet::whereNotIn('id', [22, 23, 24])->orderBy('name')->get();
        $outlets = Outlet::whereNotIn('id', [22, 40, 41])->orderBy('name')->get();
        $employees = Employee::active()->get();
        // $employees = Employee::all()->where('name', '!=', 'All');
        // $tickets = Ticket::orderBy('created_at', 'desc')->get();
        $tickets = Ticket::query()
            ->whereIn('status', ['Open','InProgress'])
            ->whereDoesntHave('completionApprovals', function ($query) {
                $query->where('status', 'Pending');
            })
            ->orderByDesc('id')
            ->get();
        // $specialOutlet = Outlet::find(22);

         // Cek apakah ini edit pertama kali
        if (!session()->has('edit_step_'.$id)) {
            session(['edit_step_'.$id => 1]); // Set edit pertama
        }


        return view('visits.edit', compact('visits', 'outlets', 'tickets', 'employees'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Visit $visit, $id)
    {
        $validated = $request->validate([
            'pic' => 'nullable|string|max:255',
            'employee_id' => 'required|exists:employees,id',
            'tanggal_visit' => 'required|date',
            'outlet_id' => 'required|exists:outlets,id',
            'ticket_id' => 'nullable|exists:tickets,id',
            'description' => 'nullable|string|max:255',
            'status' => 'required|in:Open,InProgress,Reschedule,Cancelled',

            'images' => 'nullable|array',
            'images.*' => 'nullable|file|mimes:jpg,jpeg,png,mp4|max:20480',

            'action' => 'nullable|in:save,submit_completion',
            'completion_notes' => 'nullable|string|max:5000',
        ]);

        $submitCompletion =
            ($validated['action'] ?? 'save') === 'submit_completion';

        $storedPaths = [];

        try {

            $visit = DB::transaction(function () use (
                $request,
                $validated,
                $submitCompletion,
                $id,
                &$storedPaths
            ) {

                $visit = Visit::query()
                    ->lockForUpdate()
                    ->findOrFail($id);

                // Kunci Visit ketika Pending atau sudah Finished
                if (in_array($visit->status, ['Pending', 'Finished'])) {
                    throw ValidationException::withMessages([
                        'status' => 'This visit is locked.',
                    ]);
                }

                // Validasi hak akses status
                if (
                    in_array($validated['status'], ['Cancelled', 'Reschedule'])
                    && !$request->user()->hasAnyRole(['admin1', 'superadmin'])
                ) {
                    throw ValidationException::withMessages([
                        'status' => 'You are not allowed to select this status.',
                    ]);
                }

                $ticket = null;

                // Lock ticket lama dan ticket yang dipilih secara berurutan
                $ticketIds = collect([
                    $visit->ticket_id,
                    $validated['ticket_id'] ?? null,
                ])->filter()->unique()->sort()->values();

                $tickets = Ticket::query()
                    ->whereIn('id', $ticketIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($tickets as $linkedTicket) {

                    if (
                        in_array($linkedTicket->status, [
                            'Pending',
                            'Done',
                            'Cancel',
                        ], true)

                        || $linkedTicket->hasPendingCompletionApproval()
                    ) {

                        throw ValidationException::withMessages([

                            'ticket_id' =>
                                'The linked ticket is pending approval or already closed.',

                        ]);

                    }

                }

                if (!empty($validated['ticket_id'])) {
                    $ticket = $tickets->get($validated['ticket_id']);

                    if (!$ticket) {
                        throw ValidationException::withMessages([
                            'ticket_id' => 'The selected ticket no longer exists.',
                        ]);
                    }
                }

                // Validasi khusus Submit Completion
                if ($submitCompletion) {

                    if (
                        $visit->status !== 'InProgress'
                        || $validated['status'] !== 'InProgress'
                    ) {
                        throw ValidationException::withMessages([
                            'completion' => 'Only InProgress visits can be submitted.',
                        ]);
                    }

                    if (
                        CompletionApproval::where('visit_id', $visit->id)
                            ->where('status', 'Pending')
                            ->exists()
                    ) {
                        throw ValidationException::withMessages([
                            'completion' => 'This visit already has a pending approval.',
                        ]);
                    }

                    if ($ticket) {

                        if ($ticket->status !== 'InProgress') {
                            throw ValidationException::withMessages([
                                'ticket_id' => 'The linked ticket must be InProgress.',
                            ]);
                        }

                        if (
                            CompletionApproval::where('ticket_id', $ticket->id)
                                ->where('status', 'Pending')
                                ->exists()
                        ) {
                            throw ValidationException::withMessages([
                                'completion' => 'The ticket already has a pending approval.',
                            ]);
                        }
                    }
                }

                $previousVisitStatus = $visit->status;

                if (
                    $ticket && in_array($ticket->status, [
                        'Done', 'Cancel',
                    ], true)
                ) {
                    throw ValidationException::withMessages([
                        'ticket_id' =>
                            'This visit cannot be edited because its linked ticket is closed.',
                    ]);
                }

                // Simpan seluruh perubahan Visit
                $visit->update([
                    'pic' => $validated['pic'] ?? $visit->pic,
                    'employee_id' => $validated['employee_id'],
                    'tanggal_visit' => $validated['tanggal_visit'],
                    'outlet_id' => $validated['outlet_id'],
                    'ticket_id' => $validated['ticket_id'] ?? null,
                    'description' => $validated['description'] ?? null,
                    'status' => $validated['status'],
                ]);

                // Simpan dokumentasi
                if ($request->hasFile('images')) {

                    foreach ($request->file('images') as $file) {

                        $path = $file->store('images/visit', 'public');

                        if (!$path) {
                            throw new \RuntimeException(
                                'Failed to store visit documentation.'
                            );
                        }

                        $storedPaths[] = $path;

                        $visit->images()->create([
                            'path' => $path,
                        ]);
                    }
                }

                

                // Proses approval hanya saat Submit Completion
                if ($submitCompletion) {

                    abort_unless(
                        $request->user()->canSubmitCompletionRequest(),
                        403,
                        'You are not authorized to submit completion requests.'
                    );

                    $approval = CompletionApproval::create([
                        'visit_id' => $visit->id,
                        'ticket_id' => $ticket?->id,
                        'submitted_by' => $request->user()->id,
                        'submitted_at' => now(),
                        'status' => 'Pending',
                        'completion_notes' =>
                            $validated['completion_notes'] ?? null,
                    ]);

                    // Update status Visit
                    $visit->update([
                        'status' => 'Pending',
                    ]);

                    // Update status Ticket
                    if ($ticket) {
                        $ticket->update([
                            'status' => 'Pending',
                            'edited_by' => $request->user()->id,
                        ]);
                    }

                    // ==========================================
                    // NOTIFICATION TO APPROVERS
                    // ==========================================

                    $approvers = User::role('admin1')
                        ->where('id', '!=', $request->user()->id)
                        ->get();

                    $approval->load([
                        'visit.outlet',
                        'ticket',
                        'submitter',
                        'reviewer',
                    ]);

                    if ($approvers->isNotEmpty()) {

                        Notification::send(
                            $approvers,
                            new CompletionApprovalNotification($approval)
                        );

                    }
                }

                // ==========================================
                // SYNC TICKET AFTER VISIT CANCELLATION
                // ==========================================

                if (
                    !$submitCompletion

                    && $ticket

                    && $ticket->status === 'InProgress'

                    && $previousVisitStatus !== 'Cancelled'

                    && $visit->status === 'Cancelled'
                ) {

                    app(TicketCompletionService::class)
                        ->syncAfterVisitChange(
                            $ticket,
                            $request->user()->id
                        );

                }

                return $visit;

            });

        } catch (\Throwable $e) {

            // Hapus file baru jika database transaction gagal
            foreach ($storedPaths as $path) {
                Storage::disk('public')->delete($path);
            }

            throw $e;
        }

        // Pertahankan WhatsApp untuk update Visit biasa
        if (!$submitCompletion) {

            $employee = Employee::find($visit->employee_id);

            $tanggal = Carbon::parse($visit->tanggal_visit)
                ->format('d-m-y');

            $jam = Carbon::parse($visit->tanggal_visit)
                ->format('H:i');

            $ticketNumber = $visit->ticket?->ticketing ?? 'Tidak Ada';

            $message = "
            📅 *JADWAL VISIT*
            *======================*
            Tanggal : {$tanggal}
            Jam : {$jam}
            Outlet : {$visit->outlet->name}
            Ticket : {$ticketNumber}
            Status : {$visit->status}
            Job Desk : {$visit->description}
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
        }

        if ($submitCompletion) {
            return redirect()
                ->route('visits.edit', $visit->id)
                ->with(
                    'success',
                    'Completion submitted successfully. Waiting for approval.'
                );
        }

        return redirect()
            ->route('visits.index')
            ->with('success', 'Data berhasil di simpan');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Visit $visit)
    {
        //
    }

    public function destroyImage($id)
    {
        DB::transaction(function () use ($id) {

            $image = ImageVisit::findOrFail($id);

            $visit = Visit::query()
                ->lockForUpdate()
                ->findOrFail($image->visit_id);

            if (in_array($visit->status, ['Pending', 'Finished'])) {
                throw ValidationException::withMessages([
                    'images' => 'Cannot delete documentation from a locked visit.',
                ]);
            }

            $image = $visit->images()->findOrFail($id);

            $path = $image->path;

            $image->delete();

            DB::afterCommit(function () use ($path) {
                Storage::disk('public')->delete($path);
            });
        });

        return back()->with(
            'success',
            'Gambar berhasil di hapus'
        );
    }

    public function exportExcel(Request $request)
    {
        $visits = Visit::query();

        if ($request->filled('status')) {
            $visits->where('status', $request->status);
        }
        if ($request->filled('outlet_id')) {
            $visits->where('outlet_id', $request->outlet_id);
        }
        if ($request->filled('start') && $request->filled('end')) {
            $visits->whereBetween('tanggal_visit', [$request->start, $request->end]);
        }

        $data = $visits->get();

        return Excel::download(new VisitExport($data), 'Visit-IT.xlsx');
    }

    public function exportPDF(Request $request)
    {
        $visits = Visit::query();

        if ($request->filled('status')) {
            $visits->where('status', $request->status);
        }
        if ($request->filled('outlet_id')) {
            $visits->where('outlet_id', $request->outlet_id);
        }
        if ($request->filled('start') && $request->filled('end')) {
            $visits->whereBetween('tanggal_visit', [$request->start, $request->end]);
        }

        $data = $visits->get();

        $pdf = Pdf::loadView('visits.export-pdf', compact('data'));
        return $pdf->download('RR-Visits.pdf');
    }

    public function testWA()
    {
        $response = Http::withoutVerifying()
            ->withHeaders([
                'Authorization' => env('WA_TOKEN')
            ])
            ->post('https://api.fonnte.com/send', [
                'target' => '6281285643784',
                'message' => 'Test Laravel WA'
            ]);

        dd($response->json());

        return "WA Gagal";
    }

    

}
