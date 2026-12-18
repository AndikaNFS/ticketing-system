<div class="flex gap-6 mb-6 overflow-x-auto
            border-b border-gray-200
            dark:border-gray-700">

    @foreach ([
        [
            'route' => 'completion-approvals.index',
            'label' => 'Approval Requests',
        ],
        [
            'route' => 'completion-approvals.ready',
            'label' => 'Ready for Completion',
        ],
    ] as $tab)

        <a href="{{ route($tab['route']) }}"
           class="py-3 text-sm font-medium
                  whitespace-nowrap border-b-2
                  {{ request()->routeIs($tab['route'])
                      ? 'border-blue-600 text-blue-600 dark:text-blue-400'
                      : 'border-transparent text-gray-500 dark:text-gray-400' }}">

            {{ $tab['label'] }}

        </a>

    @endforeach

</div>