<x-app-layout>
    <main class="mx-auto rounded-xl bg-white px-4 py-6 text-gray-900 dark:bg-gray-900 dark:text-gray-100">
        <h1 class="mb-4 text-2xl font-bold">Jadwal IT Support · {{ \Carbon\Carbon::parse($bulan.'-01')->locale('id')->translatedFormat('F Y') }}</h1>
        @if (session('Success'))
            <p role="status" class="mb-4 rounded-lg bg-green-100 p-3 text-green-800">{{ session('Success') }}</p>
        @endif
        @error('bulan')
            <p class="text-red-600">{{ $message }}</p>
        @enderror
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <form method="GET" action="{{ route('schedules.index') }}" class="flex flex-wrap items-center gap-2">
                <label for="bulan">Pilih bulan</label>
                <input id="bulan" type="month" name="bulan" required value="{{ $bulan }}" class="rounded-lg border-gray-300 text-gray-900">
                <button class="rounded-lg bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Tampilkan</button>
            </form>
            <div class="flex gap-2">
                <a href="{{ route('schedules.exports.pdf', ['bulan' => $bulan]) }}" class="rounded-lg bg-red-600 px-4 py-2 text-white">Export PDF</a>
                <a href="{{ route('schedules.exports.excel', ['bulan' => $bulan]) }}" class="rounded-lg bg-green-700 px-4 py-2 text-white">Export Excel</a>
            </div>
        </div>
        @include('admin.schedules._legend')
        @foreach ($weeks as $week)
            <section class="mb-8 overflow-hidden rounded-lg border bg-white text-gray-900 shadow-sm">
                <h2 class="bg-gray-100 px-4 py-3 text-lg font-semibold">📅 Minggu ke-{{ $loop->iteration }} ({{ $week['start']->format('d M') }} – {{ $week['end']->format('d M') }})</h2>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-center text-sm">
                        <thead class="bg-gray-200 text-gray-700">
                            <tr>
                                <th class="border px-3 py-2">Nama</th>
                                <th class="border px-3 py-2">Posisi</th>
                                @foreach ($week['dates'] as $date)
                                    <th class="border px-3 py-2">{{ $date->format('d') }}<br><span class="text-xs font-normal">{{ $date->translatedFormat('D') }}</span></th>
                                @endforeach
                                @foreach (['Total WD', 'Total OFF', 'Remarks', 'Aksi'] as $heading)
                                    <th class="whitespace-nowrap border px-3 py-2">{{ $heading }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($employees as $employee)
                                @php
                                    $rows = $employee->schedules->only($week['dates']->map(fn ($d) => $d->toDateString())->all());
                                    $params = ['id' => $employee->id, 'start_date' => $week['start']->toDateString(), 'bulan' => $bulan];
                                @endphp
                                <tr class="hover:bg-gray-50">
                                    <th scope="row" class="sticky left-0 border bg-white px-3 py-2 font-medium">{{ $employee->name }}</th>
                                    <td class="whitespace-nowrap border px-3">{{ $employee->position }}</td>
                                    @foreach ($week['dates'] as $date)
                                        @include('admin.schedules._cell', ['record' => $rows->get($date->toDateString())])
                                    @endforeach
                                    <td class="border px-2">{{ $rows->where('status', 'Work')->count() }}</td>
                                    <td class="border px-2">{{ $rows->where('status', 'Off')->count() }}</td>
                                    <td class="max-w-xs break-words border px-3 text-left">{{ $rows->pluck('remarks')->filter(fn ($v) => filled($v))->unique()->implode(', ') }}</td>
                                    <td class="whitespace-nowrap border px-3">
                                        <a href="{{ route('schedules.show.weekly', $params) }}" class="text-blue-600 hover:underline">Detail</a>
                                        @if ($canEdit)
                                            <a href="{{ route('schedules.edit.weekly', $params) }}" class="ml-2 text-blue-600 hover:underline">Edit</a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="13" class="p-5">Belum ada pegawai aktif.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach
    </main>
</x-app-layout>
