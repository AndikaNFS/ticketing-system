<x-app-layout>
    <div class=" grid grid-cols-3 items-center">
        <div class="relative p-3 ">
            <a href="{{ route('tickets.index') }}" class="text-white p-3 text-lg m-10 rounded-full  dark:text-gray-700 max-w-min ">
                <svg class="w-6 h-6 text-gray-800 absolute inset-y-0 left-2 top-3 dark:text-white" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12l4-4m-4 4 4 4"/>
                </svg>
    
            </a>

        </div>

        <h1 class="text-gray-800  dark:text-gray-100 text-xl md:text-3xl m-5 max-w-md mx-auto text-center">Details Ticketing</h1>
        
    </div>

    
@foreach ($ticket as $detail)
<div class="max-w-xl mx-auto  p-3 ">
    @if ($detail->visits->isNotEmpty())

        @php
            $linkedVisits = $detail->visits;

            $totalVisits = $linkedVisits->count();

            $cancelledVisits = $linkedVisits
                ->where('status', 'Cancelled')
                ->count();

            $finishedVisits = $linkedVisits
                ->where('status', 'Finished')
                ->count();

            $requiredVisits =
                $totalVisits - $cancelledVisits;

            $remainingVisits = max(
                0,
                $requiredVisits - $finishedVisits
            );

            $progress = $requiredVisits > 0
                ? round(
                    ($finishedVisits / $requiredVisits) * 100
                )
                : 0;
        @endphp

        <div class="mt-6 mb-6 p-4 sm:p-5 bg-white rounded-lg border border-gray-200 shadow-sm dark:bg-gray-800 dark:border-gray-700">

            {{-- Header --}}
            <div class="flex flex-wrap items-center
                        justify-between gap-2 mb-4">

                <h3 class="text-lg font-semibold
                        text-gray-900 dark:text-white">

                    Visit Completion Progress

                </h3>

                <span class="text-sm text-gray-500
                            dark:text-gray-400">

                    {{ $finishedVisits }} of
                    {{ $requiredVisits }} completed

                </span>

            </div>


            {{-- Progress Bar --}}
            <div class="mb-5">

                <div class="flex justify-between mb-2">

                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">

                        Completion

                    </span>

                    <span class="text-sm font-semibold
                                text-green-600">

                        {{ $progress }}%

                    </span>

                </div>

                <div class="w-full bg-gray-200 rounded-full h-3 dark:bg-gray-700">

                    <div
                        class="bg-green-500 h-3
                            rounded-full transition-all"
                        style="width: {{ $progress }}%"
                    ></div>

                </div>

            </div>


            {{-- Summary --}}
            <div class="grid grid-cols-3 gap-3 mb-5">

                <div class="p-3 rounded-lg bg-gray-50
                            dark:bg-gray-700">

                    <p class="text-xs text-gray-500
                            dark:text-gray-400">

                        Total Visits

                    </p>

                    <p class="mt-1 text-xl font-bold
                            text-gray-900 dark:text-white">

                        {{ $totalVisits }}

                    </p>

                </div>

                <div class="p-3 rounded-lg bg-green-50
                            dark:bg-gray-700">

                    <p class="text-xs text-gray-500
                            dark:text-gray-400">

                        Finished

                    </p>

                    <p class="mt-1 text-xl font-bold
                            text-green-600">

                        {{ $finishedVisits }}

                    </p>

                </div>

                <div class="p-3 rounded-lg bg-yellow-50
                            dark:bg-gray-700">

                    <p class="text-xs text-gray-500
                            dark:text-gray-400">

                        Remaining

                    </p>

                    <p class="mt-1 text-xl font-bold
                            text-yellow-600">

                        {{ $remainingVisits }}

                    </p>

                </div>

            </div>


            {{-- Linked Visits Table --}}
            <div class="overflow-x-auto">

                <table class="w-full text-sm text-left
                            text-gray-500
                            dark:text-gray-400">

                    <thead class="text-xs uppercase
                                bg-gray-50 text-gray-700
                                dark:bg-gray-700
                                dark:text-gray-300">

                        <tr>
                            <th class="px-3 py-3">Visit</th>
                            <th class="px-3 py-3">PIC</th>
                            <th class="px-3 py-3">Date</th>
                            <th class="px-3 py-3">Status</th>
                        </tr>

                    </thead>

                    <tbody>

                        @foreach (
                            $linkedVisits->sortBy('tanggal_visit')
                            as $linkedVisit
                        )

                            @php
                                $visitStatusClass = match (
                                    $linkedVisit->status
                                ) {
                                    'Open' => 'bg-blue-500',
                                    'InProgress' => 'bg-yellow-500',
                                    'Pending' => 'bg-purple-500',
                                    'Finished' => 'bg-green-500',
                                    'Reschedule' => 'bg-orange-500',
                                    'Cancelled' => 'bg-gray-500',
                                    default => 'bg-gray-500',
                                };
                            @endphp

                            <tr class="border-b
                                    dark:border-gray-700">

                                <td class="px-3 py-3">

                                    <a href="{{ route('visits.detail', $linkedVisit->id) }}"
                                        class="font-medium
                                            text-blue-600
                                            dark:text-blue-400
                                            hover:underline">

                                        #{{ $linkedVisit->id }}

                                    </a>

                                </td>

                                <td class="px-3 py-3">

                                    {{ $linkedVisit->employee?->name ?? '-' }}

                                </td>

                                <td class="px-3 py-3
                                        whitespace-nowrap">

                                    {{ $linkedVisit->tanggal_visit?->format('d M Y H:i') ?? '-' }}

                                </td>

                                <td class="px-3 py-3">

                                    <span class="px-2 py-1
                                                rounded text-xs
                                                text-white
                                                whitespace-nowrap
                                                {{ $visitStatusClass }}">

                                        {{ $linkedVisit->status }}

                                    </span>

                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>


            {{-- Cancelled Information --}}
            @if ($cancelledVisits > 0)

                <p class="mt-4 text-xs text-gray-500
                        dark:text-gray-400">

                    Cancelled Visits: {{ $cancelledVisits }}.
                    Excluded from completion progress.

                </p>

            @endif


            {{-- Completion Information --}}
            <div class="mt-4 p-3 rounded-lg
                        bg-gray-50 text-sm
                        text-gray-700
                        dark:bg-gray-700
                        dark:text-gray-300">

                @if ($detail->status === 'Done')

                    All required visits have been completed.

                @elseif ($detail->status === 'Pending')

                    Waiting for completion approval.

                @elseif ($requiredVisits === 0)

                    All linked visits have been cancelled.

                @elseif ($remainingVisits === 0)

                    All visits are marked as finished.
                    Ticket completion requires verification.

                @else

                    Waiting for {{ $remainingVisits }}
                    remaining visit(s) to be completed.

                @endif

            </div>

        </div>

    @endif
    @php
        $latestApproval = $detail->completionApprovals->first();
    @endphp
    <div class="flex space-x-5 mb-5 text-gray-900 dark:text-white">
        <p class="text-l ">Created At : </p>
        <span class="font-sans">{{ $detail->user }}</span>
    </div>
    <div class="flex justify-between">
        {{-- @if ($ticket->editor) --}}
            <div class="flex space-x-5 mb-5 text-gray-900 dark:text-white">
                <p class="text-l text-gray-500">Edited By : 
                    <span class="font-sans">{{ $edit->editor ? $edit->editor->name : '-' }}</span>

                </p>
            </div>
            <div class="flex space-x-5 mb-5 text-gray-900 dark:text-white">
                <p class="text-l text-gray-500">Last edited : 
                    <span class="font-sans">{{ $edit->updated_at->format('d M Y H:i') }}</span>

                </p>
            </div>
        {{-- @endif --}}
        
    </div>


    <div class="mb-6">
        <label for="email" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Ticketing ID</label>
        <p class="block p-2.5 w-full text-sm text-gray-900 bg-gray-50 rounded-lg border border-gray-300 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500">{{ $detail->ticketing }}</p>
    </div> 
    {{-- <div class="flex justify-between"> --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <div class="flex flex-col">
                <label for="problem" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Problem</label>
                <p class="tracking-tight text-gray-500 md:text-lg dark:text-gray-400">{{ $detail->problem }}</p>
            </div>
            
            <div class="flex flex-col">
                <label for="outlet" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Outlet</label>
                <p class="tracking-tight text-gray-500 md:text-lg dark:text-gray-400">{{ $detail->outlet->name }}</p>
            </div>
        
            <div class="flex flex-col">
                <label for="status" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Status</label>
                <p class="tracking-tight text-gray-500 md:text-lg dark:text-gray-400">{{ $detail->status }}</p>
            </div>
        
            <div class="flex flex-col">
                <label for="it_name" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">IT Name</label>
                <p class="tracking-tight text-gray-500 md:text-lg dark:text-gray-400">{{ $detail->employee->name }}</p>
            </div>
        
            <div class="flex flex-col">
                <label for="start_date" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Start Date</label>
                <p class="tracking-tight text-gray-500 md:text-lg dark:text-gray-400">
                    @if (!empty($detail->start_date))
                        {{ $detail->start_date }}
                    @else
                        <span class="text-gray-400 italic">Belum ada data</span>
                    @endif
                        
                </p>
            </div>
        
            <div class="flex flex-col">
                <label for="date_finish" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Date Finish</label>
                <p class="tracking-tight text-gray-500 md:text-lg dark:text-gray-400">
                    @if (!@empty($detail->date_finish))
                        {{ $detail->date_finish }}
                    @else
                        <span class="text-gray-400 italic">Belum ada data</span>
                    @endif
                </p>
            </div>
        </div>
        
    {{-- </div> --}}
    <div class="mb-5">
        
        <label for="description" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Description</label>
        <p id="description" name="description" rows="4" class="block p-2.5 w-full text-lg text-gray-900 bg-gray-50 rounded-lg border border-gray-300 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500">
            @if (!@empty($detail->description))
                        {{ $detail->description }}
                    @else
                        <span class="text-gray-400 italic">Belum ada deskripsi</span>
                    @endif
        </p>

    </div>
   @if ($latestApproval)

    @php
        $approvalClass = match ($latestApproval->status) {
            'Pending'  => 'bg-purple-500',
            'Approved' => 'bg-green-500',
            'Rejected' => 'bg-red-500',
            default    => 'bg-gray-500',
        };
    @endphp

    <div class="mb-6 p-4 border border-gray-200
                rounded-lg bg-gray-50
                dark:bg-gray-800 dark:border-gray-700">

        {{-- Header --}}
        <div class="flex justify-between items-center mb-4">

            <h3 class="font-semibold text-gray-900 dark:text-white">
                Completion Approval
            </h3>

            <span class="px-2 py-1 rounded text-white text-xs
                         {{ $approvalClass }}">
                {{ $latestApproval->status }}
            </span>

        </div>

        {{-- Approval Information --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">

            <div>
                <p class="text-gray-500 dark:text-gray-400">
                    Visit ID
                </p>

                <p class="font-medium text-gray-900 dark:text-white">
                    {{ $latestApproval->visit_id ? '#' . $latestApproval->visit_id : '-' }}
                </p>
            </div>

            <div>

                <p class="text-gray-500 dark:text-gray-400">
                    Approval Type
                </p>

                <p class="font-medium text-gray-900 dark:text-white">
                    {{ $latestApproval->approval_type }}
                </p>

            </div>

            <div>
                <p class="text-gray-500 dark:text-gray-400">
                    Submitted By
                </p>

                <p class="font-medium text-gray-900 dark:text-white">
                    {{ $latestApproval->submitter?->name ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-gray-500 dark:text-gray-400">
                    Submitted At
                </p>

                <p class="font-medium text-gray-900 dark:text-white">
                    {{ $latestApproval->submitted_at?->format('d M Y H:i') ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-gray-500 dark:text-gray-400">
                    Reviewed By
                </p>

                <p class="font-medium text-gray-900 dark:text-white">
                    {{ $latestApproval->reviewer?->name ?? '-' }}
                </p>
            </div>

            @if ($latestApproval->reviewed_at)

                <div>
                    <p class="text-gray-500 dark:text-gray-400">
                        Reviewed At
                    </p>

                    <p class="font-medium text-gray-900 dark:text-white">
                        {{ $latestApproval->reviewed_at->format('d M Y H:i') }}
                    </p>
                </div>

            @endif

        </div>

        {{-- Completion Notes --}}
        @if ($latestApproval->completion_notes)

            <div class="mt-4 pt-4 border-t dark:border-gray-700">

                <p class="text-sm font-medium text-gray-900 dark:text-white">
                    Completion Notes
                </p>

                <p class="mt-1 text-sm text-gray-600
                          dark:text-gray-300 whitespace-pre-line">
                    {{ $latestApproval->completion_notes }}
                </p>

            </div>

        @endif

        {{-- Pending Information --}}
        @if ($latestApproval->status === 'Pending')

            <div class="mt-4 p-3 rounded-lg text-sm
                        bg-purple-100 text-purple-800
                        dark:bg-gray-700 dark:text-purple-300">

                Waiting for approval from an approver.

            </div>

        @endif

        {{-- Rejection Reason --}}
        @if ($latestApproval->status === 'Rejected')

            <div class="mt-4 p-3 rounded-lg text-sm
                        bg-red-50 text-red-800
                        dark:bg-gray-700 dark:text-red-400">

                <p class="font-semibold">
                    Rejection Reason
                </p>

                <p class="mt-1 whitespace-pre-line">
                    {{ $latestApproval->rejection_reason ?? '-' }}
                </p>

            </div>

        @endif

    </div>

@endif

    <label for="" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Media</label>

    <div x-data="{ open: false, media: '', isVideo: false }">
        <div class="grid grid-cols-3 gap-4">
            @foreach ($detail->images as $media)
                <div class="relative cursor-pointer mb-8"
                     @click="open = true;
                             media = '{{ asset('storage/' . $media->path) }}';
                             isVideo = '{{ pathinfo($media->path, PATHINFO_EXTENSION) }}' === 'mp4'">

                     
                    @if (pathinfo($media->path, PATHINFO_EXTENSION) === 'mp4')
                        <video class="w-full h-32 object-cover rounded" muted loop>
                            <source src="{{ asset('storage/' . $media->path) }}" type="video/mp4">
                        </video>
                    @else
                        <img src="{{ asset('storage/' . $media->path) }}" alt="" class="w-full h-32 object-cover rounded" />
                    @endif
                </div>
            @endforeach
        </div>

    @include('completion-approvals.history', ['approvalHistory' => $detail->completionApprovals])

    
        {{-- Modal --}}
        <div x-show="open" x-transition class="fixed inset-0 bg-black bg-opacity-80 flex items-center justify-center z-50">
            <div class="relative">
                <template x-if="isVideo">
                    <video controls autoplay class="max-h-[90vh] rounded shadow-lg">
                        <source :src="media" type="video/mp4">
                        Your browser does not support the video tag.
                    </video>
                </template>
                <template x-if="!isVideo">
                    <img :src="media" class="max-h-[90vh] rounded shadow-lg">
                </template>
    
                <button @click="open = false" class="absolute top-2 right-2 text-white bg-red-600 hover:bg-red-700 px-3 py-1 rounded">
                    Close
                </button>
            </div>
        </div>
    </div>
</div>

    
@endforeach

</x-app-layout>