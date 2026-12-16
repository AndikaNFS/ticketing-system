<x-app-layout>
    <div class=" flex items-center ">
        <div class="relative p-3 ">
            <a href="{{ route('visits.index') }}" class="text-white p-3 text-lg   dark:text-gray-700 max-w-min ">
                <svg class="w-6 h-6 text-gray-800 absolute inset-y-0 left-2 top-3 dark:text-white" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12l4-4m-4 4 4 4"/>
                </svg>
    
            </a>

        </div>
        <h1 class="text-gray-800 dark:text-gray-100 text-xl md:text-3xl m-5 max-w-md mx-auto text-center">Details Visit Schedule</h1>

        <div class=" pe-1 px-5">
            {{-- <span>aaa</span> --}}
        </div>
    </div>
    {{-- <div class=" mt-5">
        <a href="{{ route('visits.index') }}" class="text-white bg-gray-500 py-1 px-5 text-lg m-10 rounded dark:bg-gray-400 dark:text-gray-700">Back</a>

        </div>

    <h1 class="text-gray-800 dark:text-gray-100 text-3xl m-5 max-w-md mx-auto text-center">Detail Visit Schedule</h1> --}}
    
@foreach ($visits as $detail)
<div class="max-w-xl mx-auto p-3">
    @php
        $latestApproval = $detail->latestCompletionApproval;
    @endphp

    {{-- Approvals --}}
    <div class="mb-6">
        <label for="email" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Ticketing ID</label>
        @if (!empty($detail->ticket->ticketing))
                        {{-- {{ $detail->ticket->name }} --}}
                        <p class="block p-2.5 w-full text-sm text-gray-900 bg-gray-50 rounded-lg border border-gray-300 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500">
                            {{ $detail->ticket->ticketing }}
                        </p>
                    @else
                        <span class="text-gray-400 italic">Tidak ada ticket</span>

                        @endif
    </div> 
    {{-- <div class="flex justify-between"> --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <div class="flex flex-col">
                <label for="problem" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Problem</label>
                @if (!@empty($detail->ticket->problem))
                    <p class="tracking-tight text-gray-500 md:text-lg dark:text-gray-400">{{ $detail->ticket->problem }}</p>
                    
                @else
                    <span class="text-gray-400 italic">Tidak ada ticket</span> 
                @endif
            </div>
            
            <div class="flex flex-col">
                <label for="outlet" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Outlet</label>
                <p class="tracking-tight text-gray-500 md:text-lg dark:text-gray-400">{{ $detail->outlet->name }}</p>
            </div>
        
            <div class="flex flex-col">
                <label for="status" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Visit Date</label>
                <p class="tracking-tight text-gray-500 md:text-lg dark:text-gray-400">{{ $detail->tanggal_visit }}</p>
            </div>
        
            <div class="flex flex-col">
                <label for="it_name" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">IT Name</label>
                <p class="tracking-tight text-gray-500 md:text-lg dark:text-gray-400">{{ $detail->pic }}</p>
            </div>
        
            {{-- <div class="flex flex-col">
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
            </div> --}}
        </div>
        
    {{-- </div> --}}
    <div class="mb-5">
        
        <label for="description" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Description</label>
        <textarea name="description" id="description" rows="5" 
            class="w-full text-gray-900 bg-gray-300 rounded-lg border border-gray-300 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500" disabled placeholder="Write your thoughts here..."> 
            @if (!@empty($detail->description))
                        {{ $detail->description }}
            @else
                <span class="text-gray-400 italic">Belum ada deskripsi</span>
            @endif
        </textarea>
        
        {{-- <textarea id="description" name="description" cols="30" rows="4" class="w-full text-lg text-gray-900 bg-gray-50 rounded-lg border border-gray-300 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500" disabled>
            @if (!@empty($detail->description))
                        {{ $detail->description }}
                    @else
                        <span class="text-gray-400 italic">Belum ada deskripsi</span>
                    @endif
        </textarea> --}}

    </div>
    <div class="mb-5">
        
        <label for="status" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Status</label>
        <p id="status" name="status" rows="4" class="block p-2.5 w-full text-lg text-gray-900 bg-gray-50 rounded-lg border border-gray-300 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500">
            @if (!@empty($detail->status))
                        {{ $detail->status }}
                    @else
                        <span class="text-gray-400 italic">Belum ada Status</span>
                    @endif
        </p>

    </div>

    @if ($latestApproval)
     @php
         $approvalClass = match ($latestApproval->status) {
            'Pending' => 'bg-purple-500',
            'Approved' => 'bg-green-500',
            'Rejected' => 'bg-red-500',
            default => 'bg-gray-500',
         };
     @endphp

    <div class="mb-6 p-4 border border-gray-200 rounded-lg bg-gray-50 dark:bg-gray-800 dark:border-gray-700">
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

            <div>
                <p class="text-gray-500 dark:text-gray-400">
                    Reviewed At
                </p>

                <p class="font-medium text-gray-900 dark:text-white">
                    {{ $latestApproval->reviewed_at?->format('d M Y H:i') ?? '-' }}
                </p>
            </div>
        </div>
        {{-- Completion Notes --}}
        @if ($latestApproval->completion_notes)

            <div class="mt-4 pt-4 border-t
                        dark:border-gray-700">

                <p class="text-sm font-medium
                          text-gray-900 dark:text-white">
                    Completion Notes
                </p>

                <p class="mt-1 text-sm text-gray-600
                          dark:text-gray-300
                          whitespace-pre-line break-words">
                    {{ $latestApproval->completion_notes }}
                </p>

            </div>

        @endif

        {{-- Pending --}}
        @if ($latestApproval->status === 'Pending')

            <div class="mt-4 p-3 rounded-lg text-sm
                        bg-purple-100 text-purple-800
                        dark:bg-gray-700 dark:text-purple-300">

                Waiting for approval from an approver.

            </div>

        @endif

        {{-- Approved --}}
        @if ($latestApproval->status === 'Approved')

            <div class="mt-4 p-3 rounded-lg text-sm
                        bg-green-50 text-green-800
                        dark:bg-gray-700 dark:text-green-400">

                Completion has been approved.

            </div>

        @endif

        {{-- Rejected --}}
        @if ($latestApproval->status === 'Rejected')

            <div class="mt-4 p-3 rounded-lg text-sm
                        bg-red-50 text-red-800
                        dark:bg-gray-700 dark:text-red-400">

                <p class="font-semibold">
                    Rejection Reason
                </p>

                <p class="mt-1 whitespace-pre-line break-words">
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