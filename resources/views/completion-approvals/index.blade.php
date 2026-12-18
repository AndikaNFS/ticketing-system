<x-app-layout>

    <x-slot name="header">

        <h2 class="font-semibold text-xl text-gray-800
                   dark:text-gray-200 leading-tight">
            Completion Approval
        </h2>

    </x-slot>

    <div class="py-8">

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- Flash Message --}}
            @if (session('success'))
                <div class="p-4 mb-4 rounded-lg text-sm
                            text-green-800 bg-green-50
                            dark:bg-gray-800 dark:text-green-400">

                    {{ session('success') }}

                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 mb-4 rounded-lg text-sm
                            text-red-800 bg-red-50
                            dark:bg-gray-800 dark:text-red-400">

                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach

                </div>
            @endif

            @include('completion-approvals.partials.navigation')

            {{-- Summary Cards --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">

                @foreach ([
                    [
                        'label' => 'Pending',
                        'total' => $summary['pending'],
                        'color' => 'text-purple-600',
                        'border' => 'border-purple-500',
                    ],
                    [
                        'label' => 'Approved',
                        'total' => $summary['approved'],
                        'color' => 'text-green-600',
                        'border' => 'border-green-500',
                    ],
                    [
                        'label' => 'Rejected',
                        'total' => $summary['rejected'],
                        'color' => 'text-red-600',
                        'border' => 'border-red-500',
                    ],
                ] as $card)

                    <a href="{{ route('completion-approvals.index', [
                            'status' => $card['label'],
                            'type' => $type,
                            'search' => $search,
                            'per_page' => $perPage,
                        ]) }}"
                        class="block p-5 bg-white dark:bg-gray-800
                               border-l-4 {{ $card['border'] }}
                               rounded-lg shadow-sm
                               hover:shadow-md transition">

                        <div class="text-sm font-medium
                                    text-gray-500 dark:text-gray-400">

                            {{ $card['label'] }}

                        </div>

                        <div class="mt-2 text-3xl font-bold
                                    {{ $card['color'] }}">

                            {{ $card['total'] }}

                        </div>

                    </a>

                @endforeach

            </div>


            {{-- Main Card --}}
            <div class="bg-white dark:bg-gray-800
                        rounded-lg shadow-sm p-4 sm:p-6">

                <div class="mb-5">

                    <h3 class="text-lg font-semibold
                               text-gray-900 dark:text-white">

                        Approval Requests

                    </h3>

                    <p class="mt-1 text-sm text-gray-500
                              dark:text-gray-400">

                        Review and manage completion requests
                        from IT Support.

                    </p>

                </div>


                {{-- Filters --}}
                <form
                    action="{{ route('completion-approvals.index') }}"
                    method="GET"
                    class="flex flex-col lg:flex-row
                           lg:items-center gap-3 mb-5"
                >

                    {{-- Search --}}
                    <div class="flex-1">

                        <input
                            type="text"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Search ticket, outlet, PIC..."
                            class="w-full rounded-lg text-sm
                                   border-gray-300
                                   dark:bg-gray-700
                                   dark:border-gray-600
                                   dark:text-white"
                        >

                    </div>

                    {{-- Approval Type Filter --}}
                    <select
                        name="type"
                        onchange="this.form.submit()"
                        class="w-full lg:w-44 rounded-lg text-sm
                            border-gray-300
                            dark:bg-gray-700
                            dark:border-gray-600
                            dark:text-white"
                    >

                        @foreach ([
                            'All',
                            'Ticket Only',
                            'Visit Only',
                            'Visit + Ticket',
                        ] as $item)

                            <option
                                value="{{ $item }}"
                                @selected($type === $item)
                            >

                                {{ $item === 'All' ? 'All Types' : $item }}

                            </option>

                        @endforeach

                    </select>

                    {{-- Status Filter --}}
                    <select
                        name="status"
                        onchange="this.form.submit()"
                        class="w-full lg:w-40 rounded-lg text-sm
                               border-gray-300
                               dark:bg-gray-700
                               dark:border-gray-600
                               dark:text-white"
                    >

                        @foreach ([
                            'All',
                            'Pending',
                            'Approved',
                            'Rejected'
                        ] as $item)

                            <option value="{{ $item }}"
                                @selected($status === $item)>

                                {{ $item === 'All'
                                    ? 'All Status'
                                    : $item }}

                            </option>

                        @endforeach

                    </select>

                    {{-- Rows per page --}}
                    <select
                        name="per_page"
                        onchange="this.form.submit()"
                        class="w-full lg:w-28 rounded-lg text-sm
                               border-gray-300
                               dark:bg-gray-700
                               dark:border-gray-600
                               dark:text-white"
                    >

                        @foreach ([10, 20, 50, 100] as $rows)

                            <option value="{{ $rows }}"
                                @selected($perPage === $rows)>

                                {{ $rows }} Rows

                            </option>

                        @endforeach

                    </select>

                    <button
                        type="submit"
                        class="px-5 py-2.5 text-sm font-medium
                               text-white bg-blue-700
                               rounded-lg hover:bg-blue-800"
                    >
                        Search
                    </button>

                    <a href="{{ route('completion-approvals.index') }}"
                        class="px-5 py-2.5 text-sm text-center
                               font-medium text-gray-700
                               border border-gray-300 rounded-lg
                               hover:bg-gray-100
                               dark:text-gray-300
                               dark:border-gray-600
                               dark:hover:bg-gray-700">

                        Reset

                    </a>

                </form>


                {{-- Approval Table --}}
                <div class="relative overflow-x-auto">

                    <table class="w-full text-sm text-left
                                  text-gray-500 dark:text-gray-400">

                        <thead class="text-xs uppercase
                                      text-gray-700 bg-gray-50
                                      dark:bg-gray-700
                                      dark:text-gray-300">

                            <tr>
                                <th class="px-4 py-3">No</th>
                                <th class="px-4 py-3">Reference</th>
                                <th class="px-4 py-3">Type</th>
                                <th class="px-4 py-3">Outlet</th>
                                <th class="px-4 py-3">PIC</th>
                                <th class="px-4 py-3">Submitted By</th>
                                <th class="px-4 py-3">Submitted At</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Action</th>
                            </tr>

                        </thead>

                        <tbody>

                            @forelse ($approvals as $approval)

                                @php
                                    $statusClass = match ($approval->status) {
                                        'Pending' => 'bg-purple-500',
                                        'Approved' => 'bg-green-500',
                                        'Rejected' => 'bg-red-500',
                                        default => 'bg-gray-500',
                                    };
                                @endphp

                                <tr class="border-b bg-white
                                           dark:bg-gray-800
                                           dark:border-gray-700
                                           hover:bg-gray-50
                                           dark:hover:bg-gray-700">

                                    {{-- No --}}
                                    <td class="px-4 py-4">

                                        {{ $approvals->firstItem() + $loop->index }}

                                    </td>

                                    {{-- Reference --}}
                                    <td class="px-4 py-4 whitespace-nowrap">

                                        @if ($approval->ticket)

                                            <div class="font-medium text-gray-900
                                                        dark:text-white">

                                                {{ $approval->ticket->ticketing }}

                                            </div>

                                        @endif

                                        @if ($approval->visit_id)

                                            <div class="text-xs mt-1
                                                        text-gray-500 dark:text-gray-400">

                                                Visit #{{ $approval->visit_id }}

                                            </div>

                                        @endif

                                    </td>


                                    {{-- Approval Type --}}
                                    <td class="px-4 py-4 whitespace-nowrap">

                                        @php
                                            $typeClass = match ($approval->approval_type) {
                                                'Ticket Only' =>
                                                    'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-300',

                                                'Visit Only' =>
                                                    'bg-orange-100 text-orange-800 dark:bg-orange-900 dark:text-orange-300',

                                                'Visit + Ticket' =>
                                                    'bg-indigo-100 text-indigo-800 dark:bg-indigo-900 dark:text-indigo-300',

                                                default =>
                                                    'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
                                            };
                                        @endphp

                                        <span class="px-2 py-1 rounded text-xs
                                                    font-medium {{ $typeClass }}">

                                            {{ $approval->approval_type }}

                                        </span>

                                    </td>

                                    {{-- Outlet --}}
                                    <td class="px-4 py-4 whitespace-nowrap">

                                        {{ $approval->visit?->outlet?->name ?? $approval->ticket?->outlet?->name ?? '-' }}

                                    </td>

                                    {{-- PIC --}}
                                    <td class="px-4 py-4 whitespace-nowrap">

                                        {{ $approval->visit?->employee?->name ?? $approval->ticket?->employee?->name ?? '-' }}

                                    </td>

                                    {{-- Submitter --}}
                                    <td class="px-4 py-4 whitespace-nowrap">

                                        <div>
                                            {{ $approval->submitter?->name ?? '-' }}
                                        </div>

                                        @if ((int) $approval->submitted_by === (int) auth()->id())

                                            <span class="inline-flex mt-1 px-2 py-0.5
                                                        rounded text-xs font-medium
                                                        bg-blue-100 text-blue-800
                                                        dark:bg-blue-900 dark:text-blue-300">

                                                My Request

                                            </span>

                                        @endif

                                    </td>

                                    {{-- Submitted At --}}
                                    <td class="px-4 py-4 whitespace-nowrap">

                                        {{ $approval->submitted_at?->format('d M Y') ?? '-' }}

                                        <div class="text-xs mt-1">

                                            {{ $approval->submitted_at?->format('H:i') ?? '-' }}

                                        </div>

                                    </td>

                                    {{-- Status --}}
                                    <td class="px-4 py-4">

                                        <span class="px-2 py-1 rounded
                                                     text-xs text-white
                                                     {{ $statusClass }}">

                                            {{ $approval->status }}

                                        </span>

                                    </td>

                                    {{-- Action --}}
                                    <td class="px-4 py-4">

                                        <a href="{{ route('completion-approvals.show', $approval->id) }}"
                                            class="font-medium text-blue-600
                                                   dark:text-blue-400
                                                   hover:underline">

                                            {{ $approval->status === 'Pending'
                                                ? 'Review'
                                                : 'Detail' }}

                                        </a>

                                    </td>

                                </tr>

                            @empty

                                <tr>

                                    <td colspan="9"
                                        class="px-6 py-10 text-center
                                               text-gray-500">

                                        No approval requests found.

                                    </td>

                                </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>


                {{-- Pagination --}}
                <div class="mt-5">

                    {{ $approvals->links() }}

                </div>

            </div>

        </div>

    </div>

</x-app-layout>