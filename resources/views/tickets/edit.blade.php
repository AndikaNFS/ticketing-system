<x-app-layout>
    @php
        $isPending = $ticket->status === 'Pending';

        $isLocked = $isPending;

        $hasLinkedVisits = (bool) $ticket->visits_exists;

        $latestApproval = $ticket->latestCompletionApproval;

        $isRejected =
            $ticket->status === 'InProgress'
            && $latestApproval?->status === 'Rejected'
            && $latestApproval?->isTicketOnly();

        $canManageStatus = auth()->user()->hasAnyRole([
            'superadmin',
            'admin1',
        ]);

        $canSubmitCompletion =
            !$isLocked
            && $ticket->canSubmitStandaloneCompletion()
            && auth()->user()->canSubmitCompletionRequest();

        // Status yang dapat dipilih secara manual
        $allowedStatuses = [
            'Open',
            'InProgress',
        ];

        if ($canManageStatus) {
            $allowedStatuses[] = 'Cancel';
        }

        // Pertahankan status aktual Ticket lama
        $allowedStatuses[] = $ticket->status;

        $allowedStatuses = array_unique($allowedStatuses);

        $selectedStatus = old('status', $ticket->status);

        if (
            $isLocked
            || !in_array($selectedStatus, $allowedStatuses, true)
        ) {
            $selectedStatus = $ticket->status;
        }
    @endphp

        @if(session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="max-w-md mx-auto p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50 dark:bg-gray-800 dark:text-red-400">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
            
        @endif
       {{-- Completion Approval Information --}}

        @if ($isPending)

            <div class="max-w-md mx-auto p-4 mt-5 mb-4 text-sm rounded-lg bg-purple-50 text-purple-800 border border-purple-200 dark:bg-gray-800 dark:text-purple-300 dark:border-purple-700">
                <p class="font-semibold">
                    Waiting for Approval
                </p>

                <p class="mt-2">
                    This ticket is waiting for completion approval.
                    All fields and documentation are locked
                    until reviewed.
                </p>

                @if ($latestApproval)
                    <div class="mt-3 pt-3 border-t border-purple-200 dark:border-purple-700">
                        <p>
                            Submitted By:
                            {{ $latestApproval->submitter?->name ?? '-' }}
                        </p>

                        <p class="mt-1">
                            Submitted At:
                            {{ $latestApproval->submitted_at?->format('d M Y H:i') ?? '-' }}
                        </p>

                    </div>

                @endif

            </div>

        @elseif ($isRejected)

            <div class="max-w-md mx-auto p-4 mt-5 mb-4 text-sm rounded-lg bg-red-50 text-red-800 border border-red-200 dark:bg-gray-800 dark:text-red-400 dark:border-red-800">

                <p class="font-semibold">
                    Completion Rejected
                </p>

                <div class="mt-3 space-y-1">

                    <p>
                        <span class="font-medium">
                            Reviewed By:
                        </span>

                        {{ $latestApproval->reviewer?->name ?? '-' }}
                    </p>

                    <p>
                        <span class="font-medium">
                            Reviewed At:
                        </span>

                        {{ $latestApproval->reviewed_at?->format('d M Y H:i') ?? '-' }}
                    </p>

                </div>

                <div class="mt-3 pt-3 border-t
                            border-red-200 dark:border-red-800">

                    <p class="font-semibold">
                        Rejection Reason
                    </p>

                    <p class="mt-1 whitespace-pre-line break-words">
                        {{ $latestApproval->rejection_reason ?? '-' }}
                    </p>

                </div>

                <p class="mt-3 text-xs">
                    Please make the necessary corrections
                    before resubmitting the completion.
                </p>

            </div>

        @elseif (
            $hasLinkedVisits
            && !in_array($ticket->status, ['Done', 'Cancel'], true)
        )

            <div class="max-w-md mx-auto p-4 mt-5 mb-4
                        text-sm rounded-lg
                        bg-blue-50 text-blue-800
                        dark:bg-gray-800 dark:text-blue-300">

                <p class="font-semibold">
                    Completion Approval Required
                </p>

                <p class="mt-1">
                    This ticket has linked visits.
                    Please submit completion through the Visit module.
                </p>

            </div>

        @endif

        <div class=" grid grid-cols-3 items-center">
        <div class="relative p-3 ">
            <a href="{{ route('tickets.index') }}" class="text-white p-3 text-lg m-10 rounded-full  dark:text-gray-700 max-w-min ">
                <svg class="w-6 h-6 text-gray-800 absolute inset-y-0 left-2 top-3 dark:text-white" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12l4-4m-4 4 4 4"/>
                </svg>
    
            </a>

        </div>

        <h1 class="text-gray-800  dark:text-gray-100 text-xl md:text-3xl m-5 max-w-md mx-auto text-center">Edit Ticketing</h1>
        
    </div>


@if (
    auth()->user()->canSubmitCompletionRequest()
    && $ticket->canSubmitLinkedFinalization()
)

    <div class="mt-5 p-4 rounded-lg border
                border-green-200 bg-green-50
                dark:bg-gray-800 dark:border-green-800">

        <div class="flex flex-wrap items-center
                    justify-between gap-4">

            <div>

                <h3 class="font-semibold text-green-800
                           dark:text-green-400">

                    Ready for Final Completion

                </h3>

                <p class="mt-1 text-sm text-gray-600
                          dark:text-gray-300">

                    All required visits have been completed.
                    You can now submit this ticket for
                    final completion approval.

                </p>

            </div>

            @if ($ticket->start_date)

                <button
                    type="button"
                    data-modal-target="finalCompletionModal-{{ $ticket->id }}"
                    data-modal-toggle="finalCompletionModal-{{ $ticket->id }}"
                    class="px-4 py-2.5 text-sm font-medium
                           rounded-lg text-white bg-green-600
                           hover:bg-green-700"
                >

                    Submit Final Completion

                </button>

            @else

                <p class="text-sm text-orange-600
                          dark:text-orange-400">

                    Please save the Start Date first.

                </p>

            @endif

        </div>

    </div>

    @if ($ticket->start_date)

        @include('tickets.partials.final-completion-modal', [
            'ticket' => $ticket
        ])

    @endif

@endif
    
<form action="{{ isset($ticket) ? route('tickets.update', $ticket->id) : route('tickets.store') }}" id="ticketForm" method="post" enctype="multipart/form-data" class="max-w-md mx-auto mt-10 p-2">
    
    @csrf
    @method('PUT')
    
    <fieldset @disabled($isLocked) class="disabled:opacity-60">

        <div class="flex space-x-5 mb-5 text-gray-900 dark:text-white">
            <p class="text-l ">Created At : </p>
            <span class="font-sans">{{ $ticket->user }}</span>
        </div>
        <div class="flex justify-between">
            <div class="flex space-x-5 mb-5 text-gray-900 dark:text-white">
                    <p class="text-l text-gray-500">Edited By : 
                        <span class="font-sans">{{ $ticket->editor ? $ticket->editor->name : '-' }}</span>
    
                    </p>
                </div>
                <div class="flex space-x-5 mb-5 text-gray-900 dark:text-white">
                    <p class="text-l text-gray-500">Last edited : 
                        <span class="font-sans">{{ $ticket->updated_at->translatedFormat('d M Y H:i') }}</span>
    
                    </p>
                </div>
            
        </div>
        <div class="mb-6">
            <label for="email" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Ticketing ID</label>
            <input value="{{ $ticket->ticketing }}" type="text" name="ticketing" id="ticketing" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500" placeholder=" " disabled />
            <input type="text" value="{{ $ticket->ticketing }}" name="ticketing" id="ticketing" hidden>
        </div> 
        <div class="grid gap-6 mb-6 md:grid-cols-2">
            <div>
                <label for="first_name" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Problem</label>
                <input value="{{ $ticket->problem }}" type="text" name="problem" id="problem" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500" placeholder=" " required />
            </div>
            <div>
                <label for="problem" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Outlet</label>
                <select id="outlet_id" name="outlet_id" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500">
                    <option selected disabled >Pilih Lokasi</option>
                    @foreach ($outlets as $outlet)
                        <option value="{{ $outlet->id}}"  {{ $ticket->outlet_id == $outlet->id ? 'selected' : ''}}>{{ $outlet->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>

                <label for="status"
                    class="block mb-2 text-sm font-medium
                        text-gray-900 dark:text-white">
                    Status
                </label>

                <select
                    id="status"
                    name="status"
                    class="bg-gray-50 border border-gray-300
                        text-gray-900 text-sm rounded-lg
                        focus:ring-blue-500 focus:border-blue-500
                        block w-full p-2.5 dark:bg-gray-700
                        dark:border-gray-600 dark:text-white"
                >

                    @if ($isLocked)

                        <option value="{{ $ticket->status }}" selected>
                            {{ $ticket->status }}
                        </option>

                    @else

                        @foreach ($allowedStatuses as $status)

                            <option value="{{ $status }}"
                                @selected($selectedStatus === $status)>

                                {{ $status }}

                            </option>

                        @endforeach

                    @endif

                </select>

                @if (!$isLocked && $ticket->status !== 'Done')

                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">

                        @if ($hasLinkedVisits)

                            Completion must be submitted through the Visit module.

                        @else

                            Done status requires Completion Approval.

                        @endif

                    </p>

                @endif

            </div>
    
            <div>
                <label for="phone" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">IT Name</label>
                <select id="employee_id" name="employee_id" 
                    class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500"
                    >
                    <option selected disabled >Pilih PIC</option>
                    @foreach ($employees as $emp )
                        <option value="{{ $emp->id }}"
                            {{ old('employee_id', $ticket->employee_id) == $emp->id ? 'selected' : '' }}>
                            {{ $emp->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                
                <label for="start_date" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Start Date</label>
                <label for="start_date" class="peer-focus:font-medium absolute text-sm text-gray-800 dark:text-gray-400 duration-300 transform -translate-y-6 scale-75 top-3 -z-10 origin-[0] peer-focus:start-0 rtl:peer-focus:translate-x-1/4 peer-focus:text-blue-600 peer-focus:dark:text-blue-500 peer-placeholder-shown:scale-100 peer-placeholder-shown:translate-y-0 peer-focus:scale-75 peer-focus:-translate-y-6">Date Finish</label>
                        <input type="datetime-local" 
                            value="{{ old('start_date', $ticket->start_date?->format('Y-m-d\TH:i')) }}"  
                            name="start_date" 
                            id="start_date" 
                            class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500"
                            placeholder=" "
                        >
                        
            </div>
            <div id=dateFinishWrapper
                @class([
                    'hidden' => !in_array($selectedStatus, ['Done', 'Cancel']) && !($isLocked && $ticket->date_finish),
                ])>
                <label for="date_finish" class="block mb-2 text-sm font-meedium text-gray-900 dark:text-white">
                    Date Finish
                </label>

                <input 
                    type="datetime-local"
                    value="{{ old('date_finish', $ticket->date_finish?->format('Y-m-d\TH:i')) }}"
                    name="date_finish"
                    id="date_finish"
                    @required(!$isLocked && $selectedStatus === 'Done')
                    class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white"
                    >
            </div>
        </div>
        <div class="mb-5">
            
            <label for="description" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Description</label>
            <textarea 
            name="description" id="description"
            cols="30" rows="5" 
                class="w-full text-gray-900 bg-gray-300 rounded-lg border border-gray-300 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500" placeholder="Write your thoughts here..."
               
            > {{ old('description', $ticket->description ) }}</textarea>
        </div>
    
        <div class="mb-4">
            <label class="block text-sm text-gray-700 font-medium dark:text-gray-50">Upload Gambar</label>
            <input 
                type="file" 
                name="images[]" 
                id="images"
                multiple
                accept="image/*,video/mp4"
                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm bg-gray-300 text-gray-900 dark:text-white dark:bg-gray-700 focus:ring-blue-500 focus:border-blue-500">
            <p class="text-xs text-gray-500 mt-1">Boleh upload lebih dari satu.</p>
    
            <div class="grid grid-cols-3 gap-4 mt-4" id="imagePreview"></div>
        </div>
        @if (!$isLocked)

            <div class="flex flex-wrap items-center gap-3 mb-10">

                {{-- Save Changes --}}
                <button
                    type="submit"
                    name="action"
                    value="save"
                    class="px-5 py-2.5 text-sm font-medium
                        text-white bg-blue-700 rounded-lg
                        hover:bg-blue-800 focus:ring-4
                        focus:ring-blue-300
                        dark:bg-blue-600
                        dark:hover:bg-blue-700"
                >
                    Save Changes
                </button>


                {{-- Submit Completion --}}
                @if ($canSubmitCompletion)

                    <button
                        type="button"
                        id="submitCompletionButton"
                        data-modal-target="submitCompletionModal"
                        data-modal-toggle="submitCompletionModal"
                        class="px-5 py-2.5 text-sm font-medium
                            text-white bg-green-600 rounded-lg
                            hover:bg-green-700 focus:ring-4
                            focus:ring-green-300
                            {{ $selectedStatus !== 'InProgress'
                                    ? 'hidden'
                                    : '' }}"
                    >

                        {{ $isRejected
                            ? 'Resubmit Completion'
                            : 'Submit Completion' }}

                    </button>

                @endif

            </div>

        @endif
    </fieldset>

</form>

    @if (isset($ticket) && $ticket->images->count())

        <div class="grid grid-cols-3 gap-4 max-w-md mx-auto mt-10">
            @foreach ($ticket->images as $media)
                <div class="relative">
                    {{-- <img src="{{ asset('storage/' . $media->path) }}" alt="" class="w-full h-32 object-cover mb-10 rounded" /> --}}
                    @php
                    $ext = pathinfo($media->path, PATHINFO_EXTENSION);
                    @endphp
            
                    @if(in_array(strtolower($ext), ['mp4']))
                        <video controls class="w-full h-32 object-cover mb-10 rounded">
                            <source src="{{ asset('storage/' . $media->path) }}" type="video/mp4">
                            Your browser does not support the video tag.
                        </video>
                    @else
                        <img src="{{ asset('storage/' . $media->path) }}" alt="" class="w-full h-32 object-cover mb-10 rounded" />
                    @endif
                    @if (!$isLocked)
                    <form action="{{ route('ticket.images.destroy', $media->id) }}" method="POST" class="absolute top-1 right-1">
                        @csrf
                        @method('DELETE')
                        <button type="submit" 
                            class="bg-red-500 text-white text-xs px-2 py-1 rounded hover:bg-red-600"
                            onclick="return confirm('Yakin hapus media ini?')">
                            Hapus
                        </button>
                    </form>
                        
                    @endif
                </div>
            @endforeach
        </div>
    @endif

{{-- </form> --}}

<script>
    document.getElementById('images').addEventListener('change', function(event) {
        const imagePreview = document.getElementById('imagePreview');
        imagePreview.innerHTML = ''; // Clear preview
    
        Array.from(event.target.files).forEach(file => {
            const reader = new FileReader();
            reader.onload = function(e) {
                const img = document.createElement('img');
                img.src = e.target.result;
                img.classList.add('w-full', 'h-32', 'object-cover', 'rounded');
                imagePreview.appendChild(img);
            }
            reader.readAsDataURL(file);
        });
    });

    document.addEventListener('DOMContentLoaded', function () {

        const statusInput =
            document.getElementById('status');

        const startDateInput =
            document.getElementById('start_date');

        const dateFinishInput =
            document.getElementById('date_finish');

        const dateFinishWrapper =
            document.getElementById('dateFinishWrapper');

        const isLocked = @json($isLocked);

        if (
            isLocked ||
            !statusInput ||
            !startDateInput ||
            !dateFinishInput ||
            !dateFinishWrapper
        ) {
            return;
        }

        function toggleDateFinish() {

            const status = statusInput.value;

            const showDateFinish =
                ['Done', 'Cancel'].includes(status);

            dateFinishWrapper.classList.toggle(
                'hidden',
                !showDateFinish
            );

            dateFinishInput.disabled = !showDateFinish;

            dateFinishInput.required = status === 'Done';

            startDateInput.required = status === 'Done';

        }

        statusInput.addEventListener(
            'change',
            toggleDateFinish
        );

        toggleDateFinish();

    });
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {

            const statusInput =
                document.getElementById('status');

            const submitCompletionButton =
                document.getElementById('submitCompletionButton');

            const canSubmitCompletion =
                @json($canSubmitCompletion);

            if (!statusInput || !submitCompletionButton) {
                return;
            }

            function toggleSubmitCompletion() {

                const showButton =
                    canSubmitCompletion &&
                    statusInput.value === 'InProgress';

                submitCompletionButton.classList.toggle(
                    'hidden',
                    !showButton
                );

            }

            statusInput.addEventListener(
                'change',
                toggleSubmitCompletion
            );

            toggleSubmitCompletion();

        });
    </script>
    @if ($canSubmitCompletion)

        <div
            id="submitCompletionModal"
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

                    {{-- Modal Header --}}
                    <div class="flex justify-between items-center
                                p-4 border-b dark:border-gray-600">

                        <h3 class="text-lg font-semibold
                                text-gray-900 dark:text-white">

                            {{ $isRejected
                                ? 'Resubmit Completion'
                                : 'Submit Completion' }}

                        </h3>

                        <button
                            type="button"
                            data-modal-hide="submitCompletionModal"
                            class="text-gray-400 hover:text-gray-900
                                dark:hover:text-white text-2xl"
                        >
                            &times;
                        </button>

                    </div>


                    {{-- Modal Body --}}
                    <div class="p-5 space-y-4">

                        <p class="text-sm text-gray-600
                                dark:text-gray-300">

                            Are you sure you want to submit
                            this ticket for completion approval?

                        </p>

                        <div class="p-4 rounded-lg text-sm
                                    bg-purple-50 text-purple-800
                                    dark:bg-gray-800
                                    dark:text-purple-300">

                            <p class="font-semibold mb-2">
                                The following changes will be applied:
                            </p>

                            <ul class="list-disc pl-5 space-y-1">

                                <li>
                                    All ticket changes will be saved.
                                </li>

                                <li>
                                    Selected documentation will be uploaded.
                                </li>

                                <li>
                                    Ticket status becomes Pending.
                                </li>

                                <li>
                                    The ticket will be locked
                                    until reviewed.
                                </li>

                            </ul>

                        </div>


                        {{-- Completion Notes --}}
                        <div>

                            <label
                                for="completion_notes"
                                class="block mb-2 text-sm
                                    font-medium text-gray-900
                                    dark:text-white"
                            >

                                Completion Notes

                            </label>

                            <textarea
                                id="completion_notes"
                                name="completion_notes"
                                form="ticketForm"
                                rows="5"
                                maxlength="5000"
                                placeholder="Describe the completed work..."
                                class="block w-full p-2.5
                                    text-sm text-gray-900
                                    bg-gray-50 rounded-lg
                                    border border-gray-300
                                    dark:bg-gray-600
                                    dark:border-gray-500
                                    dark:text-white"
                            >{{ old('completion_notes') }}</textarea>

                            @error('completion_notes')

                                <p class="mt-2 text-sm text-red-600">
                                    {{ $message }}
                                </p>

                            @enderror

                        </div>

                    </div>


                    {{-- Modal Footer --}}
                    <div class="flex justify-end gap-3 p-4
                                border-t dark:border-gray-600">

                        <button
                            type="button"
                            data-modal-hide="submitCompletionModal"
                            class="px-4 py-2.5 text-sm font-medium
                                border border-gray-300 rounded-lg
                                dark:border-gray-500 dark:text-white"
                        >
                            Cancel
                        </button>

                        <button
                            type="submit"
                            form="ticketForm"
                            name="action"
                            value="submit_completion"
                            class="px-4 py-2.5 text-sm font-medium
                                bg-green-600 hover:bg-green-700
                                text-white rounded-lg"
                        >

                            {{ $isRejected
                                ? 'Confirm Resubmit'
                                : 'Confirm Submit' }}

                        </button>

                    </div>

                </div>

            </div>

        </div>

    @endif
    
</x-app-layout>