<x-app-layout>
    <x-slot name="header">
        <h2 class="dashboard-page-title text-xl font-semibold leading-tight text-gray-800">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    @php
        $stats = [
            [
                'label' => 'Total Item Aktif',
                'value' => $totalItems ?? 0,
                'accent' => '#10b981',
                'surface' => 'rgba(16, 185, 129, 0.08)',
                'surface_alt' => 'rgba(236, 253, 245, 0.96)',
                'border_color' => 'rgba(52, 211, 153, 0.22)',
                'value_color' => '#047857',
                'icon_bg' => 'bg-emerald-100',
                'icon_text' => 'text-emerald-600',
                'icon' => '<path d="M2 4a2 2 0 012-2h3a2 2 0 012 2v3a2 2 0 01-2 2H4a2 2 0 01-2-2V4zM11 4a2 2 0 012-2h3a2 2 0 012 2v3a2 2 0 01-2 2h-3a2 2 0 01-2-2V4zM2 13a2 2 0 012-2h3a2 2 0 012 2v3a2 2 0 01-2 2H4a2 2 0 01-2-2v-3zM11 13a2 2 0 012-2h3a2 2 0 012 2v3a2 2 0 01-2 2h-3a2 2 0 01-2-2v-3z"/>',
            ],
            [
                'label' => 'Di Bawah Min. Stok',
                'value' => $lowStockCount ?? 0,
                'accent' => '#f59e0b',
                'surface' => 'rgba(245, 158, 11, 0.10)',
                'surface_alt' => 'rgba(255, 251, 235, 0.98)',
                'border_color' => 'rgba(251, 191, 36, 0.24)',
                'value_color' => '#b45309',
                'icon_bg' => 'bg-amber-100',
                'icon_text' => 'text-amber-600',
                'icon' => '<path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.72-1.36 3.485 0l6.518 11.59c.75 1.335-.213 2.99-1.742 2.99H3.48c-1.53 0-2.493-1.654-1.743-2.99L8.257 3.1zM11 14a1 1 0 10-2 0 1 1 0 002 0zm-1-2a1 1 0 01-1-1V7a1 1 0 112 0v4a1 1 0 01-1 1z" clip-rule="evenodd"/>',
            ],
            [
                'label' => 'Hampir Kedaluwarsa',
                'value' => $nearExpiryCount ?? 0,
                'note' => '<= ' . ($nearDays ?? 14) . ' hari',
                'accent' => '#facc15',
                'surface' => 'rgba(250, 204, 21, 0.10)',
                'surface_alt' => 'rgba(254, 252, 232, 0.98)',
                'border_color' => 'rgba(250, 204, 21, 0.26)',
                'value_color' => '#a16207',
                'icon_bg' => 'bg-yellow-100',
                'icon_text' => 'text-yellow-600',
                'icon' => '<path d="M10 2a8 8 0 100 16 8 8 0 000-16zm1 4a1 1 0 10-2 0v4a1 1 0 002 0V6zm-1 8a1.5 1.5 0 110-3 1.5 1.5 0 010 3z"/>',
            ],
        ];

        if (auth()->user()?->can('confirm-catering')) {
            $stats[] = [
                'label' => 'Menunggu Approval',
                'value' => $pendingApprovalCount ?? 0,
                'note' => 'Jadwal siap direview',
                'accent' => '#f97316',
                'surface' => 'rgba(249, 115, 22, 0.10)',
                'surface_alt' => 'rgba(255, 247, 237, 0.98)',
                'border_color' => 'rgba(251, 146, 60, 0.28)',
                'value_color' => '#c2410c',
                'icon_bg' => 'bg-orange-100',
                'icon_text' => 'text-orange-600',
                'icon' => '<path fill-rule="evenodd" d="M4.75 3A1.75 1.75 0 003 4.75v10.5C3 16.217 3.783 17 4.75 17h10.5A1.75 1.75 0 0017 15.25V7.31a1.75 1.75 0 00-.513-1.237l-2.56-2.56A1.75 1.75 0 0012.69 3H4.75zm7.5 1.81c.08.018.155.058.214.117l1.61 1.61c.059.06.099.135.117.214H12.75a.5.5 0 01-.5-.5V4.81zm-4 4.44a.75.75 0 000 1.5h4.5a.75.75 0 000-1.5h-4.5zm0 3a.75.75 0 000 1.5h3a.75.75 0 000-1.5h-3z" clip-rule="evenodd"/>',
            ];
        }
    @endphp

    <style>
        .dashboard-page {
            position: relative;
        }

        .dashboard-page::before {
            content: '';
            position: absolute;
            inset: -1rem 0 auto;
            height: 340px;
            border-radius: 2rem;
            background:
                radial-gradient(circle at 8% 12%, rgba(16, 185, 129, 0.12), transparent 28%),
                radial-gradient(circle at 78% 4%, rgba(250, 204, 21, 0.12), transparent 24%),
                radial-gradient(circle at 58% 30%, rgba(132, 204, 22, 0.10), transparent 20%),
                linear-gradient(180deg, rgba(248, 250, 252, 0.95), rgba(248, 250, 252, 0));
            pointer-events: none;
            z-index: 0;
        }

        .dashboard-shell {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
            position: relative;
            z-index: 1;
            font-family: "Plus Jakarta Sans", "Figtree", sans-serif;
        }

        .dashboard-page-title {
            font-family: "Plus Jakarta Sans", "Figtree", sans-serif;
            font-size: 2rem;
            font-weight: 800;
            letter-spacing: -0.035em;
            color: #0f172a;
        }

        .dashboard-stats-grid,
        .dashboard-chart-grid {
            display: grid;
            gap: 1.25rem;
        }

        .dashboard-stats-grid {
            grid-template-columns: minmax(0, 1fr);
        }

        .dashboard-chart-grid {
            grid-template-columns: minmax(0, 1fr);
        }

        .dashboard-panel {
            min-width: 0;
            border: 1px solid #e7edf5;
            border-radius: 1.5rem;
            background: linear-gradient(180deg, #ffffff 0%, #fcfdff 100%);
            box-shadow: 0 16px 36px rgba(15, 23, 42, 0.05), 0 2px 8px rgba(15, 23, 42, 0.03);
        }

        .dashboard-stat-card {
            position: relative;
            overflow: hidden;
            min-width: 0;
            height: 100%;
            background:
                radial-gradient(circle at top right, var(--dash-surface), transparent 38%),
                linear-gradient(180deg, var(--dash-surface-alt) 0%, #ffffff 100%);
            border-color: var(--dash-border-color, #e7edf5);
        }

        .dashboard-stat-card::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.58), transparent 42%);
            pointer-events: none;
        }

        .dashboard-stat-accent {
            position: absolute;
            top: 1rem;
            bottom: 1rem;
            left: 0;
            width: 0.25rem;
            border-radius: 0 999px 999px 0;
            background: linear-gradient(180deg, var(--dash-accent) 0%, rgba(255, 255, 255, 0.45) 100%);
        }

        .dashboard-stat-content {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 1rem;
            min-height: 140px;
            padding: 1.125rem 1.25rem 1.25rem 1.5rem;
        }

        .dashboard-stat-head {
            display: flex;
            align-items: center;
            gap: 0.875rem;
            min-width: 0;
        }

        .dashboard-stat-copy {
            min-width: 0;
            flex: 1 1 auto;
        }

        .dashboard-stat-label {
            font-size: 0.96rem;
            font-weight: 600;
            line-height: 1.35;
            color: #475569;
        }

        .dashboard-stat-value-row {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            gap: 0.5rem;
        }

        .dashboard-stat-value {
            font-size: 2rem;
            font-weight: 800;
            line-height: 1;
            color: var(--dash-value-color, #0f172a);
        }

        .dashboard-stat-note {
            padding-bottom: 0.25rem;
            font-size: 0.75rem;
            color: #64748b;
        }

        .dashboard-flow-metrics {
            display: flex;
            flex-wrap: wrap;
            gap: 0.625rem;
        }

        .dashboard-section-header {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            border-bottom: 1px solid #f1f5f9;
            padding: 1.5rem 1.5rem 1.25rem;
            background:
                radial-gradient(circle at top left, rgba(16, 185, 129, 0.12), transparent 22%),
                radial-gradient(circle at top right, rgba(250, 204, 21, 0.10), transparent 26%),
                linear-gradient(90deg, rgba(255, 255, 255, 0.92), rgba(248, 250, 252, 0.94));
            border-radius: 1.5rem 1.5rem 0 0;
        }

        .dashboard-section-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.875rem;
        }

        .dashboard-link-soft {
            display: inline-flex;
            align-items: center;
            border-radius: 999px;
            background: rgba(16, 185, 129, 0.10);
            color: #047857;
            padding: 0.65rem 1rem;
            font-size: 0.875rem;
            font-weight: 700;
            transition: background-color 160ms ease, transform 160ms ease;
        }

        .dashboard-link-soft:hover {
            background: rgba(250, 204, 21, 0.18);
            transform: translateY(-1px);
        }

        .dashboard-button-primary {
            display: inline-flex;
            align-items: center;
            border-radius: 999px;
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            box-shadow: 0 10px 22px rgba(5, 150, 105, 0.22);
            color: #ffffff;
            padding: 0.75rem 1.1rem;
            font-size: 0.875rem;
            font-weight: 700;
            transition: transform 160ms ease, box-shadow 160ms ease, filter 160ms ease;
        }

        .dashboard-button-primary:hover {
            filter: saturate(1.06);
            transform: translateY(-1px);
            box-shadow: 0 14px 28px rgba(5, 150, 105, 0.26);
        }

        .dashboard-section-body {
            padding: 1.25rem 1.5rem 1.5rem;
        }

        .dashboard-panel-title {
            font-size: 1.125rem;
            font-weight: 800;
            line-height: 1.2;
            letter-spacing: -0.025em;
            color: #0f172a;
        }

        .dashboard-panel-subtitle {
            margin-top: 0.45rem;
            font-size: 0.95rem;
            line-height: 1.5;
            color: #64748b;
        }

        .dashboard-schedule-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .dashboard-schedule-item {
            border: 1px solid #e6edf5;
            border-radius: 1.25rem;
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.9), rgba(248, 250, 252, 0.96));
            padding: 1.125rem 1.125rem 1rem;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.9);
        }

        .dashboard-schedule-meta {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .dashboard-schedule-badge {
            align-self: flex-start;
        }

        .dashboard-schedule-details {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            margin-top: 1rem;
        }

        .dashboard-empty-state {
            display: flex;
            min-height: 132px;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            border: 1px dashed rgba(56, 189, 248, 0.22);
            border-radius: 1.25rem;
            background:
                radial-gradient(circle at top center, rgba(16, 185, 129, 0.08), transparent 34%),
                radial-gradient(circle at bottom right, rgba(250, 204, 21, 0.08), transparent 30%),
                linear-gradient(180deg, rgba(248, 250, 252, 0.92), rgba(255, 255, 255, 0.96));
            padding: 1.5rem;
            text-align: center;
        }

        .dashboard-chart-panel {
            padding: 1.25rem;
        }

        .dashboard-panel--feature {
            background:
                radial-gradient(circle at top right, rgba(250, 204, 21, 0.08), transparent 26%),
                linear-gradient(180deg, rgba(255, 255, 255, 0.98), rgba(247, 254, 231, 0.96));
        }

        .dashboard-chart-panel--trend {
            background:
                radial-gradient(circle at top right, rgba(16, 185, 129, 0.10), transparent 28%),
                linear-gradient(180deg, rgba(255, 255, 255, 0.98), rgba(240, 253, 250, 0.92));
        }

        .dashboard-chart-panel--category {
            background:
                radial-gradient(circle at top right, rgba(250, 204, 21, 0.11), transparent 28%),
                linear-gradient(180deg, rgba(255, 255, 255, 0.98), rgba(254, 252, 232, 0.94));
        }

        .dashboard-chart-panel--top {
            background:
                radial-gradient(circle at top right, rgba(132, 204, 22, 0.10), transparent 28%),
                linear-gradient(180deg, rgba(255, 255, 255, 0.98), rgba(247, 254, 231, 0.94));
        }

        .dashboard-chart-canvas {
            border-radius: 1rem;
            border: 1px solid rgba(226, 232, 240, 0.9);
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.74), rgba(248, 250, 252, 0.96));
            padding: 0.875rem;
        }

        @media (min-width: 768px) {
            .dashboard-stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .dashboard-section-header,
            .dashboard-schedule-meta {
                flex-direction: row;
                align-items: flex-start;
                justify-content: space-between;
            }
        }

        @media (min-width: 1200px) {
            .dashboard-stats-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }

            .dashboard-chart-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
    </style>

    <div class="dashboard-page py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="dashboard-shell">
                <section class="dashboard-stats-grid">
                    @foreach ($stats as $stat)
                        <article
                            class="dashboard-panel dashboard-stat-card"
                            style="--dash-accent: {{ $stat['accent'] }}; --dash-surface: {{ $stat['surface'] }}; --dash-surface-alt: {{ $stat['surface_alt'] }}; --dash-border-color: {{ $stat['border_color'] }}; --dash-value-color: {{ $stat['value_color'] }};"
                        >
                            <span class="dashboard-stat-accent"></span>

                            <div class="dashboard-stat-content">
                                <div class="dashboard-stat-head">
                                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $stat['icon_bg'] }}">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 {{ $stat['icon_text'] }}" viewBox="0 0 20 20" fill="currentColor">
                                            {!! $stat['icon'] !!}
                                        </svg>
                                    </div>

                                    <div class="dashboard-stat-copy">
                                        <div class="dashboard-stat-label">{{ $stat['label'] }}</div>
                                    </div>
                                </div>

                                <div class="dashboard-stat-value-row">
                                    <div class="dashboard-stat-value">{{ $stat['value'] }}</div>
                                    @if (! empty($stat['note']))
                                        <div class="dashboard-stat-note">{{ $stat['note'] }}</div>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach

                    <article
                        class="dashboard-panel dashboard-stat-card"
                        style="--dash-accent: #84cc16; --dash-surface: rgba(132, 204, 22, 0.12); --dash-surface-alt: rgba(247, 254, 231, 0.98); --dash-border-color: rgba(163, 230, 53, 0.28); --dash-value-color: #365314;"
                    >
                        <span class="dashboard-stat-accent"></span>

                        <div class="dashboard-stat-content">
                            <div class="dashboard-stat-head">
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-100">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-emerald-600" viewBox="0 0 20 20" fill="currentColor">
                                        <path d="M3 3a1 1 0 000 2h9a1 1 0 100-2H3zM3 7a1 1 0 000 2h6a1 1 0 100-2H3zM3 11a1 1 0 000 2h12a1 1 0 100-2H3zM3 15a1 1 0 100 2h9a1 1 0 100-2H3z"/>
                                    </svg>
                                </div>

                                    <div class="dashboard-stat-copy">
                                        <div class="dashboard-stat-label">Qty Hari Ini</div>
                                    </div>
                                </div>

                            <div>
                                <div class="dashboard-stat-value">MASUK / KELUAR</div>
                                <div class="dashboard-flow-metrics mt-4">
                                    <span class="inline-flex items-center rounded-lg bg-emerald-50 px-2.5 py-1 text-sm font-semibold text-emerald-700">
                                        {{ $inToday ?? 0 }}
                                    </span>
                                    <span class="inline-flex items-center rounded-lg bg-amber-50 px-2.5 py-1 text-sm font-semibold text-amber-700">
                                        {{ $outToday ?? 0 }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </article>
                </section>

                @can('view-catering')
                    <section class="dashboard-panel dashboard-panel--feature">
                        <div class="dashboard-section-header">
                            <div>
                                <h3 class="dashboard-panel-title">Kalender Jadwal Catering</h3>
                                <span class="sr-only">Kalender Reservasi</span>
                                <p class="dashboard-panel-subtitle">
                                    Periode: {{ $calendarStart->locale('id')->translatedFormat('d M Y') }} - {{ $calendarEnd->locale('id')->translatedFormat('d M Y') }}
                                </p>
                            </div>

                            <div class="dashboard-section-actions">
                                <a href="{{ route('jadwal-catering.index') }}" class="dashboard-link-soft">
                                    Lihat semua
                                </a>
                                @can('manage-catering')
                                    <a href="{{ route('jadwal-catering.create') }}" class="dashboard-button-primary">
                                        Tambah Jadwal
                                    </a>
                                @endcan
                            </div>
                        </div>

                        <div class="dashboard-section-body">
                            <h4 class="sr-only">Reservasi Terdekat</h4>
                            <div class="dashboard-schedule-list">
                                @forelse ($upcomingCateringDates->take(4) as $date => $items)
                                    <article class="dashboard-schedule-item">
                                        <div class="dashboard-schedule-meta">
                                            <div class="min-w-0">
                                                <div class="text-lg font-semibold text-gray-900">
                                                    {{ \Illuminate\Support\Carbon::parse($date)->locale('id')->translatedFormat('l, d M Y') }}
                                                </div>
                                                <div class="mt-1 text-sm text-gray-500">
                                                    {{ $items->count() }} agenda terjadwal
                                                </div>
                                            </div>

                                            <span class="dashboard-schedule-badge inline-flex items-center rounded-full bg-emerald-100 px-3 py-1 text-sm font-semibold text-emerald-700">
                                                {{ $items->count() }} jadwal
                                            </span>
                                        </div>

                                        <div class="dashboard-schedule-details">
                                            @foreach ($items->take(3) as $item)
                                                <a href="{{ route('jadwal-catering.show', $item->id) }}" class="block rounded-xl border border-gray-200 bg-white px-4 py-3 shadow-sm transition hover:border-emerald-200 hover:bg-emerald-50">
                                                    <div class="text-base font-semibold text-gray-900">
                                                        {{ \Illuminate\Support\Str::lower($item->sesi) }} - {{ $item->menu_summary }}
                                                    </div>
                                                    <div class="mt-1 text-sm text-gray-500">
                                                        Porsi: {{ $item->porsi }}
                                                    </div>
                                                    @if ($item->bahan_summary)
                                                        <div class="mt-1 text-sm text-gray-500">
                                                            Bahan: {{ \Illuminate\Support\Str::limit($item->bahan_summary, 90) }}
                                                        </div>
                                                    @endif
                                                </a>
                                            @endforeach

                                            @if ($items->count() > 3)
                                                <div class="text-sm text-gray-500">
                                                    + {{ $items->count() - 3 }} jadwal lainnya
                                                </div>
                                            @endif
                                        </div>
                                    </article>
                                @empty
                                    <div class="dashboard-empty-state">
                                        <div class="text-lg font-semibold text-gray-700">Belum ada jadwal catering</div>
                                        <div class="mt-2 text-sm text-gray-500">Tambahkan jadwal baru untuk mulai mengisi kalender.</div>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </section>
                @endcan

                <section class="dashboard-chart-grid">
                    <article class="dashboard-panel dashboard-chart-panel dashboard-chart-panel--trend">
                        <div class="mb-4">
                            <h3 class="dashboard-panel-title">Tren Qty Masuk vs Keluar (30 hari)</h3>
                            <p class="dashboard-panel-subtitle">Akumulasi qty stok harian, termasuk bahan keluar dari jadwal catering yang sudah dikonfirmasi.</p>
                        </div>
                        <div class="dashboard-chart-canvas">
                            <div style="height: 320px"><canvas id="chartInOut"></canvas></div>
                        </div>
                    </article>

                    <article class="dashboard-panel dashboard-chart-panel dashboard-chart-panel--category">
                        <div class="mb-4">
                            <h3 class="dashboard-panel-title">Komposisi Kategori</h3>
                            <p class="dashboard-panel-subtitle">Distribusi stok berdasarkan kategori barang.</p>
                        </div>
                        <div class="dashboard-chart-canvas">
                            <div style="height: 320px"><canvas id="chartCategory"></canvas></div>
                        </div>
                    </article>
                </section>

                @can('view-reports')
                    <section class="dashboard-panel dashboard-chart-panel dashboard-chart-panel--top">
                        <div class="mb-4">
                            <h3 class="dashboard-panel-title">Top 10 Item Paling Bergerak (30 hari)</h3>
                            <p class="dashboard-panel-subtitle">Item dengan total qty pergerakan tertinggi.</p>
                        </div>
                        <div class="dashboard-chart-canvas">
                            <div style="height: 300px"><canvas id="chartTopItems"></canvas></div>
                        </div>
                    </section>
                @endcan
            </div>

            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
            <script>
                const days = @json($chartDays ?? []);
                const dataIn = @json($chartIn ?? []);
                const dataOut = @json($chartOut ?? []);
                const catLabels = @json($catLabels ?? []);
                const catData = @json($catData ?? []);
                const topLabels = @json($topLabels ?? []);
                const topData = @json($topData ?? []);

                if (document.getElementById('chartInOut')) {
                    new Chart(document.getElementById('chartInOut'), {
                        type: 'line',
                        data: {
                            labels: days,
                            datasets: [
                                { label: 'IN', data: dataIn, borderColor: '#059669', backgroundColor: 'rgba(5,150,105,0.14)', tension: 0.25, fill: true },
                                { label: 'OUT', data: dataOut, borderColor: '#f59e0b', backgroundColor: 'rgba(245,158,11,0.14)', tension: 0.25, fill: true },
                            ]
                        },
                        options: {
                            maintainAspectRatio: false,
                            responsive: true,
                            plugins: {
                                legend: {
                                    position: 'top',
                                    align: 'start',
                                }
                            },
                            scales: {
                                x: { grid: { color: 'rgba(148, 163, 184, 0.12)' } },
                                y: { beginAtZero: true, ticks: { precision: 0 } }
                            }
                        }
                    });
                }

                if (document.getElementById('chartCategory')) {
                    new Chart(document.getElementById('chartCategory'), {
                        type: 'doughnut',
                        data: {
                            labels: catLabels,
                            datasets: [{
                                data: catData,
                                backgroundColor: ['#059669', '#f59e0b', '#65a30d', '#84cc16', '#ca8a04', '#22c55e', '#facc15', '#15803d'],
                                borderWidth: 0
                            }]
                        },
                        options: {
                            maintainAspectRatio: false,
                            responsive: true,
                            cutout: '58%',
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    align: 'start',
                                    labels: {
                                        boxWidth: 12,
                                        boxHeight: 12,
                                        padding: 14,
                                        usePointStyle: true
                                    }
                                }
                            }
                        }
                    });
                }

                if (document.getElementById('chartTopItems')) {
                    new Chart(document.getElementById('chartTopItems'), {
                        type: 'bar',
                        data: {
                            labels: topLabels,
                            datasets: [{
                                label: 'Total Qty',
                                data: topData,
                                backgroundColor: '#059669',
                                borderRadius: 6,
                                borderSkipped: false
                            }]
                        },
                        options: {
                            maintainAspectRatio: false,
                            indexAxis: 'y',
                            responsive: true,
                            scales: {
                                x: { beginAtZero: true, ticks: { precision: 0 } },
                                y: { grid: { display: false } }
                            }
                        }
                    });
                }
            </script>
        </div>
    </div>
</x-app-layout>
