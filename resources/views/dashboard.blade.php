<x-dashboard-layout>
    @php
        $statusStyles = [
            'Open' => ['Open', 'text-blue-600 dark:text-blue-400'],
            'InProgress' => ['InProgress', 'text-amber-600 dark:text-amber-400'],
            'Pending' => ['Pending', 'text-purple-600 dark:text-purple-400'],
            'Done' => ['Done', 'text-green-600 dark:text-green-400'],
            'Cancel' => ['Cancel', 'text-gray-500 dark:text-gray-400'],
        ];
        $statusValues = collect($statusCounts ?? [])->map(fn ($value) => (int) $value);
        $statusLabels = array_keys($statusStyles);
        $statusSeries = array_map(fn ($status) => (int) $statusValues->get($status, 0), $statusLabels);
        $hasApproval = isset($approvalStats) && is_array($approvalStats);
        $tabs = ['overview' => 'Overview', 'pic' => 'PIC', 'outlet' => 'Outlet',
            'approval' => $hasApproval ? 'Approval & SLA' : 'SLA'];
        $filter = request('filter');
        $now = now(config('app.timezone'));
        $legacySla = $completionTime['lama'] ?? null;
        $legacySla = is_numeric($legacySla) ? (float) $legacySla : null;
        $formatMinutes = static function ($minutes) {
            if (!is_numeric($minutes) || $minutes < 0) return '–';
            $m = (int) round($minutes);
            $parts = [];
            if ($m >= 1440) $parts[] = intdiv($m, 1440).'d';
            if ($m % 1440 >= 60) $parts[] = intdiv($m % 1440, 60).'h';
            if ($m % 60) $parts[] = ($m % 60).'m';
            return implode(' ', $parts) ?: '0m';
        };
        $dashboardData = [
            'status' => ['labels' => $statusLabels, 'series' => $statusSeries],
            'pic' => ['labels' => collect($ticketsByPIC ?? [])->pluck('employee_name')->values(),
                'series' => collect($ticketsByPIC ?? [])->pluck('total')->map(fn ($v) => (int) $v)->values()],
            'outlet' => ['labels' => collect($ticketsByOutlet ?? [])->pluck('outlet_name')->values(),
                'series' => collect($ticketsByOutlet ?? [])->pluck('total')->map(fn ($v) => (int) $v)->values()],
            'monthly' => ['labels' => collect($monthlyTickets ?? [])->pluck('bulan')->values(),
                'series' => collect($monthlyTickets ?? [])->pluck('total')->map(fn ($v) => (int) $v)->values()],
            'sla' => $legacySla,
            'approval' => $hasApproval ? $approvalStats['types'] : null,
            'approvalStatus' => $hasApproval ? ['labels' => ['Pending', 'Approved', 'Rejected'],
                'series' => [$approvalStats['summary']['pending'], $approvalStats['summary']['approved'], $approvalStats['summary']['rejected']]] : null,
        ];
        $cardClass = 'min-w-0 rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100';
    @endphp
    <div class="min-h-full">
        @include('components.guest.navbar')
        <main id="ticketingDashboard" class="mx-auto max-w-7xl px-4 pb-10 pt-14 sm:px-6 lg:px-8">
            <header class="mb-6">
                <h1 class="text-3xl font-bold tracking-tight text-white">Dashboard Ticketing</h1>
                <p class="mt-2 text-sm text-gray-300">IT Support · Ticketing & Completion Approval</p>
            </header>
            <form method="GET" action="{{ route('dashboard') }}" class="mb-5 flex flex-wrap items-end gap-3">
                <div>
                    <label for="dashboardFilter" class="mb-1 block text-xs font-medium text-gray-300">Periode</label>
                    <select id="dashboardFilter" name="filter" onchange="this.form.submit()" class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-900 dark:border-gray-600 dark:bg-gray-800 dark:text-white">
                        <option value="" @selected(!$filter)>Semua</option>
                        <option value="week" @selected($filter === 'week')>Minggu</option>
                        <option value="month" @selected($filter === 'month')>Bulan</option>
                    </select>
                </div>
                @if ($filter === 'month')
                    <div><label for="dashboardMonth" class="mb-1 block text-xs text-gray-300">Bulan</label>
                        <input id="dashboardMonth" type="month" name="month" value="{{ request('month') ?: $now->format('Y-m') }}" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:bg-gray-800 dark:text-white"></div>
                @elseif ($filter === 'week')
                    <div><label for="dashboardWeek" class="mb-1 block text-xs text-gray-300">Minggu</label>
                        <input id="dashboardWeek" type="week" name="week" value="{{ request('week') ?: $now->format('o-\\WW') }}" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:bg-gray-800 dark:text-white"></div>
                @endif
                <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Filter</button>
                <a href="{{ route('dashboard') }}" class="rounded-lg px-3 py-2.5 text-sm text-gray-300 hover:text-white">Reset</a>
            </form>
            @if ($errors->any())
                <div role="alert" class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ $errors->first() }}</div>
            @endif
            <div role="tablist" aria-label="Dashboard" class="mb-6 flex gap-1 overflow-x-auto whitespace-nowrap border-b border-gray-600">
                @foreach ($tabs as $key => $label)
                    <button type="button" role="tab" id="tab-{{ $key }}" data-dashboard-tab="{{ $key }}" aria-controls="panel-{{ $key }}" aria-selected="{{ $key === 'overview' ? 'true' : 'false' }}" tabindex="{{ $key === 'overview' ? 0 : -1 }}" class="shrink-0 border-b-2 px-4 py-3 text-sm font-semibold transition-colors {{ $key === 'overview' ? 'border-blue-400 text-blue-400' : 'border-transparent text-gray-400 hover:text-white' }}">{{ $label }}</button>
                @endforeach
            </div>
            <p id="dashboardChartError" role="status" class="hidden mb-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">Grafik tidak dapat dimuat. Summary tetap tersedia.</p>

            {{-- OVERVIEW --}}
            <section id="panel-overview" data-dashboard-panel="overview" role="tabpanel" aria-labelledby="tab-overview" tabindex="0">
                <div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6">
                    <div class="{{ $cardClass }}"><p class="text-sm text-gray-500 dark:text-gray-400">Total Tickets</p><p class="mt-2 text-2xl font-bold tabular-nums">{{ $statusValues->sum() }}</p></div>
                    @foreach ($statusStyles as $key => [$label, $color])
                        <div class="{{ $cardClass }}"><p class="text-sm text-gray-500 dark:text-gray-400">{{ $label }}</p><p class="mt-2 text-2xl font-bold tabular-nums {{ $color }}">{{ $statusValues->get($key, 0) }}</p></div>
                    @endforeach
                </div>
                <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                    <div class="{{ $cardClass }}"><h2 class="mb-4 font-semibold">Status Tiket</h2><div class="relative h-80"><canvas id="statusChart" role="img" aria-label="Distribusi status tiket"></canvas></div></div>
                    <div class="{{ $cardClass }}"><h2 class="mb-4 font-semibold">Tiket Bulanan</h2><div class="relative h-80"><canvas id="monthlyChart" role="img" aria-label="Grafik tiket bulanan"></canvas></div></div>
                </div>
            </section>

            {{-- PIC --}}
            <section id="panel-pic" data-dashboard-panel="pic" role="tabpanel" aria-labelledby="tab-pic" tabindex="0" class="hidden">
                <div class="{{ $cardClass }}"><h2 class="font-semibold">Tiket per PIC</h2><p class="mb-4 mt-1 text-sm text-gray-500 dark:text-gray-400">Jumlah tiket berdasarkan PIC sesuai query dashboard lama.</p>
                    <div class="max-h-[640px] overflow-auto"><div id="picChartContainer" class="relative h-96"><canvas id="picChart" role="img" aria-label="Jumlah tiket per PIC"></canvas></div></div>
                </div>
            </section>

            {{-- OUTLET --}}
            <section id="panel-outlet" data-dashboard-panel="outlet" role="tabpanel" aria-labelledby="tab-outlet" tabindex="0" class="hidden">
                <div class="{{ $cardClass }}"><h2 class="font-semibold">Tiket per Outlet</h2><p class="mb-4 mt-1 text-sm text-gray-500 dark:text-gray-400">Jumlah tiket berdasarkan outlet. Scroll untuk melihat seluruh outlet.</p>
                    <div class="max-h-[640px] overflow-auto"><div id="outletChartContainer" class="relative h-96"><canvas id="outletChart" role="img" aria-label="Jumlah tiket per outlet"></canvas></div></div>
                </div>
            </section>

            {{-- APPROVAL & SLA --}}
            <section id="panel-approval" data-dashboard-panel="approval" role="tabpanel" aria-labelledby="tab-approval" tabindex="0" class="hidden">
                @if ($hasApproval)
                    <h2 class="mb-3 text-lg font-semibold text-white">Completion Approval</h2>
                    <p class="mb-4 text-sm text-gray-300">Berdasarkan tanggal pengajuan; resubmit dihitung sebagai pengajuan baru.</p>
                    @php
                        $metrics = [
                            ['Total Submissions', $approvalStats['summary']['total'], ''],
                            ['Pending', $approvalStats['summary']['pending'], 'text-purple-600 dark:text-purple-400'],
                            ['Approved', $approvalStats['summary']['approved'], 'text-green-600 dark:text-green-400'],
                            ['Rejected', $approvalStats['summary']['rejected'], 'text-red-600 dark:text-red-400'],
                            ['Approval Rate', $approvalStats['approval_rate'] === null ? '–' : $approvalStats['approval_rate'].'%', 'text-blue-600 dark:text-blue-400'],
                            ['Avg. Review Time', $formatMinutes($approvalStats['average_review_minutes']), ''],
                            ['Avg. Work Duration', $formatMinutes($approvalStats['average_work_minutes']), ''],
                        ];
                    @endphp
                    <div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
                        @foreach ($metrics as [$label, $value, $color])
                            <div class="{{ $cardClass }}"><p class="text-sm text-gray-500 dark:text-gray-400">{{ $label }}</p><p class="mt-2 break-words text-2xl font-bold tabular-nums {{ $color }}">{{ $value }}</p></div>
                        @endforeach
                    </div>
                    <div class="mb-6 grid grid-cols-1 gap-5 lg:grid-cols-2">
                        <div class="{{ $cardClass }}"><h3 class="mb-4 font-semibold">Approval Status</h3><div class="relative h-72"><canvas id="approvalStatusChart" role="img" aria-label="Status pengajuan approval"></canvas></div></div>
                        <div class="{{ $cardClass }}"><h3 class="mb-4 font-semibold">Completion Requests by Type</h3><div class="relative h-72"><canvas id="approvalTypeChart" role="img" aria-label="Jenis pengajuan approval"></canvas></div></div>
                    </div>
                    <div class="{{ $cardClass }} mb-6">
                        <h3 class="mb-2 font-semibold">Dasar perhitungan durasi</h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Review Time: submitted_at sampai reviewed_at ({{ $approvalStats['valid_review_count'] }} pengajuan valid). Work Duration: start_date sampai date_finish untuk Ticket Done berdasarkan tanggal selesai ({{ $approvalStats['valid_work_count'] }} tiket valid). Durasi kalender, bukan jam kerja aktif.</p>
                    </div>
                @endif
                <div class="{{ $cardClass }}">
                    <h2 class="font-semibold">Rata-rata SLA (Hari)</h2>
                    <p class="mb-4 mt-1 text-sm text-gray-500 dark:text-gray-400">Metrik dari perhitungan dashboard lama. Target SLA tidak diubah.</p>
                    @if ($legacySla !== null)
                        <div class="relative h-60"><canvas id="slaChart" role="img" aria-label="Rata-rata SLA dalam hari"></canvas></div>
                    @else
                        <p class="py-5 text-sm text-gray-500 dark:text-gray-400">Belum ada data SLA numerik.</p>
                    @endif
                </div>
            </section>
        </main>
    </div>
    {{-- Remove other dashboard-specific Chart.js includes to avoid duplicate loading. --}}
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4" defer></script>
    <script>window.ticketingDashboardData = {{ \Illuminate\Support\Js::from($dashboardData) }};</script>
    <script src="{{ asset('js/ticketing-dashboard.js') }}" defer></script>
</x-dashboard-layout>
