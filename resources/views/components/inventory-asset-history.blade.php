@php
    $formatDate = static fn ($value) => $value
        ? \Illuminate\Support\Carbon::parse($value)->format('d M Y H:i')
        : '—';
@endphp
<section id="transfer-history" class="scroll-mt-24 bg-white dark:bg-gray-800 rounded-lg shadow-sm text-gray-900 dark:text-white">
    <h3 class="px-6 py-4 text-lg font-semibold">Transfer History ({{ $transfers->total() }})</h3>
    <ol class="text-sm">
        @forelse ($transfers as $transfer)
            <li class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                <div class="flex flex-col gap-2 sm:flex-row sm:justify-between">
                    <p class="font-semibold break-words">
                        {{ $transfer->fromOutlet?->name ?? '—' }}
                        <span class="mx-1 text-blue-600 dark:text-blue-400">→</span>
                        {{ $transfer->toOutlet?->name ?? '—' }}
                    </p>
                    <p class="whitespace-nowrap text-gray-500 dark:text-gray-400">{{ $formatDate($transfer->transfer_date) }}</p>
                </div>
                <p class="mt-1 text-gray-600 dark:text-gray-300">{{ ucfirst($transfer->status ?? '—') }}</p>
                @if ($transfer->assignment_captured)
                    <dl class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3 rounded-lg bg-gray-50 dark:bg-gray-700 p-3">
                        <div>
                            <dt class="text-xs text-gray-600 dark:text-gray-300">Placement at source site</dt>
                            <dd class="mt-1 font-medium break-words">{{ $transfer->from_placement ?? '—' }}</dd>
                        </div>
                        {{-- <div>
                            <dt class="text-xs text-gray-600 dark:text-gray-300">Previous user</dt>
                            <dd class="mt-1 font-medium break-words">{{ $transfer->from_user_name ?? '—' }}</dd>
                        </div> --}}
                    </dl>
                @else
                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Previous assignment not recorded.</p>
                @endif
                @if (filled($transfer->description))
                    <p class="mt-2 whitespace-pre-line break-words">{{ $transfer->description }}</p>
                @endif
            </li>
        @empty
            <li class="px-6 pb-5 text-gray-500 dark:text-gray-400">No transfers recorded for this asset.</li>
        @endforelse
    </ol>
    @if ($transfers->hasPages())
        <div class="px-6 pb-4">{{ $transfers->links() }}</div>
    @endif
</section>

<section id="repair-history" class="scroll-mt-24 bg-white dark:bg-gray-800 rounded-lg shadow-sm text-gray-900 dark:text-white">
    <h3 class="px-6 py-4 text-lg font-semibold">Repair History ({{ $repairs->total() }})</h3>
    <ol class="text-sm">
        @forelse ($repairs as $repair)
            <li class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="font-semibold">{{ $repair->outlet?->name ?? '—' }}</p>
                    @if ($repair->status === 'Completed')
                        <span class="rounded-full px-3 py-1 text-xs bg-green-100 text-green-800">Completed</span>
                    @elseif ($repair->status === 'Repair')
                        <span class="rounded-full px-3 py-1 text-xs bg-yellow-100 text-yellow-800">In Progress</span>
                    @else
                        <span>{{ $repair->status ?? '—' }}</span>
                    @endif
                </div>
                <dl class="grid grid-cols-1 sm:grid-cols-3 mt-3 gap-3">
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Start Date</dt>
                        <dd>{{ $formatDate($repair->repair_date) }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Completion Date</dt>
                        <dd>{{ $formatDate($repair->completed_at) }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Technician / Vendor</dt>
                        <dd class="break-words">{{ $repair->technician ?? '—' }}</dd>
                    </div>
                </dl>
                @if (filled($repair->description))
                    <p class="mt-3 whitespace-pre-line break-words">{{ $repair->description }}</p>
                @endif
            </li>
        @empty
            <li class="px-6 pb-5 text-gray-500 dark:text-gray-400">No repairs recorded for this asset.</li>
        @endforelse
    </ol>
    @if ($repairs->hasPages())
        <div class="px-6 pb-4">{{ $repairs->links() }}</div>
    @endif
</section>
