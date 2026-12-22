<span class="whitespace-nowrap font-medium">{{ \App\Support\ScheduleLabel::status($record) }}</span>
@php
    $dutyLabel = \App\Support\ScheduleLabel::duty($record);
@endphp
@if ($dutyLabel)
    <div class="mx-auto min-w-[9rem] mt-1 max-w-[13rem] rounded-md bg-blue-100 px-2 py-1 text-xs text-blue-900 whitespace-normal break-words dark:bg-blue-900 dark:text-blue-100">
        {{-- <strong class="block">Piket IT Support</strong> --}}
        {{ $dutyLabel }}
    </div>
@endif
