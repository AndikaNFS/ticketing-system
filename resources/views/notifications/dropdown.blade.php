@auth

    @php
        $notificationUser = auth()->user();

        // Jumlah seluruh notifikasi yang belum dibaca
        $unreadCount = $notificationUser
            ->unreadNotifications()
            ->count();

        // Ambil 5 notifikasi terbaru
        $latestNotifications = $notificationUser
            ->notifications()
            ->latest('created_at')
            ->limit(5)
            ->get();
    @endphp

    {{-- Notification Bell --}}
    <button
        type="button"
        id="notificationDropdownButton"
        data-dropdown-toggle="notificationDropdown"
        data-dropdown-placement="bottom-end"
        aria-label="Notifications"
        class="relative inline-flex items-center
               justify-center p-2 rounded-lg
               text-gray-200 hover:bg-gray-700
               focus:outline-none focus:ring-2
               focus:ring-gray-400"
    >

        {{-- Bell Icon --}}
        <svg
            class="w-6 h-6"
            fill="none"
            stroke="currentColor"
            viewBox="0 0 24 24"
            aria-hidden="true"
        >
            <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M15 17h5l-1.405-1.405A2.032
                   2.032 0 0118 14.158V11a6 6
                   0 00-4-5.659V5a2 2 0 10-4
                   0v.341C7.67 6.165 6 8.388
                   6 11v3.159c0 .538-.214
                   1.055-.595 1.436L4 17h5m6
                   0v1a3 3 0 11-6 0v-1m6
                   0H9"
            />
        </svg>

        {{-- Unread Counter --}}
        <span
            id="notificationUnreadBadge"
            class="absolute -top-1 -right-1
                    inline-flex items-center
                    justify-center min-w-5 h-5 px-1
                    text-xs font-bold text-white
                    bg-red-600 rounded-full
                    border border-gray-800
                    {{ $unreadCount === 0 ? 'hidden' : '' }}"
        >
            {{ $unreadCount > 99 ? '99+' : $unreadCount }}
        </span>

    </button>


    {{-- Notification Dropdown --}}
    <div
        id="notificationDropdown"
        data-latest-url="{{ route('notifications.latest') }}"
        class="z-50 hidden w-96
               max-w-[calc(100vw-2rem)]
               bg-white rounded-lg shadow-lg
               border border-gray-200
               dark:bg-gray-800
               dark:border-gray-700"
    >

        {{-- Header --}}
        <div class="px-4 py-3 border-b border-gray-200 dark:border-gray-700">
            <div id="notificationDropdownContent" class="">
                @include('notifications.dropdown-content', [
                    'unreadCount' => $unreadCount,
                    'latestNotifications' => $latestNotifications,
                ])
            </div>

        </div>


        {{-- Notification List --}}
        {{-- AJAX Status Message --}}
        <div id="notificationList"
            class="max-h-96 overflow-y-auto divide-y divide-gray-100 dark:divide-gray-700">
            <div id="notificationStatusMessage" role="status" 
                class="hidden px-4 py-2 text-xs text-yellow-800 bg-yellow-50 dark:bg-gray-700 dark:text-yellow-300"></div>
        </div>


        {{-- Footer --}}
        <div class="px-4 py-3 text-center
                    border-t border-gray-200
                    dark:border-gray-700">

            <a href="{{ route('notifications.index') }}"
                class="text-sm font-medium
                    text-blue-600 hover:underline
                    dark:text-blue-400">

                View All Notifications

            </a>

        </div>

    </div>

    @once
        @include('notifications.script')   
    @endonce
@endauth