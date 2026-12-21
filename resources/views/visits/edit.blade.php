<x-app-layout>
    @php
        $isPending = $visits->status === 'Pending';
        $isFinished = $visits->status === 'Finished';
        $isLocked = $isPending || $isFinished;
        $latestApproval = $visits->latestCompletionApproval;
        $isRejected = $latestApproval?->status === 'Rejected';

        $canSubmitCompletion = !$isLocked
            && $visits->status === 'InProgress'
            && auth()->user()->canSubmitCompletionRequest();

        $allowedStatuses = ['Open', 'InProgress'];
        if (auth()->user()->hasAnyRole(['superadmin', 'admin1'])) {
            $allowedStatuses[] = 'Reschedule';
            $allowedStatuses[] = 'Cancelled';
        }

        $selectedStatus = $isLocked ? $visits->status : old('status', $visits->status);
        if (!$isLocked && !in_array($selectedStatus, $allowedStatuses, true)) {
            $selectedStatus = $visits->status;
        }

        $selectedEmployeeId = $isLocked ? $visits->employee_id : old('employee_id', $visits->employee_id);
        $selectedOutletId = $isLocked ? $visits->outlet_id : old('outlet_id', $visits->outlet_id);

        if (filled($selectedEmployeeId)
            && (string) $selectedEmployeeId !== (string) $visits->employee_id
            && !collect($employees)->contains('id', $selectedEmployeeId)) {
            $selectedEmployeeId = $visits->employee_id;
        }
        if (filled($selectedOutletId)
            && (string) $selectedOutletId !== (string) $visits->outlet_id
            && !collect($outlets)->contains('id', $selectedOutletId)) {
            $selectedOutletId = $visits->outlet_id;
        }
        $selectedTicketId = $isLocked ? $visits->ticket_id : old('ticket_id', $visits->ticket_id);
        $currentTicket = $visits->ticket;

        // New links may only use active tickets; always retain the existing association.
        $availableTickets = collect($tickets)
            ->filter(fn ($item) => in_array($item->status, ['Open', 'InProgress'], true)
                || (string) $item->id === (string) $visits->ticket_id)
            ->unique('id')
            ->values();

        if ($currentTicket && !$availableTickets->contains('id', $currentTicket->id)) {
            $availableTickets->prepend($currentTicket);
        }

        // Do not silently clear the current link after an invalid old selection.
        if (filled($selectedTicketId)
            && (string) $selectedTicketId !== (string) $visits->ticket_id
            && !$availableTickets->contains('id', $selectedTicketId)) {
            $selectedTicketId = $visits->ticket_id;
        }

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
            <a href="{{ route('visits.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-gray-600 transition hover:text-blue-600 dark:text-gray-400 dark:hover:text-blue-400">
                <span aria-hidden="true">&larr;</span> Back to Visit Schedule
            </a>
            <h1 class="mt-4 text-2xl font-bold tracking-tight text-gray-900 dark:text-white sm:text-3xl">Edit Visit Schedule</h1>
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

        <section class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 p-5 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="min-w-0">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Visit Schedule #{{ $visits->id }}</p>
                    <h2 class="mt-1 break-words text-xl font-semibold text-gray-900 dark:text-white sm:text-2xl">{{ $currentTicket?->ticketing ?? 'Visit Only' }}</h2>
                    @if ($currentTicket?->problem)
                        <p class="mt-1 break-words text-sm text-gray-600 dark:text-gray-300">{{ $currentTicket->problem }}</p>
                    @endif
                </div>
                <div class="flex flex-wrap gap-3">
                    <div>
                        <p class="mb-1 text-xs font-medium text-gray-500 dark:text-gray-400">Visit Status</p>
                        <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-3 py-1 text-xs font-semibold {{ $statusClasses[$visits->status ?? ''] ?? $defaultStatusClass }}"><span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>{{ $visits->status ?? '-' }}</span>
                    </div>
                    @if ($currentTicket)
                        <div>
                            <p class="mb-1 text-xs font-medium text-gray-500 dark:text-gray-400">Ticket Status</p>
                            <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-3 py-1 text-xs font-semibold {{ $statusClasses[$currentTicket->status ?? ''] ?? $defaultStatusClass }}"><span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>{{ $currentTicket->status ?? '-' }}</span>
                        </div>
                    @endif
                </div>
            </div>
        </section>

        <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-3">
            <form action="{{ route('visits.update', $visits->id) }}" id="visitForm" method="POST" enctype="multipart/form-data" class="min-w-0 lg:col-span-2">
                @csrf
                @method('PUT')

                <fieldset @disabled($isLocked) class="min-w-0 space-y-5">
                    <legend class="sr-only">Edit visit information</legend>

                    <section class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 p-5 sm:p-6">
                        <h2 class="mb-5 text-base font-semibold text-gray-900 dark:text-white">Visit Information</h2>
                        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                            <div class="min-w-0">
                                <label for="employee_id" class="{{ $labelClass }}">IT Name / PIC</label>
                                <select id="employee_id" name="employee_id" class="{{ $inputClass }}">
                                    <option value="" disabled @selected((string) $selectedEmployeeId === '')>Select PIC</option>
                                    @if ($visits->employee_id !== null && !collect($employees)->contains('id', $visits->employee_id))
                                        <option value="{{ $visits->employee_id }}" @selected((string) $selectedEmployeeId === (string) $visits->employee_id)>
                                            {{ $visits->employee?->name ?? ('#' . $visits->employee_id) }} (Current)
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
                                <label for="outlet_id" class="{{ $labelClass }}">Outlet</label>
                                <select id="outlet_id" name="outlet_id" class="{{ $inputClass }}">
                                    <option value="" disabled @selected((string) $selectedOutletId === '')>Select outlet</option>
                                    @if ($visits->outlet_id !== null && !collect($outlets)->contains('id', $visits->outlet_id))
                                        <option value="{{ $visits->outlet_id }}" @selected((string) $selectedOutletId === (string) $visits->outlet_id)>
                                            {{ $visits->outlet?->name ?? ('#' . $visits->outlet_id) }} (Current)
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

                            <div class="min-w-0 sm:col-span-2">
                                <label for="ticket_id" class="{{ $labelClass }}">Ticket</label>
                                <select name="ticket_id" id="ticket_id" class="{{ $inputClass }}">
                                    <option value="" @selected((string) $selectedTicketId === '')>No linked ticket</option>
                                    @foreach ($availableTickets as $ticket)
                                        <option value="{{ $ticket->id }}" @selected((string) $selectedTicketId === (string) $ticket->id)>
                                            {{ $ticket->ticketing }} - {{ $ticket->problem }} ({{ $ticket->status }})
                                        </option>
                                    @endforeach
                                    @if ($visits->ticket_id !== null && !$availableTickets->contains('id', $visits->ticket_id))
                                        <option value="{{ $visits->ticket_id }}" @selected((string) $selectedTicketId === (string) $visits->ticket_id)>
                                            Ticket #{{ $visits->ticket_id }} (Current)
                                        </option>
                                    @endif
                                </select>
                                <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Only Open or InProgress tickets can be newly linked. The existing linked ticket remains listed.</p>
                                @error('ticket_id')
                                    <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="min-w-0">
                                <label for="tanggal_visit" class="{{ $labelClass }}">Visit Date</label>
                                <input type="datetime-local" name="tanggal_visit" id="tanggal_visit" required
                                       value="{{ $isLocked ? $visits->tanggal_visit?->format('Y-m-d\TH:i') : old('tanggal_visit', $visits->tanggal_visit?->format('Y-m-d\TH:i')) }}"
                                       class="{{ $inputClass }}">

                                @error('tanggal_visit')
                                    <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="min-w-0">
                                <label for="status" class="{{ $labelClass }}">Status</label>
                                <select id="status" name="status" class="{{ $inputClass }}" required>
                                    @if ($isLocked)
                                        <option value="{{ $visits->status }}" selected>{{ $visits->status }}</option>
                                    @else
                                        @if (!in_array($selectedStatus, $allowedStatuses, true))
                                            <option value="" disabled selected>{{ $visits->status ?? '-' }} — select status</option>
                                        @endif
                                        @foreach ($allowedStatuses as $status)
                                            <option value="{{ $status }}" @selected($selectedStatus === $status)>{{ $status }}</option>
                                        @endforeach
                                    @endif
                                </select>

                                @error('status')
                                    <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </section>

                    <section class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 p-5 sm:p-6">
                        <h2 class="mb-4 text-base font-semibold text-gray-900 dark:text-white">Description</h2>
                        <label for="description" class="sr-only">Description</label>
                        <textarea name="description" id="description" rows="5" class="{{ $inputClass }} resize-y" placeholder="Describe the work...">{{ $isLocked ? $visits->description : old('description', $visits->description) }}</textarea>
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
                                        class="rounded-lg bg-green-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 dark:focus:ring-offset-gray-800 w-full sm:w-auto ">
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
                    @elseif ($isFinished)
                        <div class="mt-4 rounded-lg bg-green-50 p-3 text-sm text-green-800 dark:bg-green-900/20 dark:text-green-300">
                            <p class="font-semibold">Visit Completed</p>
                            <p class="mt-1">This visit has been completed and is locked.</p>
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
                <span class="text-xs text-gray-500 dark:text-gray-400">{{ $visits->images->count() }} files</span>
            </div>

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4">
                @forelse ($visits->images as $media)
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
                                <form action="{{ route('visits.images.destroy', $media->id) }}" method="POST">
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
                            Submit this visit for completion approval?
                        </p>
                        <div class="rounded-lg bg-purple-50 p-4 text-sm text-purple-800 dark:bg-purple-900/20 dark:text-purple-300">
                            <ul class="list-disc space-y-1 pl-5">
                                <li>All changes and selected documentation will be saved.</li>
                                <li>The visit and any linked ticket will change to Pending.</li>
                                <li>Fields stay locked until reviewed.</li>
                            </ul>
                        </div>

                        <div>
                            <label for="completion_notes" class="{{ $labelClass }}">Completion Notes (Optional)</label>
                            <textarea id="completion_notes" name="completion_notes" form="visitForm" rows="4" maxlength="5000"
                                      class="{{ $inputClass }}" placeholder="Describe the completed work...">{{ old('completion_notes') }}</textarea>
                            @error('completion_notes')
                                <p class="mt-2 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="flex flex-wrap justify-end gap-3 border-t border-gray-200 p-5 dark:border-gray-700">
                        <button type="button" data-modal-hide="submitCompletionModal" class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-gray-400 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600">Cancel</button>
                        <button type="submit" id="confirmCompletionButton" form="visitForm" name="action" value="submit_completion"
                                class="rounded-lg bg-green-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 dark:focus:ring-offset-gray-800">
                            {{ $isRejected ? 'Confirm Resubmit' : 'Confirm Submit' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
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



                function syncCompletionButton() {
                    if (!statusInput) return;
                    const allowed = !isLocked && canSubmitCompletion && statusInput.value === 'InProgress';
                    if (completionButton) {
                        completionButton.disabled = !allowed;

                    }
                    if (confirmCompletionButton) confirmCompletionButton.disabled = !allowed;
                }

                if (statusInput) {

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
