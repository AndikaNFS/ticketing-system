<x-app-layout>

    
    @php
        $visit = $approval->visit;
        $ticket = $approval->ticket;

        $statusClass = match ($approval->status) {
            'Pending' => 'bg-purple-500',
            'Approved' => 'bg-green-500',
            'Rejected' => 'bg-red-500',
            default => 'bg-gray-500',
        };

        $isOwnSubmission =
            (int) $approval->submitted_by === (int) auth()->id();

        $canReviewCompletion =
            auth()->user()->canReviewCompletionApproval();

        $isPending = $approval->status === 'Pending';

        $canApprove =
            $isPending && $canReviewCompletion;

        $canReject =
            $isPending && $canReviewCompletion && !$isOwnSubmission;

        $information = [

            'Approval Type' =>
                $approval->approval_type,

            'Submitted By' =>
                $approval->submitter?->name ?? '-',

            'Submitted At' =>
                $approval->submitted_at?->format('d M Y H:i') ?? '-',

            'Reviewed By' =>
                $approval->reviewer?->name ?? '-',

            'Reviewed At' =>
                $approval->reviewed_at?->format('d M Y H:i') ?? '-',

        ];

        if ($approval->isLinkedTicketFinalization()) {

            $information['Work Completed At'] =
                $approval->work_completed_at?->format('d M Y H:i')
                ?? '-';

        }
    @endphp

    <div class="py-8">
        <div class="mb-6">
            <h2 class="font-semibold text-xl text-gray-800
                    dark:text-gray-200 leading-tight">
    
                Completion Approval #{{ $approval->id }}
    
            </h2>

        </div>
        
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8
                    space-y-6">

            {{-- Back Button --}}
            <a href="{{ route('completion-approvals.index') }}"
                class="inline-flex items-center text-sm
                       font-medium text-blue-600
                       dark:text-blue-400 hover:underline">

                &larr; Back to Approval Requests

            </a>


            {{-- Flash Message --}}
            @if (session('success'))

                <div class="p-4 rounded-lg text-sm
                            bg-green-50 text-green-800
                            dark:bg-gray-800 dark:text-green-400">

                    {{ session('success') }}

                </div>

            @endif

            @if ($errors->any())

                <div class="p-4 rounded-lg text-sm
                            bg-red-50 text-red-800
                            dark:bg-gray-800 dark:text-red-400">

                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach

                </div>

            @endif


            {{-- Approval Summary --}}
            <div class="p-6 bg-white dark:bg-gray-800
                        rounded-lg shadow-sm">

                <div class="flex justify-between items-center mb-5">

                    <h3 class="text-lg font-semibold
                               text-gray-900 dark:text-white">

                        Approval Information

                    </h3>

                    <span class="px-3 py-1 text-sm
                                 rounded text-white {{ $statusClass }}">

                        {{ $approval->status }}

                    </span>

                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2
                            gap-5 text-sm">

                    @foreach ($information as $label => $value)

                        <div>

                            <p class="text-gray-500 dark:text-gray-400">

                                {{ $label }}

                            </p>

                            <p class="mt-1 font-medium
                                      text-gray-900 dark:text-white">

                                {{ $value }}

                            </p>

                        </div>

                    @endforeach

                </div>

            </div>


            {{-- Visit Information --}}
            <div class="p-6 bg-white dark:bg-gray-800
                        rounded-lg shadow-sm">
                @if ($visit)
                    <div class="flex justify-between items-center mb-5">

                        <h3 class="text-lg font-semibold
                                text-gray-900 dark:text-white">

                            Visit Information

                        </h3>

                        @if ($visit)

                            <a href="{{ route('visits.detail', $visit->id) }}"
                                class="text-sm font-medium text-blue-600
                                    dark:text-blue-400 hover:underline">

                                View Visit

                            </a>

                        @endif

                    </div>

                    @php
                    
                        $visitInformation = [
                            'Visit ID' => '#' . $approval->visit_id,
                            'Outlet' => $visit?->outlet?->name ?? '-',
                            'PIC' => $visit?->employee?->name ?? '-',
                            'Visit Date' => $visit?->tanggal_visit?->format('d M Y H:i') ?? '-',
                            'Status' => $visit?->status ?? '-',
                        ];
                    @endphp

                    <div class="grid grid-cols-1 sm:grid-cols-2
                                gap-5 text-sm">

                        @foreach ($visitInformation as $label => $value)
                            <div>
                                <p class="text-gray-500 dark:text-gray-400">
                                    {{ $label }}
                                </p>

                                <p class="mt-1 font-medium
                                        text-gray-900 dark:text-white">

                                    {{ $value }}

                                </p>

                            </div>

                        @endforeach

                    </div>

                    <div class="mt-5 pt-5 border-t dark:border-gray-700">

                        <p class="text-sm font-medium
                                text-gray-900 dark:text-white">

                            Description

                        </p>

                        <p class="mt-2 text-sm text-gray-600
                                dark:text-gray-300
                                whitespace-pre-line break-words">

                            {{ $visit?->description ?? '-' }}

                        </p>

                    </div>
                @endif

            </div>


            {{-- Ticket Information --}}
            <div class="p-6 bg-white dark:bg-gray-800
                        rounded-lg shadow-sm">

                <div class="flex justify-between items-center mb-5">

                    <h3 class="text-lg font-semibold
                               text-gray-900 dark:text-white">

                        {{ $approval->isTicketOnly() ? 'Ticket Information' : 'Linked Ticket' }}

                    </h3>

                    @if ($ticket)

                        <a href="{{ route('tickets.detail', $ticket->id) }}"
                            class="text-sm font-medium text-blue-600
                                   dark:text-blue-400 hover:underline">

                            View Ticket

                        </a>

                    @endif

                </div>

                @if ($ticket)

                    @php
                        $ticketInformation = [
                            'Ticket Number' => $ticket->ticketing,
                            'Outlet' => $ticket->outlet?->name ?? '-',
                            'PIC' => $ticket->employee?->name ?? '-',
                            'Status' => $ticket->status,
                            'Start Date' => $ticket->start_date?->format('d M Y H:i') ?? '-',
                            'Finish Date' => $ticket->date_finish?->format('d M Y H:i') ?? '-',
                        ];
                    @endphp

                    <div class="grid grid-cols-1 sm:grid-cols-2
                                gap-5 text-sm">

                        @foreach ($ticketInformation as $label => $value)

                            <div>

                                <p class="text-gray-500 dark:text-gray-400">

                                    {{ $label }}

                                </p>

                                <p class="mt-1 font-medium
                                          text-gray-900 dark:text-white">

                                    {{ $value }}

                                </p>

                            </div>

                        @endforeach

                    </div>

                    <div class="mt-5 pt-5 border-t
                                dark:border-gray-700 space-y-4">

                        <div>

                            <p class="text-sm font-medium
                                      text-gray-900 dark:text-white">

                                Problem

                            </p>

                            <p class="mt-2 text-sm text-gray-600
                                      dark:text-gray-300
                                      whitespace-pre-line break-words">

                                {{ $ticket->problem }}

                            </p>

                        </div>

                        <div>

                            <p class="text-sm font-medium
                                      text-gray-900 dark:text-white">

                                Description

                            </p>

                            <p class="mt-2 text-sm text-gray-600
                                      dark:text-gray-300
                                      whitespace-pre-line break-words">

                                {{ $ticket->description ?? '-' }}

                            </p>

                        </div>

                    </div>

                @else

                    <p class="text-sm text-gray-500
                              dark:text-gray-400">

                        No linked ticket is available for this request.

                    </p>

                @endif

            </div>


            {{-- Visit & Ticket Documentation --}}
            @php
                $documentation = [];

                if ($visit) {

                    $documentation['Visit Documentation'] =
                        $visit->images;

                }

                if ($ticket) {

                    $documentation['Ticket Documentation'] =
                        $ticket->images;

                }
            @endphp

            @foreach ($documentation as $title => $mediaItems)

                <div class="p-6 bg-white dark:bg-gray-800
                            rounded-lg shadow-sm">

                    <h3 class="text-lg font-semibold mb-5
                               text-gray-900 dark:text-white">

                        {{ $title }}

                        <span class="text-sm text-gray-500">

                            ({{ $mediaItems->count() }})

                        </span>

                    </h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2
                                lg:grid-cols-3 gap-4">

                        @forelse ($mediaItems as $media)

                            @php
                                $mediaUrl = asset('storage/' . $media->path);

                                $extension = strtolower(
                                    pathinfo($media->path, PATHINFO_EXTENSION)
                                );
                            @endphp

                            <div class="overflow-hidden rounded-lg
                                        border border-gray-200
                                        dark:border-gray-700">

                                @if ($extension === 'mp4')

                                    <video
                                        controls
                                        preload="metadata"
                                        class="w-full h-48 object-contain
                                               bg-black"
                                    >

                                        <source
                                            src="{{ $mediaUrl }}"
                                            type="video/mp4"
                                        >

                                        Your browser does not support video.

                                    </video>

                                @else

                                    <a href="{{ $mediaUrl }}"
                                        target="_blank"
                                        rel="noopener noreferrer">

                                        <img
                                            src="{{ $mediaUrl }}"
                                            alt="Work documentation"
                                            loading="lazy"
                                            class="w-full h-48
                                                   object-contain
                                                   bg-gray-100
                                                   dark:bg-gray-900
                                                   hover:opacity-80"
                                        >

                                    </a>

                                @endif

                            </div>

                        @empty

                            <p class="col-span-full text-sm
                                      text-gray-500 dark:text-gray-400">

                                No documentation uploaded.

                            </p>

                        @endforelse

                    </div>

                </div>

            @endforeach


            {{-- Completion Notes --}}
            <div class="p-6 bg-white dark:bg-gray-800
                        rounded-lg shadow-sm">

                <h3 class="text-lg font-semibold mb-4
                           text-gray-900 dark:text-white">

                    Completion Notes

                </h3>

                <p class="text-sm text-gray-600
                          dark:text-gray-300
                          whitespace-pre-line break-words">

                    {{ $approval->completion_notes ?? '-' }}

                </p>

            </div>


            {{-- Rejection Reason --}}
            @if ($approval->status === 'Rejected')

                <div class="p-6 rounded-lg border border-red-200
                            bg-red-50 dark:bg-gray-800
                            dark:border-red-800">

                    <h3 class="font-semibold text-red-800
                               dark:text-red-400 mb-3">

                        Rejection Reason

                    </h3>

                    <p class="text-sm text-red-700
                              dark:text-red-300
                              whitespace-pre-line break-words">

                        {{ $approval->rejection_reason ?? '-' }}

                    </p>

                </div>

            @endif


            {{-- Approval Actions --}}
            @if ($isPending && $canReviewCompletion)

                <div class="p-6 bg-white dark:bg-gray-800
                            rounded-lg shadow-sm">

                    <div class="mb-5">

                        <h3 class="text-lg font-semibold
                                text-gray-900 dark:text-white">

                            Review Decision

                        </h3>

                        <p class="mt-1 text-sm text-gray-500
                                dark:text-gray-400">

                            Please review the work and documentation
                            before making a decision.

                        </p>

                    </div>

                    {{-- Self Approval Information --}}
                    @if ($isOwnSubmission)

                        <div class="p-4 mb-5 rounded-lg text-sm
                                    bg-blue-50 text-blue-800
                                    dark:bg-blue-900/30
                                    dark:text-blue-300">

                            This is your own completion request.
                            You are authorized to approve this request.

                        </div>

                    @endif

                    <div class="flex flex-wrap justify-end gap-3">

                        {{-- Reject Button --}}
                        @if ($canReject)

                            <button
                                type="button"
                                data-modal-target="rejectCompletionModal"
                                data-modal-toggle="rejectCompletionModal"
                                class="px-5 py-2.5 rounded-lg
                                    text-sm font-medium
                                    bg-red-600 text-white
                                    hover:bg-red-700"
                            >
                                Reject
                            </button>

                        @endif

                        {{-- Approve Button --}}
                        @if ($canApprove)

                            <button
                                type="button"
                                data-modal-target="approveCompletionModal"
                                data-modal-toggle="approveCompletionModal"
                                class="px-5 py-2.5 rounded-lg
                                    text-sm font-medium
                                    bg-green-600 text-white
                                    hover:bg-green-700"
                            >
                                Approve
                            </button>

                        @endif

                    </div>

                </div>

            @endif
        </div>

    </div>

    @if ($canApprove)

        <div
            id="approveCompletionModal"
            tabindex="-1"
            aria-hidden="true"
            class="hidden overflow-y-auto overflow-x-hidden
                fixed top-0 right-0 left-0 z-50
                justify-center items-center w-full
                md:inset-0 h-[calc(100%-1rem)] max-h-full"
        >

            <div class="relative p-4 w-full max-w-lg max-h-full">

                <div class="relative bg-white rounded-lg
                            shadow dark:bg-gray-700">

                    {{-- Header --}}
                    <div class="flex justify-between items-center
                                p-4 border-b dark:border-gray-600">

                        <h3 class="text-lg font-semibold
                                text-gray-900 dark:text-white">

                            Approve Completion

                        </h3>

                        <button
                            type="button"
                            data-modal-hide="approveCompletionModal"
                            class="text-gray-400 hover:text-gray-900
                                dark:hover:text-white text-2xl"
                        >
                            &times;
                        </button>

                    </div>

                    {{-- Form --}}
                    <form
                        action="{{ route('completion-approvals.approve', $approval->id) }}"
                        method="POST"
                    >

                        @csrf

                        {{-- Ticket Completion Action --}}
                        @if ($approval->isVisitTicket())

                            <div class="space-y-3">

                                <h4 class="text-sm font-semibold
                                        text-gray-900 dark:text-white">

                                    Ticket Completion Action

                                </h4>

                                {{-- Keep Ticket InProgress --}}
                                <label class="flex items-start gap-3 p-4
                                            border border-gray-300 rounded-lg
                                            dark:border-gray-600
                                            cursor-pointer">

                                    <input
                                        type="radio"
                                        name="ticket_completion_action"
                                        value="continue"
                                        @checked(
                                            !$canCompleteLinkedTicket ||
                                            old('ticket_completion_action', 'continue') === 'continue'
                                        )
                                        required
                                        class="mt-1 w-4 h-4 text-blue-600"
                                    >

                                    <div>

                                        <div class="font-medium text-sm
                                                    text-gray-900 dark:text-white">

                                            Keep Ticket InProgress

                                        </div>

                                        <p class="mt-1 text-xs
                                                text-gray-500 dark:text-gray-400">

                                            The visit will be completed, but the ticket
                                            will remain open for further work.

                                        </p>

                                    </div>

                                </label>


                                {{-- Complete Ticket --}}
                                <label class="flex items-start gap-3 p-4
                                            border border-gray-300 rounded-lg
                                            dark:border-gray-600
                                            {{ !$canCompleteLinkedTicket
                                                ? 'opacity-50 cursor-not-allowed'
                                                : 'cursor-pointer' }}">

                                    <input
                                        type="radio"
                                        name="ticket_completion_action"
                                        value="complete"
                                        @checked(
                                            $canCompleteLinkedTicket &&
                                            old('ticket_completion_action') === 'complete'
                                        )
                                        @disabled(!$canCompleteLinkedTicket)
                                        class="mt-1 w-4 h-4 text-green-600"
                                    >

                                    <div>

                                        <div class="font-medium text-sm
                                                    text-gray-900 dark:text-white">

                                            Complete Ticket

                                        </div>

                                        <p class="mt-1 text-xs
                                                text-gray-500 dark:text-gray-400">

                                            Complete both the visit and linked ticket.

                                        </p>

                                    </div>

                                </label>


                                {{-- Warning Message --}}
                                @unless ($canCompleteLinkedTicket)

                                    <div class="p-3 rounded-lg text-sm
                                                bg-yellow-50 text-yellow-800
                                                dark:bg-gray-800
                                                dark:text-yellow-400">

                                        This ticket still has unfinished visits
                                        or pending approvals.

                                        Complete the remaining work before
                                        closing the ticket.

                                    </div>

                                @endunless


                                @error('ticket_completion_action')

                                    <p class="text-sm text-red-600">
                                        {{ $message }}
                                    </p>

                                @enderror

                            </div>

                            @elseif ($approval->isLinkedTicketFinalization())

                                <div class="p-4 rounded-lg text-sm
                                            bg-green-50 text-green-800
                                            dark:bg-gray-800 dark:text-green-400">

                                    <p class="font-semibold mb-2">

                                        Finalize Linked Ticket

                                    </p>

                                    <ul class="list-disc pl-5 space-y-1">

                                        <li>Approval status becomes Approved.</li>

                                        <li>Ticket status becomes Done.</li>

                                        <li>Existing Visit statuses remain unchanged.</li>

                                        <li>
                                            Finish Date:
                                            {{ $approval->work_completed_at?->format('d M Y H:i') ?? '-' }}
                                        </li>

                                    </ul>

                                </div>

                        @elseif ($approval->isTicketOnly())

                            <div class="p-4 rounded-lg text-sm
                                        bg-green-50 text-green-800
                                        dark:bg-gray-800 dark:text-green-400">

                                The ticket status will become Done.

                            </div>

                        @elseif ($approval->isVisitOnly())

                            <div class="p-4 rounded-lg text-sm
                                        bg-green-50 text-green-800
                                        dark:bg-gray-800 dark:text-green-400">

                                The visit status will become Finished.

                            </div>

                        @endif

                        {{-- Footer --}}
                        <div class="flex justify-end gap-3 p-4
                                    border-t dark:border-gray-600">

                            <button
                                type="button"
                                data-modal-hide="approveCompletionModal"
                                class="px-4 py-2.5 text-sm font-medium
                                    border border-gray-300 rounded-lg
                                    dark:border-gray-500 dark:text-white"
                            >
                                Cancel
                            </button>

                            <button
                                type="submit"
                                class="px-4 py-2.5 text-sm font-medium
                                    bg-green-600 hover:bg-green-700
                                    text-white rounded-lg"
                            >
                                Confirm Approve
                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </div>

    @endif

    @if ($canReject)

        <div
            id="rejectCompletionModal"
            tabindex="-1"
            aria-hidden="true"
            class="hidden overflow-y-auto overflow-x-hidden
                fixed top-0 right-0 left-0 z-50
                justify-center items-center w-full
                md:inset-0 h-[calc(100%-1rem)] max-h-full"
        >

            <div class="relative p-4 w-full max-w-lg max-h-full">

                <div class="relative bg-white rounded-lg
                            shadow dark:bg-gray-700">

                    {{-- Header --}}
                    <div class="flex justify-between items-center
                                p-4 border-b dark:border-gray-600">

                        <h3 class="text-lg font-semibold
                                text-gray-900 dark:text-white">

                            Reject Completion

                        </h3>

                        <button
                            type="button"
                            data-modal-hide="rejectCompletionModal"
                            class="text-gray-400 hover:text-gray-900
                                dark:hover:text-white text-2xl"
                        >
                            &times;
                        </button>

                    </div>

                    {{-- Form --}}
                    <form
                        action="{{ route('completion-approvals.reject', $approval->id) }}"
                        method="POST"
                    >

                        @csrf

                        <div class="p-5 space-y-4">

                            <p class="text-sm text-gray-600
                                    dark:text-gray-300">

                                Please provide a reason for rejecting
                                this completion request.

                            </p>

                            <div class="p-4 rounded-lg text-sm
                                        bg-red-50 text-red-800
                                        dark:bg-gray-800 dark:text-red-400">

                                @if ($approval->isTicketOnly() || $approval->isLinkedTicketFinalization())

                                    The ticket will return to InProgress.

                                @elseif ($approval->isVisitOnly())

                                    The visit will return to InProgress.

                                @else

                                    The visit and linked ticket will return
                                    to InProgress.

                                @endif

                                The technician can revise the work
                                and resubmit the completion.

                            </div>

                            {{-- Rejection Reason --}}
                            <div>

                                <label
                                    for="rejection_reason"
                                    class="block mb-2 text-sm font-medium
                                        text-gray-900 dark:text-white"
                                >

                                    Rejection Reason
                                    <span class="text-red-500">*</span>

                                </label>

                                <textarea
                                    id="rejection_reason"
                                    name="rejection_reason"
                                    rows="5"
                                    maxlength="5000"
                                    required
                                    placeholder="Explain what needs to be corrected..."
                                    class="block w-full p-2.5
                                        text-sm text-gray-900
                                        bg-gray-50 rounded-lg
                                        border border-gray-300
                                        dark:bg-gray-600
                                        dark:border-gray-500
                                        dark:text-white"
                                >{{ old('rejection_reason') }}</textarea>

                                @error('rejection_reason')

                                    <p class="mt-2 text-sm text-red-600">
                                        {{ $message }}
                                    </p>

                                @enderror

                            </div>

                        </div>

                        {{-- Footer --}}
                        <div class="flex justify-end gap-3 p-4
                                    border-t dark:border-gray-600">

                            <button
                                type="button"
                                data-modal-hide="rejectCompletionModal"
                                class="px-4 py-2.5 text-sm font-medium
                                    border border-gray-300 rounded-lg
                                    dark:border-gray-500 dark:text-white"
                            >
                                Cancel
                            </button>

                            <button
                                type="submit"
                                class="px-4 py-2.5 text-sm font-medium
                                    bg-red-600 hover:bg-red-700
                                    text-white rounded-lg"
                            >
                                Confirm Reject
                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </div>

    @endif
</x-app-layout>