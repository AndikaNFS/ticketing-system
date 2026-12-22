<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        body { font: 9px "DejaVu Sans", sans-serif; color: #172535; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; margin-bottom: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 4px; word-wrap: break-word; text-align: center; }
        th { background: #e2e8f0; }
        tr { page-break-inside: avoid; }
        h2 { page-break-after: avoid; }
    </style>
</head>
<body>
    <h1>Jadwal IT Support · {{ $bulan }}</h1>
    <p>P = Pagi &nbsp; M = Middle &nbsp; S = Sore</p>
    @foreach ($schedules as $week)
        <h2>Minggu ke-{{ $loop->iteration }} ({{ $week['start'] }} – {{ $week['end'] }})</h2>
        <table>
            <thead>
                <tr>
                    <th>Nama</th><th>Posisi</th>
                    @foreach ($week['dates'] as $date)
                        <th>{{ substr($date, 8, 2) }}</th>
                    @endforeach
                    <th style="width:4%">WD</th><th style="width:4%">OFF</th><th>Remarks</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($week['employees'] as $row)
                    <tr>
                        <td>{{ $row['name'] }}</td><td>{{ $row['position'] }}</td>
                        @foreach ($row['days'] as $day)
                            <td>{{ $day }}</td>
                        @endforeach
                        <td>{{ $row['total_work'] }}</td><td>{{ $row['total_off'] }}</td><td>{{ $row['remarks'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endforeach
</body>
</html>
