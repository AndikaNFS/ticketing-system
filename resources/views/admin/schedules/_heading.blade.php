<a class="text-sm text-blue-700 hover:underline" href="{{ route('schedules.index', ['bulan' => $bulan]) }}">← Kembali ke jadwal</a>
<h1 class="mt-4 text-xl font-bold">{{ $title }} · {{ $employee->name }}</h1>
<p class="mb-5 text-sm text-gray-600">{{ $start->format('d M Y') }} – {{ $end->format('d M Y') }}</p>
@include('admin.schedules._legend')
