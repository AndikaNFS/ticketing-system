@php
    $data = $notification->data;

    $notificationStatus = $data['status'] ?? '';

    $isUnread = is_null($notification->read_at);

    $iconClass = match ($notificationStatus) {
        'Pending' => 'bg-purple-100 text-purple-600 dark:bg-purple-900 dark:text-purple-300',
        'Approved' => 'bg-green-100 text-green-600 dark:bg-green-900 dark:text-green-300',
        'Rejected' => 'bg-red-100 text-red-600 dark:bg-red-900 dark:text-red-300',
        default => 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300',
    };
@endphp

<form
    action="{{ route('notifications.open', $notification->id) }}"
    method="POST"
    class="w-full"
>
    @csrf

    <button
        type="submit"
        class="flex items-start gap-3 px-4 py-4
               w-full text-left transition
               hover:bg-gray-100
               dark:hover:bg-gray-600
               {{ $isUnread
                    ? 'bg-blue-50 dark:bg-gray-700'
                    : 'bg-white dark:bg-gray-800' }}"
    >

        {{-- Notification Icon --}}
        <span class="flex-shrink-0 flex items-center
                     justify-center w-10 h-10
                     rounded-full {{ $iconClass }}">

            <svg
                class="w-5 h-5"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
            >

                @if ($notificationStatus === 'Approved')

                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M5 13l4 4L19 7"
                    />

                @elseif ($notificationStatus === 'Rejected')

                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M6 18L18 6M6 6l12 12"
                    />

                @else

                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M12 8v4l3 3m6-3a9 9
                           0 11-18 0 9 9 0 0118 0z"
                    />

                @endif

            </svg>

        </span>


        {{-- Notification Content --}}
        <span class="flex-1 min-w-0">

            {{-- Title --}}
            <span class="block text-sm
                         {{ $isUnread
                            ? 'font-semibold'
                            : 'font-medium' }}
                         text-gray-900 dark:text-white">

                {{ $data['title'] ?? 'Notification' }}

            </span>

            {{-- Message --}}
            <span class="block mt-1 text-sm
                         text-gray-600 dark:text-gray-300
                         break-words">

                {{ $data['message'] ?? '-' }}

            </span>

            @php
                $notificationData = $notification->data;
            @endphp

            <div class="flex flex-wrap gap-1.5 mt-2">

                {{-- Approval Type --}}
                @if (!empty($notificationData['approval_type']))

                    <span class="px-2 py-0.5 rounded text-xs
                                font-medium bg-indigo-100
                                text-indigo-800 dark:bg-indigo-900
                                dark:text-indigo-300">

                        {{ $notificationData['approval_type'] }}

                    </span>

                @endif


                {{-- Visit Status --}}
                @if (!empty($notificationData['visit_status']))

                    <span class="px-2 py-0.5 rounded text-xs
                                font-medium bg-blue-100
                                text-blue-800 dark:bg-blue-900
                                dark:text-blue-300">

                        Visit: {{ $notificationData['visit_status'] }}

                    </span>

                @endif


                {{-- Ticket Status --}}
                @if (!empty($notificationData['ticket_status']))

                    @php
                        $ticketStatusClass = match ($notificationData['ticket_status']) {
                            'Done' => 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300',
                            'InProgress' => 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-300',
                            'Pending' => 'bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-300',
                            'Cancel' => 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-300',
                            default => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
                        };
                    @endphp

                    <span class="px-2 py-0.5 rounded text-xs
                                font-medium {{ $ticketStatusClass }}">

                        Ticket: {{ $notificationData['ticket_status'] }}

                    </span>

                @endif

            </div>


            {{-- Outlet --}}
            @if (!empty($data['outlet']))

                <span class="block mt-1 text-xs
                             text-gray-500 dark:text-gray-400">

                    {{ $data['outlet'] }}

                </span>

            @endif


            {{-- Rejection Reason --}}
            @if (
                $notificationStatus === 'Rejected'
                && !empty($data['rejection_reason'])
            )

                <span class="block mt-2 p-2 rounded-md
                             bg-red-50 text-red-700
                             dark:bg-gray-800
                             dark:text-red-400 text-xs">

                    <span class="block font-semibold">
                        Rejection Reason
                    </span>

                    <span class="block mt-1
                                 whitespace-pre-line break-words">

                        {{ $data['rejection_reason'] }}

                    </span>

                </span>

            @endif


            {{-- Notification Time --}}
            <span class="block mt-2 text-xs font-medium
                         text-blue-600 dark:text-blue-400"
                  title="{{ $notification->created_at->format('d M Y H:i:s') }}">

                {{ $notification->created_at->diffForHumans() }}

            </span>

        </span>


        {{-- Unread Indicator --}}
        @if ($isUnread)

            <span class="flex-shrink-0 w-2 h-2 mt-2
                         bg-blue-600 rounded-full">
            </span>

        @endif

    </button>

</form>