@php
    $modalId = 'finalCompletionModal-' . $ticket->id;

    $hasOldInput =
        (string) old('finalization_ticket_id')
        === (string) $ticket->id;
@endphp

<div
    id="{{ $modalId }}"
    tabindex="-1"
    aria-hidden="true"
    class="hidden overflow-y-auto overflow-x-hidden
           fixed top-0 right-0 left-0 z-50
           justify-center items-center w-full
           md:inset-0 h-[calc(100%-1rem)] max-h-full"
>

    <div class="relative p-4 w-full max-w-lg">

        <div class="relative bg-white rounded-lg
                    shadow dark:bg-gray-700">

            {{-- Header --}}
            <div class="flex items-center justify-between
                        p-5 border-b dark:border-gray-600">

                <h3 class="text-lg font-semibold
                           text-gray-900 dark:text-white">

                    Submit Final Completion

                </h3>

                <button
                    type="button"
                    data-modal-hide="{{ $modalId }}"
                    class="text-gray-400 hover:text-gray-900
                           dark:hover:text-white text-2xl"
                >
                    &times;
                </button>

            </div>


            {{-- Form --}}
            <form
                method="POST"
                action="{{ route('tickets.submit-final-completion', $ticket->id) }}"
            >

                @csrf

                <input
                    type="hidden"
                    name="finalization_ticket_id"
                    value="{{ $ticket->id }}"
                >

                <div class="p-5 space-y-5">

                    {{-- Ticket Information --}}
                    <div class="p-4 rounded-lg
                                bg-gray-50 dark:bg-gray-800">

                        <p class="text-xs text-gray-500
                                  dark:text-gray-400">

                            Ticketing

                        </p>

                        <p class="font-semibold
                                  text-gray-900 dark:text-white">

                            {{ $ticket->ticketing }}

                        </p>

                        <p class="mt-2 text-sm text-gray-600
                                  dark:text-gray-300">

                            {{ $ticket->problem }}

                        </p>

                    </div>


                    {{-- Information --}}
                    <div class="p-4 rounded-lg text-sm
                                bg-blue-50 text-blue-800
                                dark:bg-blue-900/30
                                dark:text-blue-300">

                        All required visits have been completed.

                        This request will finalize the linked
                        ticket without changing existing visits.

                    </div>


                    {{-- Start Date --}}
                    <div>

                        <label class="block mb-2 text-sm font-medium
                                      text-gray-900 dark:text-white">

                            Start Date

                        </label>

                        <p class="text-sm text-gray-600
                                  dark:text-gray-300">

                            {{ $ticket->start_date?->format('d M Y H:i') ?? '-' }}

                        </p>

                    </div>


                    {{-- Actual Completion Date --}}
                    <div>

                        <label
                            for="work_completed_at_{{ $ticket->id }}"
                            class="block mb-2 text-sm font-medium
                                   text-gray-900 dark:text-white"
                        >

                            Work Completed At
                            <span class="text-red-500">*</span>

                        </label>

                        <input
                            type="datetime-local"
                            name="work_completed_at"
                            id="work_completed_at_{{ $ticket->id }}"
                            value="{{ $hasOldInput ? old('work_completed_at') : '' }}"
                            min="{{ $ticket->start_date?->format('Y-m-d\TH:i') }}"
                            max="{{ now()->format('Y-m-d\TH:i') }}"
                            required
                            class="w-full p-2.5 text-sm border
                                   border-gray-300 rounded-lg
                                   bg-gray-50 text-gray-900
                                   dark:bg-gray-600
                                   dark:border-gray-500
                                   dark:text-white"
                        >

                        <p class="mt-1 text-xs text-gray-500
                                  dark:text-gray-400">

                            Enter the actual date and time
                            when the work was completed.

                        </p>

                    </div>


                    {{-- Completion Notes --}}
                    <div>

                        <label class="block mb-2 text-sm font-medium
                                      text-gray-900 dark:text-white">

                            Completion Notes

                        </label>

                        <textarea
                            name="completion_notes"
                            rows="4"
                            maxlength="5000"
                            placeholder="Describe the final result of the work..."
                            class="w-full p-2.5 text-sm
                                   rounded-lg border border-gray-300
                                   bg-gray-50 text-gray-900
                                   dark:bg-gray-600
                                   dark:border-gray-500
                                   dark:text-white"
                        >{{ $hasOldInput ? old('completion_notes') : '' }}</textarea>

                    </div>


                    {{-- Confirmation Information --}}
                    <div class="p-3 text-sm rounded-lg
                                bg-yellow-50 text-yellow-800
                                dark:bg-gray-800
                                dark:text-yellow-300">

                        Ticket status will become Pending
                        until the request is approved.

                    </div>

                </div>


                {{-- Footer --}}
                <div class="flex justify-end gap-3 p-4
                            border-t dark:border-gray-600">

                    <button
                        type="button"
                        data-modal-hide="{{ $modalId }}"
                        class="px-4 py-2.5 text-sm font-medium
                               rounded-lg border border-gray-300
                               dark:border-gray-500 dark:text-white"
                    >
                        Cancel
                    </button>

                    <button
                        type="submit"
                        class="px-4 py-2.5 text-sm font-medium
                               rounded-lg text-white bg-blue-600
                               hover:bg-blue-700"
                    >
                        Submit Final Completion
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>