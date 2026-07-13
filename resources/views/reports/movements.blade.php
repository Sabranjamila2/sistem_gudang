<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Laporan Pergerakan Stok') }}</h2>
        <x-breadcrumbs :items="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Laporan', 'url' => route('reports.index')],
            ['label' => 'Pergerakan']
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
                Halaman ini menampilkan histori pergerakan stok detail berdasarkan periode dan jenis transaksi.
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
                    <div class="flex flex-col gap-2 lg:flex-row lg:items-center lg:justify-between">
                        <div>
                            <h3 class="text-base font-semibold text-gray-900">Filter Histori Pergerakan</h3>
                            <p class="text-sm text-gray-500">Pilih jenis transaksi dan rentang tanggal untuk mempersempit data.</p>
                        </div>
                        <a href="{{ route('reports.index') }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50">
                            Kembali Ke Ringkasan
                        </a>
                    </div>
                </div>

                <div class="space-y-6 p-6 text-gray-900">
                    <form method="GET" class="flex flex-wrap items-end gap-3">
                        <div>
                            <label class="block text-xs text-gray-500">Jenis</label>
                            <select name="type" class="mt-1 block w-44 rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                                <option value="">Semua</option>
                                <option value="in" {{ request('type') === 'in' ? 'selected' : '' }}>Barang Masuk</option>
                                <option value="out" {{ request('type') === 'out' ? 'selected' : '' }}>Barang Keluar</option>
                                <option value="both" {{ request('type') === 'both' ? 'selected' : '' }}>Masuk & Keluar</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500">Dari</label>
                            <input type="date" name="from" value="{{ request('from') }}" class="mt-1 block w-44 rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500">Sampai</label>
                            <input type="date" name="to" value="{{ request('to') }}" class="mt-1 block w-44 rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                        </div>
                        <div class="flex items-center gap-2">
                            <button class="inline-flex items-center rounded-md border border-transparent bg-emerald-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-emerald-700">
                                Filter
                            </button>
                            <a href="{{ route('reports.movements') }}" class="text-xs font-semibold uppercase tracking-widest text-gray-600 hover:text-gray-900">
                                Reset
                            </a>
                        </div>
                    </form>

                    <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Waktu</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Barang</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Jenis</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Qty</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Sebelum - Sesudah</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Expired Batch</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Referensi</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Oleh</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @forelse ($movements as $movement)
                                    <tr>
                                        <td class="px-6 py-4 align-top text-sm text-gray-700 whitespace-nowrap">{{ $movement->occurred_at?->format('d M Y H:i') ?: '-' }}</td>
                                        <td class="px-6 py-4 align-top text-sm text-gray-900">
                                            <div class="font-medium">{{ $movement->barang->kode_barang ?? '-' }} - {{ $movement->barang->nama_barang ?? 'Barang tidak ditemukan' }}</div>
                                            @if ($movement->barang?->kategori)
                                                <div class="mt-1 text-xs text-gray-400">{{ $movement->barang->kategori }}</div>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 align-top whitespace-nowrap">
                                            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $typeStyles[$movement->type] ?? 'bg-slate-100 text-slate-700' }}">
                                                {{ $typeLabels[$movement->type] ?? strtoupper($movement->type) }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 align-top text-sm font-semibold whitespace-nowrap {{ $movement->type === 'in' ? 'text-emerald-700' : ($movement->type === 'out' ? 'text-amber-700' : 'text-slate-700') }}">
                                            {{ $movement->type === 'in' ? '+' : ($movement->type === 'out' ? '-' : '') }}{{ $movement->quantity }}
                                        </td>
                                        <td class="px-6 py-4 align-top text-sm text-gray-700 whitespace-nowrap">{{ $movement->before_stock }} -> {{ $movement->after_stock }}</td>
                                        <td class="px-6 py-4 align-top text-sm text-gray-700 whitespace-nowrap">{{ $movement->incomingExpiryDate()?->format('d M Y') ?: '-' }}</td>
                                        <td class="px-6 py-4 align-top text-sm text-gray-700">
                                            <div>{{ $movement->reference ?: '-' }}</div>
                                            @if ($movement->displayNotes())
                                                <div class="mt-1 text-xs text-gray-400 whitespace-pre-line">{{ $movement->displayNotes() }}</div>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 align-top text-sm text-gray-700 whitespace-nowrap">{{ $movement->creator?->name ?: '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="px-6 py-8 text-center text-sm text-gray-500">Tidak ada data pergerakan untuk filter ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div>
                        {{ $movements->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
