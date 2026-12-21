<x-app-layout>
    <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">

        {{-- Page header --}}
        <header class="mb-6">
            <a href="{{ route('visits.index') }}"
               class="inline-flex items-center gap-2 text-sm font-medium text-gray-600 transition hover:text-blue-600 dark:text-gray-400 dark:hover:text-blue-400">
                <span aria-hidden="true">&larr;</span>
                Back to Visit Schedule
            </a>

            <h1 class="mt-4 text-2xl font-bold tracking-tight text-gray-900 dark:text-white sm:text-3xl">
                Visit Schedule Details
            </h1>
        </header>

        @forelse ($visits as $detail)
            @php
                $ticket = $detail->ticket;
                $latestApproval = $detail->latestCompletionApproval;
                $description = trim((string) $detail->description);

                $visitStatusClasses = match ($detail->status) {
                    'Open' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300',
                    'InProgress' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
                    'Pending' => 'bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300',
                    'Finished' => 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
                    'Reschedule' => 'bg-orange-100 text-orange-800 dark:bg-orange-900/40 dark:text-orange-300',
                    'Cancelled' => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
                    default => 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300',
                };

                $ticketStatusClasses = match ($ticket?->status) {
                    'Open' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300',
                    'InProgress' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
                    'Pending' => 'bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300',
                    'Done' => 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
                    'Cancel' => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
                    default => 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300',
                };

                $approvalStatusClasses = match ($latestApproval?->status) {
                    'Pending' => 'bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300',
                    'Approved' => 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
                    'Rejected' => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
                    default => 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300',
                };
            @endphp

            <article class="mb-8 space-y-5">

                {{-- Main information --}}
                <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-gray-200 p-5 dark:border-gray-700 sm:p-6">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">
                                Ticketing ID
                            </p>
                            <h2 class="mt-1 break-words text-xl font-semibold text-gray-900 dark:text-white sm:text-2xl">
                                {{ $ticket?->ticketing ?? 'Visit Only' }}
                            </h2>

                            @if ($ticket?->problem)
                                <p class="mt-1 break-words text-sm text-gray-600 dark:text-gray-300">
                                    <span class="font-medium">Problem:</span> {{ $ticket->problem }}
                                </p>
                            @endif
                        </div>

                        {{-- Separate badges: Visit may be Finished while Ticket is InProgress --}}
                        <div class="flex flex-wrap items-start gap-3">
                            <div>
                                <p class="mb-1 text-xs font-medium text-gray-500 dark:text-gray-400">Visit Status</p>
                                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold {{ $visitStatusClasses }}">
                                    <span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>
                                    {{ $detail->status ?? '-' }}
                                </span>
                            </div>

                            @if ($ticket)
                                <div>
                                    <p class="mb-1 text-xs font-medium text-gray-500 dark:text-gray-400">Ticket Status</p>
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold {{ $ticketStatusClasses }}">
                                        <span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>
                                        {{ $ticket->status ?? '-' }}
                                    </span>
                                </div>
                            @endif
                        </div>
                    </div>

                    <dl class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-3 sm:p-6">
                        <div class="min-w-0">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Outlet</dt>
                            <dd class="mt-1 break-words font-medium text-gray-900 dark:text-white">
                                {{ $detail->outlet?->name ?? '-' }}
                            </dd>
                        </div>

                        <div class="min-w-0">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Visit Date</dt>
                            <dd class="mt-1 font-medium text-gray-900 dark:text-white">
                                {{ $detail->tanggal_visit?->format('d M Y') ?? '-' }}
                            </dd>
                            @if ($detail->tanggal_visit)
                                <dd class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">
                                    {{ $detail->tanggal_visit->format('H:i') }}
                                </dd>
                            @endif
                        </div>

                        <div class="min-w-0">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">IT Name / PIC</dt>
                            <dd class="mt-1 break-words font-medium text-gray-900 dark:text-white">
                                {{ $detail->employee?->name ?: ($detail->pic ?: '-') }}
                            </dd>
                        </div>
                    </dl>
                </section>

                <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-3">

                    {{-- Description and media --}}
                    <div class="min-w-0 space-y-5 lg:col-span-2">
                        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:p-6">
                            <h2 class="mb-4 text-base font-semibold text-gray-900 dark:text-white">
                                Description
                            </h2>

                            {{-- Keep the Blade expression inline to avoid leading spaces. --}}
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
                                <h2 class="text-base font-semibold text-gray-900 dark:text-white">
                                    Media
                                </h2>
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
                                            <video
                                                class="h-full w-full object-cover"
                                                muted
                                                playsinline
                                                preload="metadata"
                                                aria-hidden="true"
                                            >
                                                <source src="{{ $mediaUrl }}" type="video/mp4">
                                            </video>
                                            <span class="absolute inset-0 flex items-center justify-center bg-black/20">
                                                <span class="rounded-full bg-black/60 px-3 py-2 text-sm font-semibold text-white" aria-hidden="true">
                                                    &#9654;
                                                </span>
                                            </span>
                                            <span class="absolute bottom-2 right-2 rounded bg-black/70 px-2 py-1 text-xs font-medium text-white">Video</span>
                                        @else
                                            <img
                                                src="{{ $mediaUrl }}"
                                                alt="Visit documentation {{ $loop->iteration }}"
                                                loading="lazy"
                                                class="h-full w-full object-cover transition duration-200 group-hover:scale-105"
                                            >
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
                                        <button
                                            type="button"
                                            x-ref="closePreview"
                                            @click="closeMedia()"
                                            class="rounded-lg bg-gray-800 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-white"
                                        >
                                            Close <span aria-hidden="true">&times;</span>
                                        </button>

                                        <div class="flex w-full justify-center overflow-hidden rounded-lg">
                                            <template x-if="open && isVideo">
                                                <video
                                                    :src="media"
                                                    controls
                                                    autoplay
                                                    playsinline
                                                    class="max-h-[78vh] max-w-full rounded-lg"
                                                >
                                                    Your browser does not support video playback.
                                                </video>
                                            </template>
                                            <template x-if="open && !isVideo">
                                                <img :src="media" alt="Visit media preview" class="max-h-[78vh] max-w-full rounded-lg object-contain">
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
                            <h2 class="text-base font-semibold text-gray-900 dark:text-white">
                                Completion Approval
                            </h2>

                            @if ($latestApproval)
                                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold {{ $approvalStatusClasses }}">
                                    <span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>
                                    {{ $latestApproval->status }}
                                </span>
                            @endif
                        </div>

                        @if ($latestApproval)
                            <dl class="mt-5 divide-y divide-gray-100 text-sm dark:divide-gray-700">
                                <div class="pb-4">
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
                                    <h3 class="text-sm font-medium text-gray-900 dark:text-white">
                                        Completion Notes
                                    </h3>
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
                                        Completion has been approved.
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

                {{-- Existing completion history partial --}}
                <div class="min-w-0 overflow-x-auto">
                    @include('completion-approvals.history', ['approvalHistory' => $detail->completionApprovals])
                </div>
            </article>
        @empty
            <div class="rounded-xl border border-gray-200 bg-white p-8 text-center text-sm text-gray-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
                No visit details found.
            </div>
        @endforelse

    </div>
</x-app-layout>
