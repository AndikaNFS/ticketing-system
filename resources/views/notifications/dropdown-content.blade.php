{{-- Header --}}
<div class="px-4 py-3 border-b
            border-gray-200 dark:border-gray-700">

    <div class="flex items-center justify-between gap-2">

        <h3 class="text-base font-semibold
                   text-gray-900 dark:text-white">

            Notifications

        </h3>

        @if ($unreadCount > 0)

            <form
                action="{{ route('notifications.read-all') }}"
                method="POST"
                data-notification-read-all
            >
                @csrf

                <button
                    type="submit"
                    class="text-xs font-medium
                           text-blue-600 hover:underline
                           dark:text-blue-400
                           disabled:opacity-50"
                >
                    Mark all as read
                </button>

            </form>

        @endif

    </div>

    <p class="mt-1 text-xs text-gray-500
              dark:text-gray-400">

        {{ $unreadCount }} Unread Notifications

    </p>

</div>


{{-- Notification List --}}
<div
    id="notificationList"
    class="max-h-96 overflow-y-auto
           divide-y divide-gray-100
           dark:divide-gray-700"
>

    @forelse ($latestNotifications as $notification)

        @include('notifications.item', [
            'notification' => $notification
        ])

    @empty

        <div class="flex flex-col items-center
                    justify-center px-4 py-10">

            <svg
                class="w-10 h-10 mb-3 text-gray-400"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M18 8a6 6 0 00-12 0
                       c0 7-3 7-3 9h18
                       c0-2-3-2-3-9
                       M10 21h4"
                />
            </svg>

            <p class="text-sm font-medium
                      text-gray-700 dark:text-gray-300">

                No notifications

            </p>

            <p class="mt-1 text-xs
                      text-gray-500 dark:text-gray-400">

                You're all caught up.

            </p>

        </div>

    @endforelse

</div>