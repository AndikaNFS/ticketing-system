<x-app-layout>
    <main class="mx-auto my-5 max-w-5xl rounded-xl bg-white p-4 text-gray-900 shadow md:p-6">
        @include('admin.schedules._heading', ['title' => 'Edit jadwal'])
        @if ($errors->any())
            <div role="alert" class="mb-3 rounded-lg bg-red-50 p-3 text-red-800">
                Jadwal belum disimpan. Periksa isian di bawah.
                @foreach (['schedule', 'bulan'] as $field)
                    @error($field)
                        <p>{{ $message }}</p>
                    @enderror
                @endforeach
            </div>
        @endif
        <form method="POST" action="{{ url('/schedules/'.$employee->id.'/store') }}?start_date={{ $start->toDateString() }}">
            @csrf
            <input type="hidden" name="bulan" value="{{ $bulan }}">
            @foreach ($dates as $date)
                @php
                    $day = $date->toDateString();
                    $record = $existing->get($day);
                    $currentStatus = old("schedule.$day.status", $record->status ?? 'Work');
                @endphp
                <section class="grid items-start gap-3 border-t py-4 text-sm md:grid-cols-4">
                    <h2 class="font-semibold">{{ $date->translatedFormat('l') }}<span class="block font-normal text-gray-600">{{ $date->format('d M Y') }}</span></h2>
                    <label>Status
                        <select name="schedule[{{ $day }}][status]" required class="mt-1 w-full rounded-lg border-gray-300 text-sm">
                            @foreach (\App\Models\Schedule::STATUSES as $option)
                                <option value="{{ $option }}" @selected($currentStatus === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                    </label>
                    @include('admin.schedules._shift-duty', ['day' => $day, 'record' => $record])
                    <label>Remarks
                        <input type="text" name="schedule[{{ $day }}][remarks]" maxlength="255"
                               value="{{ old('schedule.'.$day.'.remarks', $record->remarks ?? '') }}"
                               class="mt-1 w-full rounded-lg border-gray-300 text-sm">
                    </label>
                </section>
            @endforeach
            <div class="flex items-center justify-end gap-4 border-t pt-4">
                <a href="{{ route('schedules.index', ['bulan' => $bulan]) }}">Batal</a>
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Simpan jadwal</button>
            </div>
        </form>
    </main>
</x-app-layout>
