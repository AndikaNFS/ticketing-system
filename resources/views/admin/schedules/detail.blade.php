<x-app-layout>
    <main class="mx-auto my-5 max-w-3xl rounded-xl bg-white p-5 text-gray-900 shadow">
        @include('admin.schedules._heading', ['title' => 'Detail jadwal'])
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="border p-3">Tanggal</th>
                        <th class="border p-3 text-center">Status dan piket</th>
                        <th class="border p-3">Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($dates as $date)
                        @php
                            $record = $existing->get($date->toDateString());
                        @endphp
                        <tr>
                            <td class="border p-3">{{ $date->translatedFormat('l, d M Y') }}</td>
                            @include('admin.schedules._cell', ['record' => $record])
                            <td class="max-w-xs break-words border p-3">{{ $record->remarks ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </main>
</x-app-layout>
