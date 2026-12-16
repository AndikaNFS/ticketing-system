<x-app-layout>
    @php
        $isPending = $visits->status === 'Pending';
        $isFinished = $visits->status === 'Finished';
        $isLocked = $isPending || $isFinished;
        $latestApproval = $visits->latestCompletionApproval;
        $isRejected = $latestApproval?->status === 'Rejected';

        $canSubmitCompletion =
            !$isLocked
            && $visits->status === 'InProgress'
            && auth()->user()->canSubmitCompletionRequest();
    @endphp
    @if ($errors->any())
    <div class="max-w-md mx-auto p-4 mb-4 text-sm
                text-red-800 rounded-lg bg-red-50
                dark:bg-gray-800 dark:text-red-400">

        @foreach ($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach

    </div>
    @endif

    @if ($isPending)
        <div class="max-w-md mx-auto p-4 mt-5
                    text-sm text-yellow-800 rounded-lg
                    bg-yellow-50 border border-yellow-200
                    dark:bg-gray-800 dark:text-yellow-300">

            <div class="font-semibold">
                Waiting for Approval
            </div>

            <div class="mt-1">
                This visit has been submitted for completion.
                All fields are locked until reviewed.
            </div>

        </div>
    @elseif ($isFinished)
        <div class="max-w-md mx-auto p-4 mt-5
                    text-sm text-green-800 rounded-lg
                    bg-green-50 dark:bg-gray-800
                    dark:text-green-400">

            <div class="font-semibold">
                Completion Approved
            </div>

            This visit has been completed.

        </div>
    @endif
    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    <div class=" grid grid-cols-3 items-center">
        <div class="relative p-3 ">
            <a href="{{ route('visits.index') }}" class="text-white p-3 text-lg m-10 rounded-full  dark:text-gray-700 max-w-min ">
                <svg class="w-6 h-6 text-gray-800 absolute inset-y-0 left-2 top-3 dark:text-white" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12l4-4m-4 4 4 4"/>
                </svg>
    
            </a>

        </div>

        <h1 class="text-gray-800  dark:text-gray-100 text-xl md:text-3xl m-5 max-w-md mx-auto text-center">Form Edit Visit</h1>
        <div class=" pe-1 px-5">
        </div>
    </div>
    
    @if ($isRejected && !$isLocked)
        <div class="max-w-md mx-auto p-4 mt-5 mb-4
                    text-sm text-red-800 rounded-lg
                    bg-red-50 border border-red-200
                    dark:bg-gray-800 dark:text-red-400
                    dark:border-red-800">

            <div class="flex items-center gap-2 mb-3">

                <svg class="w-5 h-5 shrink-0"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24">

                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M12 8v4m0 4h.01M21 12a9 9
                        0 11-18 0 9 9 0 0118 0z"
                    />

                </svg>

                <span class="font-semibold">
                    Completion Rejected
                </span>

            </div>

            <div class="space-y-1">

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

    @endif
    <form action="{{ route('visits.update', $visits->id) }}" id="visitForm" method="POST" enctype="multipart/form-data" class="max-w-md mx-auto mt-10 p-3">
        @csrf
        @method('PUT')
        <fieldset @disabled($isLocked) class="disable:opacity-60">
            <div class="relative z-0 w-full mb-10 group">
                <div>
                    <label for="employee_id" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">IT Name</label>
                    <select id="employee_id" name="employee_id" 
                            class="block py-2.5 px-0 w-full text-sm text-gray-800 bg-transparent border-0 border-b-2 border-gray-600 appearance-none dark:text-gray-400 dark:border-gray-700 focus:outline-none focus:ring-0 focus:border-gray-200 peer"
                            >
                            @foreach ($employees as $emp)
                                <option value="{{ $emp->id }}"
                                    {{ old('employee_id', $visits->employee_id) == $emp->id ? 'selected' : '' }}>
                                {{ $emp->name }}
                                </option>
                                
                            @endforeach
                        </select>
                </div>
            </div>
            <div class="grid md:grid-cols-1 mt-6 md:gap-3">
                <label for="outlet_id" class="block text-sm font-medium text-gray-900 dark:text-white">Outlet</label>
                @error('outlet_id')
                    <div class="text-danger">{{ $message }}</div>
                @enderror
                <select id="outlet_id" name="outlet_id" class="block py-2.5 px-0 w-full text-sm text-gray-800 bg-transparent border-0 border-b-2 border-gray-200 appearance-none dark:text-gray-400 dark:border-gray-700 focus:outline-none focus:ring-0 focus:border-gray-200 peer">
                    <option disabled selected >Pilih Lokasi</option>
                    @foreach ($outlets as $outlet)
                        <option class="text-gray-600" value="{{ $outlet->id }}" {{ $visits->outlet_id == $outlet->id ? 'selected' : ''}}>{{ $outlet->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid md:grid-cols-2 md:gap-6">
                <div class="relative z-0 w-full mb-5 group mt-10">
                    <label for="ticket_id" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Ticket</label>
                    <select name="ticket_id" id="ticket_id" class="block py-2.5 px-0 w-full text-sm text-gray-900 bg-transparent border-0 border-b-2 border-gray-600 appearance-none dark:text-white dark:border-gray-600 dark:focus:border-blue-500 focus:outline-none focus:ring-0 focus:border-blue-600 peer">
                        <option value="" class="text-black dark:text-gray-700"> Tidak ada ticket </option>
                    @foreach ($tickets as $ticket)
                        <option
                            class="bg-gray-600 dark:bg-gray-100 dark:hover:bg-gray-700 hover:bg-gray-300 text-black dark:text-gray-500" 
                            value="{{ $ticket->id }}" {{ $visits->ticket_id == $ticket->id ? 'selected' : '' }}>
                            {{ $ticket->ticketing }} - {{ $ticket->problem }}
                        </option>
                    @endforeach
                    </select>
                </div> 
                <div class="relative z-0 w-full mb-5 group">
                <div class="relative z-0 w-full mb-5 group mt-10">
                        <label for="tanggal_visit" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Visit Date</label>
                        <input type="datetime-local" name="tanggal_visit" id="tanggal_visit" value="{{ \Carbon\Carbon::parse($visits->tanggal_visit)->format('Y-m-d\TH:i')  }}" required class="block py-2.5 px-0 w-full text-sm text-gray-900 bg-transparent border-0 border-b-2 border-gray-600 appearance-none dark:text-white dark:border-gray-600 dark:focus:border-blue-500 focus:outline-none focus:ring-0 focus:border-blue-600 peer">
                </div>
                </div>
            </div>

            <div>
                <label for="company" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Status</label>
                <select id="status" name="status" class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500"
                            {{-- onchange="if(['Done'].includes(this.value)) document.getElementById('visitForm').submit();" --}}
                            >
                    @if ($isLocked)
                        <option value="{{ $visits->status }}" selected>
                            {{ $visits->status }}
                        </option>
                    @else
                        <option value="Open" @selected(old('status', $visits->status) === 'Open')>Open</option>
                        <option value="InProgress" @selected(old('status', $visits->status) === 'InProgress')>InProgress</option>
                        @hasanyrole('superadmin|admin1')
                            <option value="Reschedule" @selected(old('status', $visits->status) === 'Reschedule')>Reschedule</option>
                            <option value="Cancelled" @selected(old('status', $visits->status) === 'Cancelled')>Cancelled</option>
                        @endhasanyrole
                    @endif
                    
                </select>
            </div>  

            <div class="mb-5 mt-5">
                
                <label for="description" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Description</label>
                <textarea 
                name="description" id="description"
                cols="30" rows="5" 
                    class="w-full text-gray-900 bg-gray-300 rounded-lg border border-gray-300 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500" placeholder="Write your thoughts here..."
                
                > {{ old('description', $visits->description ) }}</textarea>

                <div class="mb-4 mt-5">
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
            </div>
            @if (!$isLocked)

                <div class="flex flex-col sm:flex-row gap-3 mt-5">

                    {{-- Save Changes --}}
                    <button
                        type="submit"
                        name="action"
                        value="save"
                        class="text-white bg-blue-700 hover:bg-blue-800
                            focus:ring-4 focus:ring-blue-300
                            font-medium rounded-lg text-sm
                            px-5 py-2.5"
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
                            class="text-white bg-green-600 hover:bg-green-700
                                focus:ring-4 focus:ring-green-300
                                font-medium rounded-lg text-sm
                                px-5 py-2.5"
                        >
                            {{ $isRejected ? 'Resubmit Completion' : 'Submit Completion' }}
                        </button>

                    @endif

                </div>

            @endif
        </fieldset>
    </form>

    @if (isset($visits) && $visits->images->count())
    <div class="grid grid-cols-3 gap-4 max-w-md mx-auto mt-10">
        @foreach ($visits->images as $media)
            <div class="relative">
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
                    <form action="{{ route('visits.images.destroy', $media->id) }}" method="POST" class="absolute top-1 right-1">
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

                <div class="relative bg-white rounded-lg shadow
                            dark:bg-gray-700">

                    {{-- Header --}}
                    <div class="flex items-center justify-between
                                p-4 border-b rounded-t
                                dark:border-gray-600">

                        <h3 class="text-lg font-semibold
                                text-gray-900 dark:text-white">
                            Submit Completion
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

                    {{-- Body --}}
                    <div class="p-4 md:p-5 space-y-4">

                        <p class="text-sm text-gray-600
                                dark:text-gray-300">
                            Are you sure you want to submit
                            this visit for completion approval?
                        </p>

                        <div class="p-3 rounded-lg bg-yellow-50
                                    text-yellow-800 text-sm
                                    dark:bg-gray-800
                                    dark:text-yellow-300">

                            All changes and uploaded documentation
                            will be saved automatically.

                            <div class="mt-2">
                                The visit and any linked ticket
                                will be changed to Pending.
                            </div>

                        </div>

                        {{-- Completion Notes --}}
                        <div>
                            <label
                                for="completion_notes"
                                class="block mb-2 text-sm font-medium
                                    text-gray-900 dark:text-white"
                            >
                                Completion Notes (Optional)
                            </label>

                            <textarea
                                id="completion_notes"
                                name="completion_notes"
                                form="visitForm"
                                rows="4"
                                maxlength="5000"
                                class="block w-full p-2.5 text-sm
                                    text-gray-900 bg-gray-50
                                    rounded-lg border border-gray-300
                                    dark:bg-gray-600 dark:text-white"
                                placeholder="Describe the completed work..."
                            >{{ old('completion_notes') }}</textarea>

                        </div>

                    </div>

                    {{-- Footer --}}
                    <div class="flex justify-end gap-3 p-4
                                border-t dark:border-gray-600">

                        <button
                            type="button"
                            data-modal-hide="submitCompletionModal"
                            class="px-4 py-2 text-sm font-medium
                                text-gray-900 bg-white
                                border border-gray-300 rounded-lg
                                dark:bg-gray-800 dark:text-white"
                        >
                            Cancel
                        </button>

                        <button
                            type="submit"
                            form="visitForm"
                            name="action"
                            value="submit_completion"
                            class="px-4 py-2 text-sm font-medium
                                text-white bg-green-600
                                rounded-lg hover:bg-green-700"
                        >
                            Confirm Submit
                        </button>

                    </div>

                </div>

            </div>

        </div>

    @endif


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

        const completionButton =
            document.getElementById('submitCompletionButton');

        if (!statusInput || !completionButton) return;

        function toggleCompletionButton() {

            const allowed =
                statusInput.value === 'InProgress';

            completionButton.disabled = !allowed;

            completionButton.classList.toggle(
                'opacity-50',
                !allowed
            );

            completionButton.classList.toggle(
                'cursor-not-allowed',
                !allowed
            );
        }

        statusInput.addEventListener(
            'change',
            toggleCompletionButton
        );

        toggleCompletionButton();

    });

</script>
</x-app-layout>

