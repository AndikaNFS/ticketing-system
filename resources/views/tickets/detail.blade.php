<x-app-layout>
    <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">

        {{-- Page header --}}
        <header class="mb-6">
            <a href="{{ route('tickets.index') }}"
               class="inline-flex items-center gap-2 text-sm font-medium text-gray-600 transition hover:text-blue-600 dark:text-gray-400 dark:hover:text-blue-400">
                <span aria-hidden="true">&larr;</span>
                Back to Ticketing
            </a>

            <h1 class="mt-4 text-2xl font-bold tracking-tight text-gray-900 dark:text-white sm:text-3xl">
                Ticketing Details
            </h1>
        </header>

        @forelse ($ticket as $detail)
            @php
                $linkedVisits = $detail->visits;
                $latestApproval = $detail->completionApprovals->first();
                $description = trim((string) $detail->description);

                // Retain the controller's edit record when it is the same ticket.
                $editedTicket = isset($edit) && (string) $edit->id === (string) $detail->id
                    ? $edit
                    : $detail;

                $totalVisits = $linkedVisits->count();
                $cancelledVisits = $linkedVisits->where('status', 'Cancelled')->count();
                $finishedVisits = $linkedVisits->where('status', 'Finished')->count();
                $requiredVisits = $totalVisits - $cancelledVisits;
                $remainingVisits = max(0, $requiredVisits - $finishedVisits);
                $progress = $requiredVisits > 0
                    ? round(($finishedVisits / $requiredVisits) * 100)
                    : 0;

                $statusClasses = [
                    'Open' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300',
                    'InProgress' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
                    'Pending' => 'bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300',
                    'Done' => 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
                    'Finished' => 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
                    'Reschedule' => 'bg-orange-100 text-orange-800 dark:bg-orange-900/40 dark:text-orange-300',
                    'Cancel' => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
                    'Cancelled' => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
                    'Approved' => 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
                    'Rejected' => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
                ];

                $defaultStatusClass = 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300';
                $ticketStatusClass = $statusClasses[$detail->status ?? ''] ?? $defaultStatusClass;
                $approvalStatusClass = $statusClasses[$latestApproval?->status ?? ''] ?? $defaultStatusClass;
            @endphp

            <article class="mb-8 space-y-5">

                {{-- Main ticket information --}}
                <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-gray-200 p-5 dark:border-gray-700 sm:p-6">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">
                                Ticketing ID
                            </p>
                            <h2 class="mt-1 break-words text-xl font-semibold text-gray-900 dark:text-white sm:text-2xl">
                                {{ $detail->ticketing ?? '-' }}
                            </h2>
                            <p class="mt-1 whitespace-pre-wrap break-words text-sm text-gray-600 dark:text-gray-300"><span class="font-medium">Problem:</span> {{ $detail->problem ?? '-' }}</p>
                        </div>

                        <div>
                            <p class="mb-1 text-xs font-medium text-gray-500 dark:text-gray-400">Ticket Status</p>
                            <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold {{ $ticketStatusClass }}">
                                <span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>
                                {{ $detail->status ?? '-' }}
                            </span>
                        </div>
                    </div>

                    <dl class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6 lg:grid-cols-3">
                        <div class="min-w-0">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Outlet</dt>
                            <dd class="mt-1 break-words font-medium text-gray-900 dark:text-white">
                                {{ $detail->outlet?->name ?? '-' }}
                            </dd>
                        </div>

                        <div class="min-w-0">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">IT Name / PIC</dt>
                            <dd class="mt-1 break-words font-medium text-gray-900 dark:text-white">
                                {{ $detail->employee?->name ?? '-' }}
                            </dd>
                        </div>

                        <div class="min-w-0">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Work Duration</dt>
                            <dd class="mt-1 break-words font-medium text-gray-900 dark:text-white">
                                {{ filled($detail->lama_pengerjaan) ? $detail->lama_pengerjaan : '-' }}
                            </dd>
                        </div>

                        <div class="min-w-0">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Start Date</dt>
                            <dd class="mt-1 font-medium text-gray-900 dark:text-white">
                                {{ $detail->start_date?->format('d M Y') ?? '-' }}
                            </dd>
                            @if ($detail->start_date)
                                <dd class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">
                                    {{ $detail->start_date->format('H:i') }}
                                </dd>
                            @endif
                        </div>

                        <div class="min-w-0">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Finish Date</dt>
                            <dd class="mt-1 font-medium text-gray-900 dark:text-white">
                                {{ $detail->date_finish?->format('d M Y') ?? '-' }}
                            </dd>
                            @if ($detail->date_finish)
                                <dd class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">
                                    {{ $detail->date_finish->format('H:i') }}
                                </dd>
                            @endif
                        </div>

                        <div class="min-w-0">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Created At</dt>
                            <dd class="mt-1 font-medium text-gray-900 dark:text-white">
                                {{ $detail->created_at?->format('d M Y') ?? '-' }}
                            </dd>
                            @if ($detail->created_at)
                                <dd class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">
                                    {{ $detail->created_at->format('H:i') }}
                                </dd>
                            @endif
                        </div>
                    </dl>

                    {{-- Audit information --}}
                    <dl class="grid grid-cols-1 gap-4 border-t border-gray-200 bg-gray-50 px-5 py-4 dark:border-gray-700 dark:bg-gray-900/20 sm:grid-cols-3 sm:px-6">
                        <div class="min-w-0">
                            <dt class="text-xs text-gray-500 dark:text-gray-400">Created By</dt>
                            <dd class="mt-1 break-words text-sm font-medium text-gray-800 dark:text-gray-200">
                                {{ filled($detail->user) ? $detail->user : '-' }}
                            </dd>
                        </div>
                        <div class="min-w-0">
                            <dt class="text-xs text-gray-500 dark:text-gray-400">Edited By</dt>
                            <dd class="mt-1 break-words text-sm font-medium text-gray-800 dark:text-gray-200">
                                {{ $editedTicket->editor?->name ?? '-' }}
                            </dd>
                        </div>
                        <div class="min-w-0">
                            <dt class="text-xs text-gray-500 dark:text-gray-400">Last Edited</dt>
                            <dd class="mt-1 text-sm font-medium text-gray-800 dark:text-gray-200">
                                {{ $editedTicket->updated_at?->format('d M Y H:i') ?? '-' }}
                            </dd>
                        </div>
                    </dl>
                </section>

                {{-- Description, approval and documentation --}}
                <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-3">
                    <div class="min-w-0 space-y-5 lg:col-span-2">

                        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:p-6">
                            <h2 class="mb-4 text-base font-semibold text-gray-900 dark:text-white">Description</h2>

                            {{-- Inline content avoids whitespace from Blade indentation. --}}
                            <div class="min-h-24 whitespace-pre-wrap break-words rounded-lg border border-gray-200 bg-gray-50 p-4 text-sm leading-relaxed text-gray-700 dark:border-gray-600 dark:bg-gray-900/40 dark:text-gray-200">{{ $description !== '' ? $description : '-' }}</div>
                        </section>

                        {{-- Documentation / Media --}}
                        <section
                            class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:p-6"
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
                            @keydown.escape.window="if (open) closeMedia()"
                        >
                            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                                <h2 class="text-base font-semibold text-gray-900 dark:text-white">Media</h2>
                                <span class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ $detail->images->count() }} files
                                </span>
                            </div>

                            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4">
                                @forelse ($detail->images as $media)
                                    @php
                                        $isVideo = strtolower(pathinfo((string) $media->path, PATHINFO_EXTENSION)) === 'mp4';
                                        $mediaUrl = asset('storage/' . $media->path);
                                    @endphp

                                    <button
                                        type="button"
                                        data-media-url="{{ $mediaUrl }}"
                                        data-is-video="{{ $isVideo ? 'true' : 'false' }}"
                                        @click="openMedia($el)"
                                        aria-label="{{ $isVideo ? 'Preview video' : 'Preview image' }} {{ $loop->iteration }}"
                                        class="group relative aspect-square w-full overflow-hidden rounded-lg border border-gray-200 bg-gray-100 text-left focus:outline-none focus:ring-2 focus:ring-blue-500 dark:border-gray-700 dark:bg-gray-900"
                                    >
                                        @if ($isVideo)
                                            <video class="h-full w-full object-cover" muted playsinline preload="metadata" aria-hidden="true">
                                                <source src="{{ $mediaUrl }}" type="video/mp4">
                                            </video>
                                            <span class="absolute inset-0 flex items-center justify-center bg-black/20">
                                                <span class="rounded-full bg-black/60 px-3 py-2 text-sm font-semibold text-white" aria-hidden="true">&#9654;</span>
                                            </span>
                                            <span class="absolute bottom-2 right-2 rounded bg-black/70 px-2 py-1 text-xs font-medium text-white">Video</span>
                                        @else
                                            <img src="{{ $mediaUrl }}"
                                                 alt="Ticket documentation {{ $loop->iteration }}"
                                                 loading="lazy"
                                                 class="h-full w-full object-cover transition duration-200 group-hover:scale-105">
                                        @endif
                                    </button>
                                @empty
                                    <div class="col-span-full rounded-lg border border-dashed border-gray-300 px-4 py-8 text-center text-sm text-gray-500 dark:border-gray-600 dark:text-gray-400">
                                        No media attached.
                                    </div>
                                @endforelse
                            </div>

                            {{-- Read-only image / video preview --}}
                            <template x-teleport="body">
                                <div
                                    x-show="open"
                                    style="display: none;"
                                    @click.self="closeMedia()"
                                    role="dialog"
                                    aria-modal="true"
                                    aria-label="Media preview"
                                    class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/80 p-4"
                                >
                                    <div class="relative flex max-h-full w-full max-w-5xl flex-col items-end gap-3">
                                        <button type="button"
                                                x-ref="closePreview"
                                                @click="closeMedia()"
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
                                                <img :src="media" alt="Ticket media preview" class="max-h-[78vh] max-w-full rounded-lg object-contain">
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </section>
                    </div>

                    {{-- Latest completion approval --}}
                    <aside class="min-w-0 rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:p-6">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <h2 class="text-base font-semibold text-gray-900 dark:text-white">Completion Approval</h2>

                            @if ($latestApproval)
                                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold {{ $approvalStatusClass }}">
                                    <span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>
                                    {{ $latestApproval->status }}
                                </span>
                            @endif
                        </div>

                        @if ($latestApproval)
                            <dl class="mt-5 divide-y divide-gray-100 text-sm dark:divide-gray-700">
                                <div class="space-y-3 pb-4">
                                    <div>
                                        <dt class="text-gray-500 dark:text-gray-400">Approval Type</dt>
                                        <dd class="mt-1 break-words font-medium text-gray-900 dark:text-white">
                                            {{ $latestApproval->request_kind === 'linked_ticket_finalization' ? 'Linked Ticket Finalization' : ($latestApproval->approval_type ?? '-') }}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="text-gray-500 dark:text-gray-400">Visit ID</dt>
                                        <dd class="mt-1 font-medium text-gray-900 dark:text-white">
                                            {{ $latestApproval->visit_id ? '#' . $latestApproval->visit_id : '-' }}
                                        </dd>
                                    </div>
                                </div>

                                <div class="py-4">
                                    <dt class="text-gray-500 dark:text-gray-400">Submitted By</dt>
                                    <dd class="mt-1 break-words font-medium text-gray-900 dark:text-white">
                                        {{ $latestApproval->submitter?->name ?? '-' }}
                                    </dd>
                                    <dt class="mt-2 text-xs text-gray-500 dark:text-gray-400">Submitted At</dt>
                                    <dd class="mt-0.5 text-gray-700 dark:text-gray-300">
                                        {{ $latestApproval->submitted_at?->format('d M Y H:i') ?? '-' }}
                                    </dd>
                                </div>

                                <div class="py-4">
                                    <dt class="text-gray-500 dark:text-gray-400">Reviewed By</dt>
                                    <dd class="mt-1 break-words font-medium text-gray-900 dark:text-white">
                                        {{ $latestApproval->reviewer?->name ?? '-' }}
                                    </dd>
                                    <dt class="mt-2 text-xs text-gray-500 dark:text-gray-400">Reviewed At</dt>
                                    <dd class="mt-0.5 text-gray-700 dark:text-gray-300">
                                        {{ $latestApproval->reviewed_at?->format('d M Y H:i') ?? '-' }}
                                    </dd>
                                </div>
                            </dl>

                            @if (filled($latestApproval->completion_notes))
                                <div class="border-t border-gray-100 pt-4 dark:border-gray-700">
                                    <h3 class="text-sm font-medium text-gray-900 dark:text-white">Completion Notes</h3>
                                    <p class="mt-2 whitespace-pre-wrap break-words text-sm leading-relaxed text-gray-600 dark:text-gray-300">{{ trim((string) $latestApproval->completion_notes) }}</p>
                                </div>
                            @endif

                            @switch ($latestApproval->status)
                                @case ('Pending')
                                    <div class="mt-4 rounded-lg bg-purple-50 p-3 text-sm leading-relaxed text-purple-800 dark:bg-purple-900/20 dark:text-purple-300">
                                        Waiting for approval from an approver.
                                    </div>
                                    @break

                                @case ('Approved')
                                    <div class="mt-4 rounded-lg bg-green-50 p-3 text-sm leading-relaxed text-green-800 dark:bg-green-900/20 dark:text-green-300">
                                        The completion request has been approved.
                                        @if ($detail->status === 'InProgress')
                                            This ticket is still in progress.
                                        @endif
                                    </div>
                                    @break

                                @case ('Rejected')
                                    <div class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-800 dark:bg-red-900/20 dark:text-red-300">
                                        <h3 class="font-semibold">Rejection Reason</h3>
                                        <p class="mt-1 whitespace-pre-wrap break-words leading-relaxed">{{ trim((string) $latestApproval->rejection_reason) !== '' ? trim((string) $latestApproval->rejection_reason) : '-' }}</p>
                                    </div>
                                    @break
                            @endswitch
                        @else
                            <p class="mt-4 rounded-lg bg-gray-50 p-4 text-sm text-gray-500 dark:bg-gray-900/40 dark:text-gray-400">
                                No completion request yet.
                            </p>
                        @endif
                    </aside>
                </div>

                {{-- Linked visits: progress is informational, not ticket completion. --}}
                <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 p-5 dark:border-gray-700 sm:p-6">
                        <h2 class="text-base font-semibold text-gray-900 dark:text-white">Visit Completion Progress</h2>
                        @if ($totalVisits > 0)
                            <span class="text-sm text-gray-500 dark:text-gray-400">
                                {{ $finishedVisits }} of {{ $requiredVisits }} required visits completed
                            </span>
                        @endif
                    </div>

                    @if ($totalVisits > 0)
                        <div class="space-y-5 p-5 sm:p-6">
                            <div>
                                <div class="mb-2 flex items-center justify-between gap-2 text-sm">
                                    <span class="font-medium text-gray-700 dark:text-gray-300">Visit Completion</span>
                                    <span class="font-semibold text-green-700 dark:text-green-400">
                                        {{ $requiredVisits > 0 ? $progress . '%' : 'N/A' }}
                                    </span>
                                </div>
                                <div class="h-2.5 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700"
                                     role="progressbar"
                                     aria-label="Visit completion progress"
                                     aria-valuemin="0"
                                     aria-valuemax="100"
                                     @if ($requiredVisits > 0)
                                         aria-valuenow="{{ $progress }}"
                                     @else
                                         aria-valuetext="No required visits"
                                     @endif
                                >
                                    <div class="h-full rounded-full bg-green-500 transition-all" style="width: {{ $progress }}%"></div>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                                <div class="rounded-lg bg-gray-50 p-3 dark:bg-gray-900/40">
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Total Visits</p>
                                    <p class="mt-1 text-xl font-bold tabular-nums text-gray-900 dark:text-white">{{ $totalVisits }}</p>
                                </div>
                                <div class="rounded-lg bg-green-50 p-3 dark:bg-green-900/20">
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Finished</p>
                                    <p class="mt-1 text-xl font-bold tabular-nums text-green-700 dark:text-green-400">{{ $finishedVisits }}</p>
                                </div>
                                <div class="rounded-lg bg-amber-50 p-3 dark:bg-amber-900/20">
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Remaining</p>
                                    <p class="mt-1 text-xl font-bold tabular-nums text-amber-700 dark:text-amber-400">{{ $remainingVisits }}</p>
                                </div>
                                <div class="rounded-lg bg-gray-50 p-3 dark:bg-gray-900/40">
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Cancelled</p>
                                    <p class="mt-1 text-xl font-bold tabular-nums text-gray-700 dark:text-gray-300">{{ $cancelledVisits }}</p>
                                </div>
                            </div>

                            <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                                <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                                    <thead class="bg-gray-50 text-xs uppercase text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                                        <tr>
                                            <th scope="col" class="px-4 py-3">Visit</th>
                                            <th scope="col" class="px-4 py-3">PIC</th>
                                            <th scope="col" class="px-4 py-3">Date</th>
                                            <th scope="col" class="px-4 py-3">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                        @foreach ($linkedVisits->sortBy('tanggal_visit') as $linkedVisit)
                                            @php
                                                $visitStatusClass = $statusClasses[$linkedVisit->status ?? ''] ?? $defaultStatusClass;
                                            @endphp
                                            <tr class="transition hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                                <td class="whitespace-nowrap px-4 py-3">
                                                    <a href="{{ route('visits.detail', $linkedVisit->id) }}"
                                                       class="font-medium text-blue-600 hover:underline dark:text-blue-400">
                                                        #{{ $linkedVisit->id }}
                                                    </a>
                                                </td>
                                                <td class="px-4 py-3">
                                                    {{ $linkedVisit->employee?->name ?? '-' }}
                                                </td>
                                                <td class="whitespace-nowrap px-4 py-3">
                                                    {{ $linkedVisit->tanggal_visit?->format('d M Y H:i') ?? '-' }}
                                                </td>
                                                <td class="px-4 py-3">
                                                    <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-3 py-1 text-xs font-semibold {{ $visitStatusClass }}">
                                                        <span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>
                                                        {{ $linkedVisit->status ?? '-' }}
                                                    </span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            @if ($cancelledVisits > 0)
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ $cancelledVisits }} cancelled visit(s) excluded from completion progress.
                                </p>
                            @endif

                            {{-- 100% visit completion does not imply Ticket Done. --}}
                            @if ($detail->status === 'Done')
                                <div class="rounded-lg bg-green-50 p-3 text-sm text-green-800 dark:bg-green-900/20 dark:text-green-300">
                                    This ticket is marked as Done.
                                </div>
                            @elseif ($detail->status === 'Cancel')
                                <div class="rounded-lg bg-red-50 p-3 text-sm text-red-800 dark:bg-red-900/20 dark:text-red-300">
                                    This ticket has been cancelled.
                                </div>
                            @elseif ($detail->status === 'Pending')
                                <div class="rounded-lg bg-purple-50 p-3 text-sm text-purple-800 dark:bg-purple-900/20 dark:text-purple-300">
                                    Waiting for completion approval.
                                </div>
                            @elseif ($requiredVisits === 0)
                                <div class="rounded-lg bg-gray-50 p-3 text-sm text-gray-700 dark:bg-gray-900/40 dark:text-gray-300">
                                    All linked visits have been cancelled. There are no required visits to complete.
                                </div>
                            @elseif ($remainingVisits === 0)
                                <div class="rounded-lg bg-amber-50 p-3 text-sm text-amber-800 dark:bg-amber-900/20 dark:text-amber-300">
                                    All required visits are finished. Ticket status remains {{ $detail->status ?? '-' }} until ticket completion is confirmed.
                                </div>
                            @else
                                <div class="rounded-lg bg-gray-50 p-3 text-sm text-gray-700 dark:bg-gray-900/40 dark:text-gray-300">
                                    Waiting for {{ $remainingVisits }} remaining visit(s) to be completed.
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="px-5 py-6 text-sm text-gray-500 dark:text-gray-400 sm:px-6">
                            No linked visits. Completion is handled through the ticket-only approval flow.
                        </div>
                    @endif
                </section>

                {{-- Existing approval history --}}
                <div class="min-w-0 overflow-x-auto">
                    @include('completion-approvals.history', ['approvalHistory' => $detail->completionApprovals])
                </div>
            </article>
        @empty
            <div class="rounded-xl border border-gray-200 bg-white p-8 text-center text-sm text-gray-500 dark:border-gray-700 dark:bg-gray-800">
                No ticket details found.
            </div>
        @endforelse
    </div>
</x-app-layout>
