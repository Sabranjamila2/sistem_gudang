<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                        <div class="relative overflow-hidden rounded-xl bg-white shadow-md ring-1 ring-gray-100 p-4 border-l-4 border-emerald-500 flex items-center gap-3 hover:shadow-lg transition">
                            <div class="h-9 w-9 rounded-md bg-emerald-100 flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-emerald-600" viewBox="0 0 20 20" fill="currentColor"><path d="M2 4a2 2 0 012-2h3a2 2 0 012 2v3a2 2 0 01-2 2H4a2 2 0 01-2-2V4zM11 4a2 2 0 012-2h3a2 2 0 012 2v3a2 2 0 01-2 2h-3a2 2 0 01-2-2V4zM2 13a2 2 0 012-2h3a2 2 0 012 2v3a2 2 0 01-2 2H4a2 2 0 01-2-2v-3zM11 13a2 2 0 012-2h3a2 2 0 012 2v3a2 2 0 01-2 2h-3a2 2 0 01-2-2v-3z"/></svg>
                            </div>
                            <div>
                                <div class="text-xs text-gray-500">Total Item Aktif</div>
                                <div class="text-xl font-semibold text-gray-900">{{ $totalItems ?? 0 }}</div>
                            </div>
                        </div>

                        <div class="relative overflow-hidden rounded-xl bg-white shadow-md ring-1 ring-gray-100 p-4 border-l-4 border-yellow-500 flex items-center gap-3 hover:shadow-lg transition">
                            <div class="h-9 w-9 rounded-md bg-yellow-100 flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-yellow-600" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.72-1.36 3.485 0l6.518 11.59c.75 1.335-.213 2.99-1.742 2.99H3.48c-1.53 0-2.493-1.654-1.743-2.99L8.257 3.1zM11 14a1 1 0 10-2 0 1 1 0 002 0zm-1-2a1 1 0 01-1-1V7a1 1 0 112 0v4a1 1 0 01-1 1z" clip-rule="evenodd"/></svg>
                            </div>
                            <div>
                                <div class="text-xs text-gray-500">Di Bawah Min. Stok</div>
                                <div class="text-xl font-semibold text-gray-900">{{ $lowStockCount ?? 0 }}</div>
                            </div>
                        </div>

                        <div class="relative overflow-hidden rounded-xl bg-white shadow-md ring-1 ring-gray-100 p-4 border-l-4 border-yellow-500 flex items-center gap-3 hover:shadow-lg transition">
                            <div class="h-9 w-9 rounded-md bg-yellow-100 flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-yellow-600" viewBox="0 0 20 20" fill="currentColor"><path d="M10 2a8 8 0 100 16 8 8 0 000-16zm1 4a1 1 0 10-2 0v4a1 1 0 002 0V6zm-1 8a1.5 1.5 0 110-3 1.5 1.5 0 010 3z"/></svg>
                            </div>
                            <div>
                                <div class="text-xs text-gray-500">Hampir Kedaluwarsa (&le; {{ $nearDays ?? 14 }} hari)</div>
                                <div class="text-xl font-semibold text-gray-900">{{ $nearExpiryCount ?? 0 }}</div>
                            </div>
                        </div>

                        <div class="relative overflow-hidden rounded-xl bg-white shadow-md ring-1 ring-gray-100 p-4 border-l-4 border-emerald-500 flex items-center justify-between gap-3 hover:shadow-lg transition">
                            <div class="flex items-center gap-3">
                                <div class="h-9 w-9 rounded-md bg-green-100 flex items-center justify-center">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-green-600" viewBox="0 0 20 20" fill="currentColor"><path d="M3 3a1 1 0 000 2h9a1 1 0 100-2H3zM3 7a1 1 0 000 2h6a1 1 0 100-2H3zM3 11a1 1 0 000 2h12a1 1 0 100-2H3zM3 15a1 1 0 100 2h9a1 1 0 100-2H3z"/></svg>
                                </div>
                                <div>
                                    <div class="text-xs text-gray-500">Pergerakan Hari Ini</div>
                                    <div class="text-sm text-gray-500">IN / OUT</div>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-md bg-emerald-100 text-emerald-700">{{ $inToday ?? 0 }}</span>
                                <span class="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-md bg-yellow-100 text-yellow-700">{{ $outToday ?? 0 }}</span>
                            </div>
                        </div>
                    </div>

                    @if(false) {{-- Jadwal Catering disembunyikan sementara --}}
                    <div class="mt-6 p-4 rounded-xl bg-white shadow-md ring-1 ring-gray-100 border border-gray-100">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-3">
                            <div>
                                <div class="text-sm font-semibold text-gray-800">Kalender Jadwal Catering</div>
                                <div class="text-xs text-gray-500">Periode: {{ $calendarStart->format('d M Y') }} - {{ $calendarEnd->format('d M Y') }}</div>
                            </div>
                            <div class="flex items-center gap-2">
                                <a href="{{ route('jadwal-catering.index') }}" class="text-xs text-emerald-700 hover:text-emerald-900 font-semibold">Lihat semua</a>
                                @can('manage-catering')
                                    <a href="{{ route('jadwal-catering.create') }}" class="inline-flex items-center px-3 py-1.5 bg-emerald-600 text-white text-xs rounded-md hover:bg-emerald-700">Tambah Jadwal</a>
                                @endcan
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                            @forelse ($cateringByDate as $date => $items)
                                <div class="rounded-lg border border-gray-200 p-3 bg-gray-50/60">
                                    <div class="flex items-start justify-between gap-2 mb-2">
                                        <div class="text-sm font-semibold text-gray-800">
                                            {{ \Illuminate\Support\Carbon::parse($date)->format('l, d M Y') }}
                                        </div>
                                        <span class="inline-flex items-center px-2 py-0.5 text-[11px] font-semibold rounded-full bg-emerald-100 text-emerald-700">{{ $items->count() }} jadwal</span>
                                    </div>
                                    <div class="space-y-2">
                                        @foreach ($items as $item)
                                            <div class="rounded-md bg-white border border-gray-200 p-2 shadow-sm">
                                                <div class="text-sm font-semibold text-gray-900">{{ $item->sesi }} — {{ $item->menu }}</div>
                                                <div class="text-xs text-gray-500">Porsi: {{ $item->porsi }}</div>
                                                @if ($item->kebutuhan_bahan)
                                                    <div class="text-xs text-gray-600 mt-1 whitespace-pre-line">Bahan: {{ $item->kebutuhan_bahan }}</div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @empty
                                <div class="col-span-1 md:col-span-2 lg:col-span-3 text-center text-sm text-gray-500 py-4">
                                    Belum ada jadwal catering dalam periode ini.
                                </div>
                            @endforelse
                        </div>
                    </div>
                    @endif

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        <div class="p-4 rounded-xl bg-white shadow-md">
                            <div class="mb-2 font-semibold">Tren IN vs OUT (30 hari)</div>
                            <div style="height: 220px"><canvas id="chartInOut"></canvas></div>
                        </div>
                        <div class="p-4 rounded-xl bg-white shadow-md">
                            <div class="mb-2 font-semibold">Komposisi Kategori (berdasarkan stok)</div>
                            <div style="height: 220px"><canvas id="chartCategory"></canvas></div>
                        </div>
                    </div>

                    @can('view-reports')
                    <div class="grid grid-cols-1 mt-4">
                        <div class="p-4 rounded-xl bg-white shadow-md">
                            <div class="mb-2 font-semibold">Top 10 Item Paling Bergerak (30 hari)</div>
                            <div style="height: 260px"><canvas id="chartTopItems"></canvas></div>
                        </div>
                    </div>
                    @endcan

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
                                        { label: 'IN', data: dataIn, borderColor: '#16a34a', backgroundColor: 'rgba(22,163,74,0.2)', tension: .2, fill: true },
                                        { label: 'OUT', data: dataOut, borderColor: '#eab308', backgroundColor: 'rgba(234,179,8,0.2)', tension: .2, fill: true },
                                    ]
                                },
                                options: { responsive: true, scales: { y: { beginAtZero: true } } }
                            });
                        }

                        if (document.getElementById('chartCategory')) {
                            new Chart(document.getElementById('chartCategory'), {
                                type: 'doughnut',
                                data: {
                                    labels: catLabels,
                                    datasets: [{
                                        data: catData,
                                        backgroundColor: ['#16a34a','#eab308','#65a30d','#facc15','#4d7c0f','#84cc16','#f59e0b','#15803d']
                                    }]
                                },
                                options: { responsive: true }
                            });
                        }

                        if (document.getElementById('chartTopItems')) {
                            new Chart(document.getElementById('chartTopItems'), {
                                type: 'bar',
                                data: {
                                    labels: topLabels,
                                    datasets: [{ label: 'Frekuensi', data: topData, backgroundColor: '#16a34a' }]
                                },
                                options: { indexAxis: 'y', responsive: true, scales: { x: { beginAtZero: true } } }
                            });
                        }
                    </script>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
