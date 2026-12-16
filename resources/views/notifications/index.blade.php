<x-app-layout>

    
    <div class="py-8">
        <h2 class="font-semibold text-xl text-gray-800
                   dark:text-gray-200 leading-tight">
    
            Notifications
    
        </h2>

        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- Success Message --}}
            @if (session('success'))

                <div class="p-4 mb-4 text-sm rounded-lg
                            bg-green-50 text-green-800
                            dark:bg-gray-800 dark:text-green-400">

                    {{ session('success') }}

                </div>

            @endif

            {{-- Warning Message --}}
            @if (session('warning'))

                <div class="p-4 mb-4 text-sm rounded-lg
                            bg-yellow-50 text-yellow-800
                            dark:bg-gray-800 dark:text-yellow-300">

                    {{ session('warning') }}

                </div>

            @endif


            {{-- Summary Cards --}}
            <div class="grid grid-cols-3 gap-3 mb-6">

                @foreach ([
                    'all' => 'All',
                    'unread' => 'Unread',
                    'read' => 'Read',
                ] as $key => $label)

                    <a
                        href="{{ route('notifications.index', [
                            'filter' => $key
                        ]) }}"
                        class="block p-4 rounded-lg
                               bg-white dark:bg-gray-800
                               border
                               {{ $filter === $key
                                    ? 'border-blue-500'
                                    : 'border-gray-200 dark:border-gray-700' }}
                               hover:shadow-md"
                    >

                        <p class="text-sm text-gray-500
                                  dark:text-gray-400">

                            {{ $label }}

                        </p>

                        <p class="mt-2 text-2xl font-bold
                                  {{ $key === 'unread'
                                    ? 'text-blue-600 dark:text-blue-400'
                                    : 'text-gray-900 dark:text-white' }}">

                            {{ $summary[$key] }}

                        </p>

                    </a>

                @endforeach

            </div>


            {{-- Notification Card --}}
            <div class="bg-white dark:bg-gray-800
                        rounded-lg shadow-sm overflow-hidden
                        border border-gray-200
                        dark:border-gray-700">

                {{-- Header --}}
                <div class="flex flex-wrap items-center
                            justify-between gap-3 p-4
                            border-b dark:border-gray-700">

                    <h3 class="text-lg font-semibold
                               text-gray-900 dark:text-white">

                        Notification History

                    </h3>

                    @if ($summary['unread'] > 0)

                        <form
                            action="{{ route('notifications.read-all') }}"
                            method="POST"
                        >
                            @csrf

                            <button
                                type="submit"
                                class="px-4 py-2 text-sm font-medium
                                       rounded-lg text-blue-600
                                       border border-blue-600
                                       hover:bg-blue-50
                                       dark:text-blue-400
                                       dark:hover:bg-gray-700"
                            >
                                Mark All as Read
                            </button>

                        </form>

                    @endif

                </div>


                {{-- Filter Tabs --}}
                <div class="flex gap-5 px-4
                            border-b dark:border-gray-700">

                    @foreach ([
                        'all' => 'All',
                        'unread' => 'Unread',
                        'read' => 'Read',
                    ] as $key => $label)

                        <a
                            href="{{ route('notifications.index', [
                                'filter' => $key
                            ]) }}"
                            class="py-3 text-sm font-medium
                                   border-b-2
                                   {{ $filter === $key
                                        ? 'border-blue-600 text-blue-600 dark:text-blue-400'
                                        : 'border-transparent text-gray-500 dark:text-gray-400' }}"
                        >

                            {{ $label }}

                        </a>

                    @endforeach

                </div>


                {{-- Notifications --}}
                <div class="divide-y divide-gray-100
                            dark:divide-gray-700">

                    @forelse ($notifications as $notification)

                        @include('notifications.item', [
                            'notification' => $notification
                        ])

                    @empty

                        <div class="py-12 px-4 text-center">

                            <p class="font-medium
                                      text-gray-700 dark:text-gray-300">

                                No notifications found.

                            </p>

                            <p class="mt-2 text-sm
                                      text-gray-500 dark:text-gray-400">

                                You're all caught up.

                            </p>

                        </div>

                    @endforelse

                </div>


                {{-- Pagination --}}
                @if ($notifications->hasPages())

                    <div class="p-4 border-t
                                dark:border-gray-700">

                        {{ $notifications->links() }}

                    </div>

                @endif

            </div>

        </div>

    </div>

</x-app-layout>