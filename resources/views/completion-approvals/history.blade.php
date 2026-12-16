@if ($approvalHistory->isNotEmpty())

    <div class="mt-6 mb-6 p-4 sm:p-6
                bg-white rounded-lg border
                border-gray-200 shadow-sm
                dark:bg-gray-800 dark:border-gray-700">

        {{-- Header --}}
        <div class="flex justify-between items-center mb-6">

            <h3 class="text-lg font-semibold
                       text-gray-900 dark:text-white">

                Approval History

            </h3>

            <span class="px-2.5 py-1 text-xs font-medium
                         bg-gray-100 text-gray-700 rounded-lg
                         dark:bg-gray-700 dark:text-gray-300">

                {{ $approvalHistory->count() }} Submissions

            </span>

        </div>


        {{-- Timeline --}}
        <ol class="relative border-s border-gray-200
                   dark:border-gray-600 ms-3">

            @foreach ($approvalHistory as $history)

                @php
                    $historyClass = match ($history->status) {
                        'Pending' => 'bg-purple-500',
                        'Approved' => 'bg-green-500',
                        'Rejected' => 'bg-red-500',
                        default => 'bg-gray-500',
                    };

                    $submissionNumber =
                        $approvalHistory->count() - $loop->index;
                @endphp

                <li class="mb-8 ms-6 last:mb-0">

                    {{-- Timeline Indicator --}}
                    <span class="absolute flex items-center
                                 justify-center w-6 h-6
                                 rounded-full -start-3
                                 ring-4 ring-white
                                 dark:ring-gray-800
                                 {{ $historyClass }}">

                        @if ($history->status === 'Approved')

                            <svg class="w-4 h-4 text-white"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24">

                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M5 13l4 4L19 7"
                                />

                            </svg>

                        @elseif ($history->status === 'Rejected')

                            <svg class="w-4 h-4 text-white"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24">

                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12"
                                />

                            </svg>

                        @else

                            <svg class="w-4 h-4 text-white"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24">

                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 8v4l3 3m6-3a9 9 0
                                       11-18 0 9 9 0 0118 0z"
                                />

                            </svg>

                        @endif

                    </span>


                    {{-- Submission Header --}}
                    <div class="flex flex-wrap items-center
                                justify-between gap-2 mb-2">

                        <h4 class="text-sm font-semibold
                                   text-gray-900 dark:text-white">

                            Submission #{{ $submissionNumber }}

                        </h4>

                        <span class="px-2 py-1 rounded text-xs
                                     text-white {{ $historyClass }}">

                            {{ $history->status }}

                        </span>

                    </div>

                    <time class="block mb-3 text-xs
                                 text-gray-500 dark:text-gray-400">

                        {{ $history->submitted_at?->format('d M Y H:i') ?? '-' }}

                    </time>


                    {{-- History Content --}}
                    <div class="p-4 rounded-lg
                                border border-gray-200
                                bg-gray-50
                                dark:bg-gray-700
                                dark:border-gray-600">

                        <div class="grid grid-cols-1
                                    sm:grid-cols-2 gap-4 text-sm">

                            {{-- Approval ID --}}
                            <div>
                                <p class="text-xs text-gray-500
                                          dark:text-gray-400">
                                    Approval ID
                                </p>

                                <p class="font-medium text-gray-900
                                          dark:text-white">
                                    #{{ $history->id }}
                                </p>
                            </div>

                            {{-- Visit ID --}}
                            <div>
                                <p class="text-xs text-gray-500
                                          dark:text-gray-400">
                                    Visit ID
                                </p>

                                <p class="font-medium text-gray-900
                                          dark:text-white">
                                    {{ $history->visit_id ? '#' . $history->visit_id : '-' }}
                                </p>
                            </div>

                            {{-- Approval Type --}}
                            <div>

                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    Approval Type
                                </p>

                                <p class="font-medium text-gray-900 dark:text-white">
                                    {{ $history->approval_type }}
                                </p>

                            </div>

                            {{-- Ticket Number --}}
                            <div>

                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    Ticket Number
                                </p>

                                <p class="font-medium text-gray-900 dark:text-white">
                                    {{ $history->ticket?->ticketing ?? '-' }}
                                </p>

                            </div>

                            {{-- Submitted By --}}
                            <div>
                                <p class="text-xs text-gray-500
                                          dark:text-gray-400">
                                    Submitted By
                                </p>

                                <p class="font-medium text-gray-900
                                          dark:text-white">
                                    {{ $history->submitter?->name ?? '-' }}
                                </p>
                            </div>

                            {{-- Reviewed By --}}
                            <div>
                                <p class="text-xs text-gray-500
                                          dark:text-gray-400">
                                    Reviewed By
                                </p>

                                <p class="font-medium text-gray-900
                                          dark:text-white">
                                    {{ $history->reviewer?->name ?? '-' }}
                                </p>
                            </div>

                            {{-- Submitted At --}}
                            <div>
                                <p class="text-xs text-gray-500
                                          dark:text-gray-400">
                                    Submitted At
                                </p>

                                <p class="font-medium text-gray-900
                                          dark:text-white">
                                    {{ $history->submitted_at?->format('d M Y H:i') ?? '-' }}
                                </p>
                            </div>

                            {{-- Reviewed At --}}
                            <div>
                                <p class="text-xs text-gray-500
                                          dark:text-gray-400">
                                    Reviewed At
                                </p>

                                <p class="font-medium text-gray-900
                                          dark:text-white">
                                    {{ $history->reviewed_at?->format('d M Y H:i') ?? '-' }}
                                </p>
                            </div>

                        </div>


                        {{-- Completion Notes --}}
                        @if ($history->completion_notes)

                            <div class="mt-4 pt-4 border-t
                                        border-gray-200
                                        dark:border-gray-600">

                                <p class="text-sm font-medium
                                          text-gray-900 dark:text-white">

                                    Completion Notes

                                </p>

                                <p class="mt-1 text-sm
                                          text-gray-600
                                          dark:text-gray-300
                                          whitespace-pre-line
                                          break-words">

                                    {{ $history->completion_notes }}

                                </p>

                            </div>

                        @endif


                        {{-- Rejection Reason --}}
                        @if ($history->status === 'Rejected')

                            <div class="mt-4 p-3 rounded-lg
                                        bg-red-50 text-red-800
                                        dark:bg-gray-800
                                        dark:text-red-400">

                                <p class="text-sm font-semibold">

                                    Rejection Reason

                                </p>

                                <p class="mt-1 text-sm
                                          whitespace-pre-line
                                          break-words">

                                    {{ $history->rejection_reason ?? '-' }}

                                </p>

                            </div>

                        @endif


                        {{-- Pending Information --}}
                        @if ($history->status === 'Pending')

                            <div class="mt-4 p-3 rounded-lg
                                        text-sm bg-purple-100
                                        text-purple-800
                                        dark:bg-gray-800
                                        dark:text-purple-300">

                                Waiting for Approval.

                            </div>

                        @endif


                        {{-- Approved Information --}}
                        @if ($history->status === 'Approved')

                            <div class="mt-4 p-3 rounded-lg
                                        text-sm bg-green-50
                                        text-green-800
                                        dark:bg-gray-800
                                        dark:text-green-400">

                                Completion has been approved.

                            </div>

                        @endif

                    </div>

                </li>

            @endforeach

        </ol>

    </div>

@endif