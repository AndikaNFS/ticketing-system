<x-app-layout>
    @php
        $isPending = $ticket->status === 'Pending';
        $isLocked = $isPending;
        $hasLinkedVisits = (bool) $ticket->visits_exists;
        $latestApproval = $ticket->latestCompletionApproval;

        $isRejected = $ticket->status === 'InProgress'
            && $latestApproval?->status === 'Rejected'
            && $latestApproval?->isTicketOnly();

        $canManageStatus = auth()->user()->hasAnyRole(['superadmin', 'admin1']);
        $canSubmitCompletion = !$isLocked
            && $ticket->canSubmitStandaloneCompletion()
            && auth()->user()->canSubmitCompletionRequest();

        $allowedStatuses = ['Open', 'InProgress'];
        if ($canManageStatus) {
            $allowedStatuses[] = 'Cancel';
        }
        $allowedStatuses[] = $ticket->status;
        $allowedStatuses = array_unique($allowedStatuses);
        $selectedStatus = old('status', $ticket->status);

        if ($isLocked || !in_array($selectedStatus, $allowedStatuses, true)) {
            $selectedStatus = $ticket->status;
        }

        $selectedEmployeeId = $isLocked ? $ticket->employee_id : old('employee_id', $ticket->employee_id);
        $selectedOutletId = $isLocked ? $ticket->outlet_id : old('outlet_id', $ticket->outlet_id);

        if (filled($selectedEmployeeId)
            && (string) $selectedEmployeeId !== (string) $ticket->employee_id
            && !collect($employees)->contains('id', $selectedEmployeeId)) {
            $selectedEmployeeId = $ticket->employee_id;
        }
        if (filled($selectedOutletId)
            && (string) $selectedOutletId !== (string) $ticket->outlet_id
            && !collect($outlets)->contains('id', $selectedOutletId)) {
            $selectedOutletId = $ticket->outlet_id;
        }

        $canSubmitFinalCompletion = !$isLocked
            && auth()->user()->canSubmitCompletionRequest()
            && $ticket->canSubmitLinkedFinalization();

        $labelClass = 'mb-2 block text-sm font-medium text-gray-900 dark:text-gray-200';
        $inputClass = 'block w-full min-w-0 rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 shadow-sm focus:border-blue-500 focus:ring-blue-500 disabled:cursor-not-allowed disabled:opacity-80 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:placeholder-gray-400';
        $statusClasses = [
            'Open' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300',
            'InProgress' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
            'Pending' => 'bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300',
            'Done' => 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
            'Finished' => 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
            'Approved' => 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
            'Rejected' => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
            'Cancel' => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
            'Cancelled' => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
            'Reschedule' => 'bg-orange-100 text-orange-800 dark:bg-orange-900/40 dark:text-orange-300',
        ];
        $defaultStatusClass = 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300';
    @endphp

    <div class="mx-auto max-w-6xl space-y-5 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
        <header>
            <a href="{{ route('tickets.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-gray-600 transition hover:text-blue-600 dark:text-gray-400 dark:hover:text-blue-400">
                <span aria-hidden="true">&larr;</span> Back to Ticketing
            </a>
            <h1 class="mt-4 text-2xl font-bold tracking-tight text-gray-900 dark:text-white sm:text-3xl">Edit Ticketing</h1>
        </header>

        @if (session('success'))
            <div role="status" class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800 dark:border-green-800 dark:bg-green-900/20 dark:text-green-300">
                {{ session('success') }}
            </div>
        @endif

        @if (session('warning'))
            <div role="alert" class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800 dark:border-amber-800 dark:bg-amber-900/20 dark:text-amber-300">
                {{ session('warning') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800 dark:border-red-800 dark:bg-red-900/20 dark:text-red-300">
                <p class="font-semibold">Please check the following:</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 overflow-hidden">
            <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-6">
                <div class="min-w-0">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Ticketing ID</p>
                    <h2 class="mt-1 break-words text-xl font-semibold text-gray-900 dark:text-white sm:text-2xl">{{ $ticket->ticketing }}</h2>
                    <p class="mt-1 break-words text-sm text-gray-600 dark:text-gray-300">{{ $ticket->problem }}</p>
                </div>
                <div>
                    <p class="mb-1 text-xs font-medium text-gray-500 dark:text-gray-400">Ticket Status</p>
                    <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-3 py-1 text-xs font-semibold {{ $statusClasses[$ticket->status ?? ''] ?? $defaultStatusClass }}"><span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>{{ $ticket->status ?? '-' }}</span>
                </div>
            </div>
            <dl class="grid grid-cols-1 gap-4 border-t border-gray-200 bg-gray-50 px-5 py-4 dark:border-gray-700 dark:bg-gray-900/20 sm:grid-cols-2 sm:px-6 lg:grid-cols-4">
                <div class="min-w-0">
                    <dt class="text-xs text-gray-500 dark:text-gray-400">Created By</dt>
                    <dd class="mt-1 break-words text-sm font-medium text-gray-900 dark:text-gray-200">{{ filled($ticket->user) ? $ticket->user : '-' }}</dd>
                </div>
                <div class="min-w-0">
                    <dt class="text-xs text-gray-500 dark:text-gray-400">Created At</dt>
                    <dd class="mt-1 text-sm font-medium text-gray-900 dark:text-gray-200">{{ $ticket->created_at?->format('d M Y H:i') ?? '-' }}</dd>
                </div>
                <div class="min-w-0">
                    <dt class="text-xs text-gray-500 dark:text-gray-400">Edited By</dt>
                    <dd class="mt-1 break-words text-sm font-medium text-gray-900 dark:text-gray-200">{{ $ticket->editor?->name ?? '-' }}</dd>
                </div>
                <div class="min-w-0">
                    <dt class="text-xs text-gray-500 dark:text-gray-400">Last Edited</dt>
                    <dd class="mt-1 text-sm font-medium text-gray-900 dark:text-gray-200">{{ $ticket->updated_at?->translatedFormat('d M Y H:i') ?? '-' }}</dd>
                </div>
            </dl>
        </section>

        <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-3">
            <form action="{{ isset($ticket) ? route('tickets.update', $ticket->id) : route('tickets.store') }}" id="ticketForm" method="POST" enctype="multipart/form-data" class="min-w-0 lg:col-span-2">
                @csrf
                @method('PUT')

                <fieldset @disabled($isLocked) class="min-w-0 space-y-5">
                    <legend class="sr-only">Edit ticket information</legend>
                    <input type="hidden" name="ticketing" value="{{ $ticket->ticketing }}">

                    <section class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 p-5 sm:p-6">
                        <h2 class="mb-5 text-base font-semibold text-gray-900 dark:text-white">Ticket Information</h2>
                        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                            <div class="min-w-0 sm:col-span-2">
                                <label for="problem" class="{{ $labelClass }}">Problem</label>
                                <input type="text" name="problem" id="problem" required value="{{ $isLocked ? $ticket->problem : old('problem', $ticket->problem) }}" class="{{ $inputClass }}">

                                @error('problem')
                                    <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="min-w-0">
                                <label for="outlet_id" class="{{ $labelClass }}">Outlet</label>
                                <select id="outlet_id" name="outlet_id" class="{{ $inputClass }}">
                                    <option value="" disabled @selected((string) $selectedOutletId === '')>Select outlet</option>
                                    @if ($ticket->outlet_id !== null && !collect($outlets)->contains('id', $ticket->outlet_id))
                                        <option value="{{ $ticket->outlet_id }}" @selected((string) $selectedOutletId === (string) $ticket->outlet_id)>
                                            {{ $ticket->outlet?->name ?? ('#' . $ticket->outlet_id) }} (Current)
                                        </option>
                                    @endif
                                    @foreach ($outlets as $outlet)
                                        <option value="{{ $outlet->id }}" @selected((string) $selectedOutletId === (string) $outlet->id)>
                                            {{ $outlet->name }}
                                        </option>
                                    @endforeach
                                </select>

                                @error('outlet_id')
                                    <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="min-w-0">
                                <label for="employee_id" class="{{ $labelClass }}">IT Name / PIC</label>
                                <select id="employee_id" name="employee_id" class="{{ $inputClass }}">
                                    <option value="" disabled @selected((string) $selectedEmployeeId === '')>Select PIC</option>
                                    @if ($ticket->employee_id !== null && !collect($employees)->contains('id', $ticket->employee_id))
                                        <option value="{{ $ticket->employee_id }}" @selected((string) $selectedEmployeeId === (string) $ticket->employee_id)>
                                            {{ $ticket->employee?->name ?? ('#' . $ticket->employee_id) }} (Current)
                                        </option>
                                    @endif
                                    @foreach ($employees as $emp)
                                        <option value="{{ $emp->id }}" @selected((string) $selectedEmployeeId === (string) $emp->id)>
                                            {{ $emp->name }}
                                        </option>
                                    @endforeach
                                </select>

                                @error('employee_id')
                                    <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="min-w-0">
                                <label for="status" class="{{ $labelClass }}">Status</label>
                                <select id="status" name="status" class="{{ $inputClass }}" required>
                                    @if ($isLocked)
                                        <option value="{{ $ticket->status }}" selected>{{ $ticket->status }}</option>
                                    @else
                                        @if (!in_array($selectedStatus, $allowedStatuses, true))
                                            <option value="" disabled selected>{{ $ticket->status ?? '-' }} — select status</option>
                                        @endif
                                        @foreach ($allowedStatuses as $status)
                                            <option value="{{ $status }}" @selected($selectedStatus === $status)>{{ $status }}</option>
                                        @endforeach
                                    @endif
                                </select>
                                @if (!$isLocked && $ticket->status !== 'Done')
                                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                                        @if ($hasLinkedVisits)
                                            Completion is handled through linked visits or final completion approval.
                                        @else
                                            Done status requires completion approval.
                                        @endif
                                    </p>
                                @endif
                                @error('status')
                                    <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="min-w-0">
                                <label for="start_date" class="{{ $labelClass }}">Start Date</label>
                                <input type="datetime-local" name="start_date" id="start_date"
                                       value="{{ $isLocked ? $ticket->start_date?->format('Y-m-d\TH:i') : old('start_date', $ticket->start_date?->format('Y-m-d\TH:i')) }}"
                                       @required(!$isLocked && $selectedStatus === 'Done')
                                       class="{{ $inputClass }}">

                                @error('start_date')
                                    <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div id="dateFinishWrapper" @class(['min-w-0', 'hidden' => !in_array($selectedStatus, ['Done', 'Cancel']) && !($isLocked && $ticket->date_finish)])>
                                <label for="date_finish" class="{{ $labelClass }}">Finish Date</label>
                                <input type="datetime-local" name="date_finish" id="date_finish"
                                       value="{{ $isLocked ? $ticket->date_finish?->format('Y-m-d\TH:i') : old('date_finish', $ticket->date_finish?->format('Y-m-d\TH:i')) }}"
                                       @required(!$isLocked && $selectedStatus === 'Done')
                                       @disabled(!$isLocked && !in_array($selectedStatus, ['Done', 'Cancel']))
                                       class="{{ $inputClass }}">
                                @error('date_finish')
                                    <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </section>

                    <section class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 p-5 sm:p-6">
                        <h2 class="mb-4 text-base font-semibold text-gray-900 dark:text-white">Description</h2>
                        <label for="description" class="sr-only">Description</label>
                        <textarea name="description" id="description" rows="5" class="{{ $inputClass }} resize-y" placeholder="Describe the work...">{{ $isLocked ? $ticket->description : old('description', $ticket->description) }}</textarea>
                        @error('description')
                            <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </section>

                    <section class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 p-5 sm:p-6">
                        <h2 class="text-base font-semibold text-gray-900 dark:text-white">Upload Documentation</h2>
                        @if ($isLocked)
                            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Uploads are currently locked.</p>
                        @else
                            <label for="images" class="sr-only">Choose images or MP4 videos</label>
                            <input type="file" name="images[]" id="images" multiple accept="image/*,video/mp4"
                                   class="mt-4 block w-full cursor-pointer rounded-lg border border-gray-300 bg-gray-50 text-sm text-gray-700 file:mr-3 file:cursor-pointer file:border-0 file:bg-gray-200 file:px-4 file:py-3 file:text-sm file:font-medium file:text-gray-800 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 dark:file:bg-gray-600 dark:file:text-white">
                            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">You can select multiple images or MP4 videos.</p>
                            @error('images')
                                <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                            @error('images.*')
                                <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                            <div id="imagePreview" class="mt-4 grid grid-cols-2 gap-3 empty:mt-0 sm:grid-cols-3" aria-live="polite"></div>
                        @endif
                    </section>

                    @if (!$isLocked)
                        <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 flex flex-wrap items-center justify-end gap-3 p-4 sm:px-6">
                            <button type="submit" name="action" value="save" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 w-full sm:w-auto">
                                Save Changes
                            </button>
                            @if ($canSubmitCompletion)
                                <button type="button" id="submitCompletionButton"
                                        data-modal-target="submitCompletionModal" data-modal-toggle="submitCompletionModal"
                                        class="rounded-lg bg-green-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 dark:focus:ring-offset-gray-800 w-full sm:w-auto {{ $selectedStatus !== 'InProgress' ? 'hidden' : '' }}">
                                    {{ $isRejected ? 'Resubmit Completion' : 'Submit Completion' }}
                                </button>
                            @endif
                        </div>
                    @endif
                </fieldset>
            </form>

            <aside class="min-w-0 space-y-5">
                <section class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 p-5 sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="text-base font-semibold text-gray-900 dark:text-white">Completion Approval</h2>
                        @if ($latestApproval)
                            <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-3 py-1 text-xs font-semibold {{ $statusClasses[$latestApproval->status ?? ''] ?? $defaultStatusClass }}"><span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>{{ $latestApproval->status ?? '-' }}</span>
                        @endif
                    </div>

                    @if ($isPending)
                        <div role="status" class="mt-4 rounded-lg bg-purple-50 p-3 text-sm text-purple-800 dark:bg-purple-900/20 dark:text-purple-300">
                            <p class="font-semibold">Waiting for Approval</p>
                            <p class="mt-1">All fields and documentation are locked until reviewed.</p>
                        </div>
                    @elseif ($isRejected && !$isLocked)
                        <div class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-800 dark:bg-red-900/20 dark:text-red-300">
                            <p class="font-semibold">Completion Rejected</p>
                            <p class="mt-1">Please make the necessary corrections before resubmitting.</p>
                        </div>
                    @endif

                    @if ($latestApproval)
                        <dl class="mt-5 divide-y divide-gray-100 text-sm dark:divide-gray-700">
                            <div class="pb-4">
                                <dt class="text-gray-500 dark:text-gray-400">Submitted By</dt>
                                <dd class="mt-1 break-words font-medium text-gray-900 dark:text-white">{{ $latestApproval->submitter?->name ?? '-' }}</dd>
                                <dt class="mt-2 text-xs text-gray-500 dark:text-gray-400">Submitted At</dt>
                                <dd class="mt-0.5 text-gray-700 dark:text-gray-300">{{ $latestApproval->submitted_at?->format('d M Y H:i') ?? '-' }}</dd>
                            </div>

                            <div class="py-4">
                                <dt class="text-gray-500 dark:text-gray-400">Reviewed By</dt>
                                <dd class="mt-1 break-words font-medium text-gray-900 dark:text-white">{{ $latestApproval->reviewer?->name ?? '-' }}</dd>
                                <dt class="mt-2 text-xs text-gray-500 dark:text-gray-400">Reviewed At</dt>
                                <dd class="mt-0.5 text-gray-700 dark:text-gray-300">{{ $latestApproval->reviewed_at?->format('d M Y H:i') ?? '-' }}</dd>
                            </div>
                        </dl>

                        @if (filled($latestApproval->completion_notes))
                            <div class="border-t border-gray-100 pt-4 dark:border-gray-700">
                                <h3 class="text-sm font-medium text-gray-900 dark:text-white">Completion Notes</h3>
                                <p class="mt-2 whitespace-pre-wrap break-words text-sm text-gray-600 dark:text-gray-300">{{ trim((string) $latestApproval->completion_notes) }}</p>
                            </div>
                        @endif

                        @if ($latestApproval->status === 'Rejected')
                            <div class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-800 dark:bg-red-900/20 dark:text-red-300">
                                <p class="font-semibold">Rejection Reason</p>
                                <p class="mt-1 whitespace-pre-wrap break-words leading-relaxed">{{ trim((string) $latestApproval->rejection_reason) !== '' ? trim((string) $latestApproval->rejection_reason) : '-' }}</p>
                            </div>
                        @elseif ($latestApproval->status === 'Approved')
                            <p class="mt-4 rounded-lg bg-green-50 p-3 text-sm text-green-800 dark:bg-green-900/20 dark:text-green-300">
                                The completion request has been approved.
                            </p>
                        @endif
                    @else
                        <p class="mt-4 rounded-lg bg-gray-50 p-3 text-sm text-gray-500 dark:bg-gray-900/40 dark:text-gray-400">No completion request yet.</p>
                    @endif
                </section>
                @if ($canSubmitFinalCompletion)
                    <section class="rounded-xl border border-green-200 bg-green-50 p-5 dark:border-green-800 dark:bg-green-900/20">
                        <h2 class="text-base font-semibold text-green-800 dark:text-green-300">Ready for Final Completion</h2>
                        <p class="mt-2 text-sm text-green-800 dark:text-green-300">
                            All required visits have been completed. Submit the saved ticket for final completion approval.
                        </p>
                        @if ($ticket->start_date)
                            <p class="mt-2 text-xs text-green-800 dark:text-green-300">Save any edits in the main form before using final completion.</p>
                            <button type="button" data-modal-target="finalCompletionModal-{{ $ticket->id }}"
                                    data-modal-toggle="finalCompletionModal-{{ $ticket->id }}"
                                    class="rounded-lg bg-green-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 dark:focus:ring-offset-gray-800 mt-4 w-full">
                                Submit Final Completion
                            </button>
                        @else
                            <p class="mt-3 text-sm font-medium text-amber-800 dark:text-amber-300">Please save the Start Date first.</p>
                        @endif
                    </section>
                @elseif ($hasLinkedVisits && !$isLocked && !$isRejected && !in_array($ticket->status, ['Done', 'Cancel'], true))
                    <section class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 p-5">
                        <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Linked Visits</h2>
                        <p class="mt-2 text-sm leading-relaxed text-gray-600 dark:text-gray-300">
                            This ticket has linked visits. Submit completion through the Visit module until final completion is available.
                        </p>
                    </section>
                @endif
            </aside>
        </div>

        {{-- Existing files and their delete forms are intentionally outside the update form. --}}
        <section class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 p-5 sm:p-6"
                 x-data="{
                    open: false,
                    media: '',
                    isVideo: false,
                    trigger: null,
                    openMedia(button) {
                        this.trigger = button;
                        this.media = button.dataset.mediaUrl;
                        this.isVideo = button.dataset.isVideo === 'true';
                        this.open = true;
                        this.$nextTick(() => this.$refs.closePreview.focus());
                    },
                    closeMedia() {
                        this.open = false;
                        this.media = '';
                        this.isVideo = false;
                        if (this.trigger) this.trigger.focus();
                    }
                 }"
                 @keydown.escape.window="if (open) closeMedia()">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-semibold text-gray-900 dark:text-white">Existing Documentation</h2>
                <span class="text-xs text-gray-500 dark:text-gray-400">{{ $ticket->images->count() }} files</span>
            </div>

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4">
                @forelse ($ticket->images as $media)
                    @php
                        $isVideo = strtolower(pathinfo((string) $media->path, PATHINFO_EXTENSION)) === 'mp4';
                        $mediaUrl = asset('storage/' . $media->path);
                    @endphp

                    <div class="min-w-0 overflow-hidden rounded-lg border border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-900/40">
                        <button type="button"
                                data-media-url="{{ $mediaUrl }}" data-is-video="{{ $isVideo ? 'true' : 'false' }}"
                                @click="openMedia($el)" aria-label="{{ $isVideo ? 'Preview video' : 'Preview image' }} {{ $loop->iteration }}"
                                class="group relative block aspect-square w-full overflow-hidden bg-gray-100 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-blue-500 dark:bg-gray-900">
                            @if ($isVideo)
                                <video class="h-full w-full object-cover" muted playsinline preload="metadata" aria-hidden="true">
                                    <source src="{{ $mediaUrl }}" type="video/mp4">
                                </video>
                                <span class="absolute inset-0 flex items-center justify-center bg-black/20">
                                    <span class="rounded-full bg-black/60 px-3 py-2 text-sm font-semibold text-white" aria-hidden="true">&#9654;</span>
                                </span>
                                <span class="absolute bottom-2 right-2 rounded bg-black/70 px-2 py-1 text-xs text-white">Video</span>
                            @else
                                <img src="{{ $mediaUrl }}" alt="Documentation {{ $loop->iteration }}" loading="lazy"
                                     class="h-full w-full object-cover transition duration-200 group-hover:scale-105">
                            @endif
                        </button>

                        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-gray-200 px-3 py-2 dark:border-gray-700">
                            <span class="text-xs font-medium text-gray-600 dark:text-gray-300">{{ $isVideo ? 'Video' : 'Image' }} {{ $loop->iteration }}</span>
                            @if (!$isLocked)
                                <form action="{{ route('ticket.images.destroy', $media->id) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" onclick="return confirm('Yakin hapus media ini?')"
                                            class="rounded px-2 py-1 text-xs font-medium text-red-700 hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-500 dark:text-red-400 dark:hover:bg-red-900/30">
                                        Delete
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="col-span-full rounded-lg border border-dashed border-gray-300 px-4 py-8 text-center text-sm text-gray-500 dark:border-gray-600 dark:text-gray-400">
                        No media attached.
                    </div>
                @endforelse
            </div>

            <template x-teleport="body">
                <div x-show="open" style="display: none;" @click.self="closeMedia()"
                     role="dialog" aria-modal="true" aria-label="Media preview"
                     class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/80 p-4">
                    <div class="relative flex max-h-full w-full max-w-5xl flex-col items-end gap-3">
                        <button type="button" x-ref="closePreview" @click="closeMedia()"
                                class="rounded-lg bg-gray-800 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-white">
                            Close <span aria-hidden="true">&times;</span>
                        </button>
                        <div class="flex w-full justify-center overflow-hidden rounded-lg">
                            <template x-if="open && isVideo">
                                <video :src="media" controls autoplay playsinline class="max-h-[78vh] max-w-full rounded-lg">
                                    Your browser does not support video playback.
                                </video>
                            </template>
                            <template x-if="open && !isVideo">
                                <img :src="media" alt="Documentation preview" class="max-h-[78vh] max-w-full rounded-lg object-contain">
                            </template>
                        </div>
                    </div>
                </div>
            </template>
        </section>
    </div>

    {{-- Flowbite modal: its controls submit the original multipart update form. --}}
    @if ($canSubmitCompletion)
        <div id="submitCompletionModal" tabindex="-1" aria-hidden="true"
             class="hidden fixed inset-0 z-50 h-full w-full items-center justify-center overflow-y-auto overflow-x-hidden p-4">
            <div class="relative w-full max-w-lg max-h-full">
                <div class="relative rounded-xl border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center justify-between gap-4 border-b border-gray-200 p-5 dark:border-gray-700">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                            {{ $isRejected ? 'Resubmit Completion' : 'Submit Completion' }}
                        </h3>
                        <button type="button" data-modal-hide="submitCompletionModal" aria-label="Close"
                                class="rounded-lg px-2 text-2xl text-gray-500 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-white">&times;</button>
                    </div>

                    <div class="space-y-5 p-5">
                        <p class="text-sm text-gray-600 dark:text-gray-300">
                            Submit this ticket for completion approval?
                        </p>
                        <div class="rounded-lg bg-purple-50 p-4 text-sm text-purple-800 dark:bg-purple-900/20 dark:text-purple-300">
                            <ul class="list-disc space-y-1 pl-5">
                                <li>All changes and selected documentation will be saved.</li>
                                <li>The ticket status will change to Pending.</li>
                                <li>Fields stay locked until reviewed.</li>
                            </ul>
                        </div>

                        <div>
                            <label for="completion_notes" class="{{ $labelClass }}">Completion Notes</label>
                            <textarea id="completion_notes" name="completion_notes" form="ticketForm" rows="4" maxlength="5000"
                                      class="{{ $inputClass }}" placeholder="Describe the completed work...">{{ old('completion_notes') }}</textarea>
                            @error('completion_notes')
                                <p class="mt-2 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="flex flex-wrap justify-end gap-3 border-t border-gray-200 p-5 dark:border-gray-700">
                        <button type="button" data-modal-hide="submitCompletionModal" class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-gray-400 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600">Cancel</button>
                        <button type="submit" id="confirmCompletionButton" form="ticketForm" name="action" value="submit_completion"
                                class="rounded-lg bg-green-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 dark:focus:ring-offset-gray-800">
                            {{ $isRejected ? 'Confirm Resubmit' : 'Confirm Submit' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Keep the linked-ticket finalization modal separate from the edit form. --}}
    @if ($canSubmitFinalCompletion && $ticket->start_date)
        @include('tickets.partials.final-completion-modal', ['ticket' => $ticket])
    @endif

    <script>
        (() => {
            function initializeEditForm() {
                const isLocked = @json($isLocked);
                const canSubmitCompletion = @json($canSubmitCompletion);
                const statusInput = document.getElementById('status');
                const completionButton = document.getElementById('submitCompletionButton');
                const confirmCompletionButton = document.getElementById('confirmCompletionButton');
                const fileInput = document.getElementById('images');
                const preview = document.getElementById('imagePreview');
                let previewUrls = [];

                const startDateInput = document.getElementById('start_date');
                const dateFinishInput = document.getElementById('date_finish');
                const dateFinishWrapper = document.getElementById('dateFinishWrapper');

                function syncDateFields() {
                    if (!statusInput || !startDateInput || !dateFinishInput || !dateFinishWrapper || isLocked) return;
                    const status = statusInput.value;
                    const showDateFinish = ['Done', 'Cancel'].includes(status);
                    dateFinishWrapper.classList.toggle('hidden', !showDateFinish);
                    dateFinishInput.disabled = !showDateFinish;
                    dateFinishInput.required = status === 'Done';
                    startDateInput.required = status === 'Done';
                }

                function syncCompletionButton() {
                    if (!statusInput) return;
                    const allowed = !isLocked && canSubmitCompletion && statusInput.value === 'InProgress';
                    if (completionButton) {
                        completionButton.disabled = !allowed;
                        completionButton.classList.toggle('hidden', !allowed);
                    }
                    if (confirmCompletionButton) confirmCompletionButton.disabled = !allowed;
                }

                if (statusInput) {
                    statusInput.addEventListener('change', syncDateFields);
                    syncDateFields();
                    statusInput.addEventListener('change', syncCompletionButton);
                    syncCompletionButton();
                }

                function clearPreview() {
                    if (preview) preview.replaceChildren();
                    previewUrls.forEach(url => URL.revokeObjectURL(url));
                    previewUrls = [];
                }

                if (fileInput && preview && !isLocked) {
                    fileInput.addEventListener('change', () => {
                        clearPreview();

                        Array.from(fileInput.files ?? []).forEach(file => {
                            const isVideo = file.type === 'video/mp4' || /\.mp4$/i.test(file.name);
                            const isImage = !isVideo && (file.type.startsWith('image/') || /\.(jpe?g|png|gif|webp|bmp|avif|heic|heif)$/i.test(file.name));
                            const tile = document.createElement('div');
                            tile.className = 'min-w-0 overflow-hidden rounded-lg border border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-900/40';

                            if (isVideo || isImage) {
                                const url = URL.createObjectURL(file);
                                previewUrls.push(url);
                                const element = document.createElement(isVideo ? 'video' : 'img');
                                element.className = 'aspect-square w-full object-cover';
                                element.src = url;

                                if (isVideo) {
                                    element.controls = true;
                                    element.playsInline = true;
                                    element.preload = 'metadata';
                                } else {
                                    element.alt = file.name;
                                }
                                tile.appendChild(element);
                            }

                            const caption = document.createElement('p');
                            caption.className = 'truncate px-2 py-2 text-xs text-gray-600 dark:text-gray-300';
                            caption.textContent = file.name;
                            caption.title = file.name;
                            tile.appendChild(caption);
                            preview.appendChild(tile);
                        });
                    });

                    window.addEventListener('pagehide', event => {
                        if (!event.persisted) clearPreview();
                    });
                }
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initializeEditForm, { once: true });
            } else {
                initializeEditForm();
            }
        })();
    </script>
</x-app-layout>
    