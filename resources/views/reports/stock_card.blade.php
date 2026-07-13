<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Kartu Stok') }} - {{ $barang->kode_barang }} - {{ $barang->nama_barang }}</h2>
        <x-breadcrumbs :items="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Laporan', 'url' => route('reports.index')],
            ['label' => 'Kartu Stok']
        ]" />
    </x-slot>

    @php
        $typeStyles = [
            'in' => 'bg-emerald-100 text-emerald-800',
            'out' => 'bg-amber-100 text-amber-800',
            'adjustment' => 'bg-slate-100 text-slate-700',
        ];
        $typeLabels = [
            'in' => 'Masuk',
            'out' => 'Keluar',
            'adjustment' => 'Penyesuaian',
        ];
        $summaryCards = [
            [
                'label' => 'Total Pergerakan',
                'value' => $summary['total'] ?? $movements->total(),
                'classes' => 'border-emerald-100 bg-emerald-50 text-emerald-800',
            ],
            [
                'label' => 'Barang Masuk',
                'value' => $summary['in'] ?? 0,
                'classes' => 'border-emerald-100 bg-white text-slate-800',
            ],
            [
                'label' => 'Barang Keluar',
                'value' => $summary['out'] ?? 0,
                'classes' => 'border-amber-100 bg-amber-50 text-amber-800',
            ],
            [
                'label' => 'Penyesuaian',
                'value' => $summary['adjustment'] ?? 0,
                'classes' => 'border-slate-200 bg-slate-50 text-slate-700',
            ],
        ];
    @endphp

    <div class="py-12">
        <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
            <div class="rounded border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800">
                Kartu stok menampilkan histori detail satu barang pada periode tertentu untuk kebutuhan audit, tracing transaksi, dan pengecekan selisih stok.
            </div>

            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div class="grid flex-1 grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
                            <div>
                                <div class="text-xs text-gray-500">Kode Barang</div>
                                <div class="text-base font-semibold">{{ $barang->kode_barang }}</div>
                            </div>
                            <div>
                                <div class="text-xs text-gray-500">Nama Barang</div>
                                <div class="text-base font-semibold">{{ $barang->nama_barang }}</div>
                            </div>
                            <div>
                                <div class="text-xs text-gray-500">Stok Saat Ini</div>
                                <div class="text-base font-semibold">{{ $barang->stok }}</div>
                            </div>
                            <div>
                                <div class="text-xs text-gray-500">Status Data</div>
                                <div class="mt-1">
                                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $barang->deleted_at ? 'bg-slate-100 text-slate-700' : 'bg-emerald-100 text-emerald-800' }}">
                                        {{ $barang->deleted_at ? 'Arsip' : 'Aktif' }}
                                    </span>
                                </div>
                            </div>
                            <div>
                                <div class="text-xs text-gray-500">Kategori</div>
                                <div class="text-base font-semibold">{{ $barang->kategori ?: '-' }}</div>
                            </div>
                            <div>
                                <div class="text-xs text-gray-500">Minimum Stok</div>
                                <div class="text-base font-semibold">{{ $barang->min_stock }}</div>
                            </div>
                            <div class="md:col-span-2">
                                <div class="text-xs text-gray-500">Periode</div>
                                <div class="text-base font-semibold">{{ $from->format('d M Y') }} - {{ $to->format('d M Y') }}</div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('reports.index') }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50">
                                Kembali Ke Laporan
                            </a>
                            <a href="{{ route('reports.movements', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="inline-flex items-center rounded-md border border-sky-200 bg-sky-50 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-sky-700 hover:bg-sky-100">
                                Lihat Pergerakan Umum
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
                @foreach ($summaryCards as $card)
                    <article class="rounded-xl border px-5 py-4 shadow-sm {{ $card['classes'] }}">
                        <div class="text-xs font-semibold uppercase tracking-[0.18em] opacity-70">{{ $card['label'] }}</div>
                        <div class="mt-3 text-3xl font-extrabold tracking-tight">{{ $card['value'] }}</div>
                    </article>
                @endforeach
            </div>

            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h3 class="text-base font-semibold text-gray-900">Histori Kartu Stok</h3>
                    <p class="text-sm text-gray-500">Urutan transaksi barang pada periode yang dipilih.</p>
                </div>
                <div class="p-6 text-gray-900">
                    <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Tanggal</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Tipe</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Qty</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Sebelum</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Sesudah</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Referensi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @forelse ($movements as $movement)
                                    <tr>
                                        <td class="px-6 py-4 align-top text-sm text-gray-700 whitespace-nowrap">{{ $movement->occurred_at?->format('d M Y H:i') ?: '-' }}</td>
                                        <td class="px-6 py-4 align-top whitespace-nowrap">
                                            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $typeStyles[$movement->type] ?? 'bg-slate-100 text-slate-700' }}">
                                                {{ $typeLabels[$movement->type] ?? strtoupper($movement->type) }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 align-top text-sm font-semibold whitespace-nowrap {{ $movement->type === 'in' ? 'text-emerald-700' : ($movement->type === 'out' ? 'text-amber-700' : 'text-slate-700') }}">
                                            {{ $movement->type === 'in' ? '+' : ($movement->type === 'out' ? '-' : '') }}{{ $movement->quantity }}
                                        </td>
                                        <td class="px-6 py-4 align-top text-sm text-gray-700 whitespace-nowrap">{{ $movement->before_stock }}</td>
                                        <td class="px-6 py-4 align-top text-sm text-gray-700 whitespace-nowrap">{{ $movement->after_stock }}</td>
                                        <td class="px-6 py-4 align-top text-sm text-gray-700">
                                            <div>{{ $movement->reference ?: '-' }}</div>
                                            @if ($movement->notes)
                                                <div class="mt-1 text-xs text-gray-400 whitespace-pre-line">{{ $movement->notes }}</div>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-6 py-8 text-center text-sm text-gray-500">Belum ada pergerakan stok pada periode ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $movements->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
