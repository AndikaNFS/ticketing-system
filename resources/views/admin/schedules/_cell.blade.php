@php
    $color = match ($record->status ?? null) {
        'Work' => 'bg-green-100 text-green-700',
        'Off' => 'bg-red-200 text-red-700',
        'Izin' => 'bg-blue-200 text-blue-700',
        'Sakit' => 'bg-purple-200 text-purple-700',
        'Cuti' => 'bg-orange-200 text-orange-700',
        'Libur Nasional' => 'bg-yellow-200 text-yellow-800',
        default => 'bg-gray-50 text-gray-500',
    };
@endphp
<td class="border px-2 py-2 text-center {{ $color }}">
    @include('admin.schedules._day-label', ['record' => $record])
</td>
