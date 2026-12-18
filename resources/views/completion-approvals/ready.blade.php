<x-app-layout>

    <div class="py-8">

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <h2 class="font-semibold text-xl mb-6
                       text-gray-800 dark:text-gray-200">

                Completion Approval

            </h2>

            @include('completion-approvals.partials.navigation')


            {{-- Validation Errors --}}
            @if ($errors->any())

                <div class="p-4 mb-6 rounded-lg text-sm
                            bg-red-50 text-red-800
                            dark:bg-gray-800 dark:text-red-400">

                    <ul class="list-disc pl-5 space-y-1">

                        @foreach ($errors->all() as $error)

                            <li>{{ $error }}</li>

                        @endforeach

                    </ul>

                </div>

            @endif


            {{-- Summary Cards --}}
            <div class="grid grid-cols-1 sm:grid-cols-3
                        gap-4 mb-6">

                @foreach ([
                    'total' => 'Total Ready',
                    'linked' => 'Linked Ticket',
                    'ticket_only' => 'Ticket Only',
                ] as $key => $label)

                    <div class="p-5 rounded-lg shadow-sm
                                bg-white dark:bg-gray-800
                                border border-gray-200
                                dark:border-gray-700">

                        <p class="text-sm text-gray-500
                                  dark:text-gray-400">

                            {{ $label }}

                        </p>

                        <p class="mt-2 text-3xl font-bold
                                  text-gray-900 dark:text-white">

                            {{ $summary[$key] }}

                        </p>

                    </div>

                @endforeach

            </div>


            {{-- Filter --}}
            <form
                method="GET"
                action="{{ route('completion-approvals.ready') }}"
                class="flex flex-col md:flex-row gap-3 mb-6"
            >

                <input
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search ticket, problem, outlet or PIC..."
                    class="flex-1 rounded-lg text-sm
                           border-gray-300
                           dark:bg-gray-700
                           dark:border-gray-600
                           dark:text-white"
                >

                <select
                    name="type"
                    class="rounded-lg text-sm border-gray-300
                           dark:bg-gray-700
                           dark:border-gray-600
                           dark:text-white"
                >

                    <option value="all"
                        @selected($type === 'all')>

                        All Types

                    </option>

                    <option value="linked"
                        @selected($type === 'linked')>

                        Linked Ticket

                    </option>

                    <option value="ticket_only"
                        @selected($type === 'ticket_only')>

                        Ticket Only

                    </option>

                </select>

                <button
                    type="submit"
                    class="px-5 py-2 rounded-lg text-sm
                           text-white bg-blue-600
                           hover:bg-blue-700"
                >
                    Filter
                </button>

                <a
                    href="{{ route('completion-approvals.ready') }}"
                    class="px-5 py-2 rounded-lg text-sm text-center
                           border border-gray-300 dark:text-white"
                >
                    Reset
                </a>

            </form>


            {{-- Candidate Information --}}
            <div class="mb-5 p-4 text-sm rounded-lg
                        bg-blue-50 text-blue-800
                        dark:bg-gray-800 dark:text-blue-300">

                These tickets are eligible for completion submission.

                Confirm that the work is completed before
                submitting an approval request.

            </div>


            {{-- Table --}}
            <div class="overflow-x-auto rounded-lg shadow-sm
                        bg-white dark:bg-gray-800">

                <table class="w-full text-sm text-left
                              text-gray-500 dark:text-gray-400">

                    <thead class="text-xs uppercase
                                  bg-gray-50 text-gray-700
                                  dark:bg-gray-700
                                  dark:text-gray-300">

                        <tr>
                            <th class="px-4 py-3">No</th>
                            <th class="px-4 py-3">Ticketing</th>
                            <th class="px-4 py-3">Outlet / PIC</th>
                            <th class="px-4 py-3">Start Date</th>
                            <th class="px-4 py-3">Visit Progress</th>
                            <th class="px-4 py-3">Action</th>
                        </tr>

                    </thead>

                    <tbody>

                        @forelse ($tickets as $ticket)

                            <tr class="border-b dark:border-gray-700
                                       hover:bg-gray-50
                                       dark:hover:bg-gray-700">

                                {{-- No --}}
                                <td class="px-4 py-4">

                                    {{ $tickets->firstItem() + $loop->index }}

                                </td>


                                {{-- Ticketing --}}
                                <td class="px-4 py-4">

                                    <a href="{{ route('tickets.detail', $ticket->id) }}"
                                       class="font-medium text-blue-600
                                              dark:text-blue-400
                                              hover:underline">

                                        {{ $ticket->ticketing }}

                                    </a>

                                    <p class="mt-1 text-xs">

                                        {{ $ticket->problem }}

                                    </p>

                                    <span class="inline-block mt-2
                                                 px-2 py-1 rounded
                                                 text-xs bg-blue-100
                                                 text-blue-800
                                                 dark:bg-blue-900
                                                 dark:text-blue-300">

                                        InProgress

                                    </span>

                                </td>


                                {{-- Outlet / PIC --}}
                                <td class="px-4 py-4 whitespace-nowrap">

                                    {{ $ticket->getRelation('outlet')?->name
                                        ?? $ticket->getRawOriginal('outlet')
                                        ?? '-' }}

                                    <p class="mt-1 text-xs">

                                        {{ $ticket->employee?->name ?? '-' }}

                                    </p>

                                </td>


                                {{-- Start Date --}}
                                <td class="px-4 py-4 whitespace-nowrap">

                                    {{ $ticket->start_date?->format('d M Y H:i') ?? '-' }}

                                </td>


                                {{-- Visit Progress --}}
                                <td class="px-4 py-4 whitespace-nowrap">

                                    @if ($ticket->visits_count > 0)

                                        @php
                                            $requiredVisits =
                                                $ticket->visits_count
                                                - $ticket->cancelled_visits_count;
                                        @endphp

                                        <div class="text-green-600
                                                    dark:text-green-400
                                                    font-medium">

                                            {{ $ticket->finished_visits_count }}
                                            /
                                            {{ $requiredVisits }}

                                            Finished

                                        </div>

                                        <div class="mt-2 bg-green-500
                                                    h-2 rounded-full">

                                        </div>

                                        @if ($ticket->cancelled_visits_count > 0)

                                            <p class="mt-1 text-xs">

                                                {{ $ticket->cancelled_visits_count }}
                                                Cancelled

                                            </p>

                                        @endif

                                    @else

                                        <span class="px-2 py-1 rounded
                                                     text-xs bg-gray-100
                                                     text-gray-700
                                                     dark:bg-gray-700
                                                     dark:text-gray-300">

                                            Ticket Only

                                        </span>

                                    @endif

                                </td>


                                {{-- Action --}}
                                <td class="px-4 py-4 whitespace-nowrap">

                                    @if (
                                        auth()->user()->canSubmitCompletionRequest()
                                    )

                                        @if (!$ticket->start_date)

                                            <a href="{{ route('tickets.edit', $ticket->id) }}"
                                               class="text-orange-600
                                                      hover:underline">

                                                Set Start Date

                                            </a>

                                        @elseif ($ticket->visits_count > 0)

                                            <button
                                                type="button"
                                                data-modal-target="finalCompletionModal-{{ $ticket->id }}"
                                                data-modal-toggle="finalCompletionModal-{{ $ticket->id }}"
                                                class="px-3 py-2 text-xs
                                                       font-medium rounded-lg
                                                       text-white bg-green-600
                                                       hover:bg-green-700"
                                            >

                                                Finalize

                                            </button>

                                        @else

                                            <a href="{{ route('tickets.edit', $ticket->id) }}"
                                               class="inline-block px-3 py-2
                                                      text-xs rounded-lg
                                                      text-white bg-blue-600
                                                      hover:bg-blue-700">

                                                Submit Completion

                                            </a>

                                        @endif

                                    @else

                                        <span class="text-xs text-gray-400">

                                            Read Only

                                        </span>

                                    @endif

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td colspan="6"
                                    class="px-6 py-10 text-center
                                           text-gray-500">

                                    No eligible tickets found.

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>


            {{-- Pagination --}}
            <div class="mt-5">

                {{ $tickets->links() }}

            </div>


            {{-- Final Completion Modals --}}
            @if (auth()->user()->canSubmitCompletionRequest())

                @foreach ($tickets as $ticket)

                    @if (
                        $ticket->visits_count > 0
                        && $ticket->start_date
                    )

                        @include('tickets.partials.final-completion-modal', [
                            'ticket' => $ticket
                        ])

                    @endif

                @endforeach

            @endif

        </div>

    </div>

</x-app-layout>