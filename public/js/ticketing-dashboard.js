(() => {
    'use strict';
    function boot() {
        const root = document.getElementById('ticketingDashboard');
        const data = window.ticketingDashboardData;
        if (!root || !data) return;
        const buttons = [...root.querySelectorAll('[data-dashboard-tab]')];
        const panels = [...root.querySelectorAll('[data-dashboard-panel]')];
        if (!buttons.length) return;
        const charts = new Map();
        const storageKey = 'ticketing_dashboard_active_tab';
        const activeClasses = ['border-blue-400', 'text-blue-400'];
        const inactiveClasses = ['border-transparent', 'text-gray-400', 'hover:text-white'];
        const colors = ['#3B82F6', '#EAB308', '#A855F7', '#22C55E', '#94A3B8'];

        function create(id, config) {
            const canvas = document.getElementById(id);
            if (!canvas) return;
            if (charts.has(id)) {
                charts.get(id).resize();
                return;
            }
            if (typeof window.Chart !== 'function') {
                root.querySelector('#dashboardChartError')?.classList.remove('hidden');
                return;
            }
            const existing = window.Chart.getChart(canvas);
            if (existing) { charts.set(id, existing); existing.resize(); return; }
            const color = getComputedStyle(canvas).color;
            const gridColor = document.documentElement.classList.contains('dark') ? '#374151' : '#E5E7EB';
            const options = { responsive: true, maintainAspectRatio: false, color, ...config.options };
            if (options.scales) {
                for (const scale of Object.values(options.scales)) {
                    scale.ticks = { color, ...scale.ticks };
                    scale.grid = { color: gridColor, ...scale.grid };
                }
            }
            try {
                charts.set(id, new window.Chart(canvas, { ...config, options }));
            } catch (error) {
                console.error('Ticketing dashboard chart:', id, error);
                root.querySelector('#dashboardChartError')?.classList.remove('hidden');
            }
        }
        function doughnut(id, values, palette) {
            if (!values) return;
            create(id, {
                type: 'doughnut',
                data: { labels: values.labels, datasets: [{ data: values.series, backgroundColor: palette, borderWidth: 0, hoverOffset: 4 }] },
                options: { cutout: '65%', plugins: { legend: { position: 'bottom' } } },
            });
        }
        function bar(id, values, label, palette, horizontal = true, resizeContainer = false, integer = true) {
            if (!values) return;
            const container = document.getElementById(`${id}Container`);
            if (resizeContainer && container) container.style.height = `${Math.max(320, values.labels.length * 30 + 65)}px`;
            const numberAxis = horizontal ? 'x' : 'y';
            const categoryAxis = horizontal ? 'y' : 'x';
            create(id, {
                type: 'bar',
                data: { labels: values.labels, datasets: [{ label, data: values.series, backgroundColor: palette, borderRadius: 4, maxBarThickness: horizontal ? 24 : 80 }] },
                options: { indexAxis: horizontal ? 'y' : 'x', plugins: { legend: { display: false } }, scales: {
                    [numberAxis]: { beginAtZero: true, ticks: integer ? { precision: 0 } : {} },
                    [categoryAxis]: { ticks: { autoSkip: false, maxRotation: 0 }, grid: { display: false } },
                } },
            });
        }
        function monthly() {
            create('monthlyChart', {
                type: 'line',
                data: { labels: data.monthly.labels, datasets: [{ label: 'Tiket Bulanan', data: data.monthly.series, borderColor: '#2563EB', backgroundColor: 'rgba(37,99,235,.12)', fill: true, tension: .25, pointRadius: 3 }] },
                options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { grid: { display: false } } } },
            });
        }
        function initialize(name) {
            switch (name) {
                case 'overview': doughnut('statusChart', data.status, colors); monthly(); break;
                case 'pic': bar('picChart', data.pic, 'Tiket per PIC', '#3B82F6', true, true); break;
                case 'outlet': bar('outletChart', data.outlet, 'Tiket per Outlet', '#3B82F6', true, true); break;
                case 'approval':
                    doughnut('approvalStatusChart', data.approvalStatus, ['#A855F7', '#22C55E', '#EF4444']);
                    bar('approvalTypeChart', data.approval, 'Total Requests', ['#3B82F6', '#F59E0B', '#6366F1']);
                    if (data.sla !== null) bar('slaChart', { labels: ['Rata-rata SLA'], series: [data.sla] }, 'Hari', '#F59E0B', false, false, false);
                    break;
            }
        }
        function activate(name) {
            if (!buttons.some(b => b.dataset.dashboardTab === name)) name = 'overview';
            buttons.forEach(b => {
                const on = b.dataset.dashboardTab === name;
                b.classList.remove(...activeClasses, ...inactiveClasses);
                b.classList.add(...(on ? activeClasses : inactiveClasses));
                b.setAttribute('aria-selected', String(on));
                b.tabIndex = on ? 0 : -1;
            });
            panels.forEach(p => p.classList.toggle('hidden', p.dataset.dashboardPanel !== name));
            try { sessionStorage.setItem(storageKey, name); } catch (_) { /* optional */ }
            requestAnimationFrame(() => {
                const panel = document.getElementById(`panel-${name}`);
                if (panel && !panel.classList.contains('hidden')) initialize(name);
            });
        }
        buttons.forEach((b, i) => {
            b.addEventListener('click', () => activate(b.dataset.dashboardTab));
            b.addEventListener('keydown', event => {
                let next;
                switch (event.key) {
                    case 'ArrowRight': next = (i + 1) % buttons.length; break;
                    case 'ArrowLeft': next = (i + buttons.length - 1) % buttons.length; break;
                    case 'Home': next = 0; break;
                    case 'End': next = buttons.length - 1; break;
                    default: return;
                }
                event.preventDefault(); buttons[next].focus(); activate(buttons[next].dataset.dashboardTab);
            });
        });
        let saved = 'overview';
        try { saved = sessionStorage.getItem(storageKey) || saved; } catch (_) { /* optional */ }
        activate(saved);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot, { once: true });
    else boot();
})();
