<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Laporan Stok') }}</h2>
        <x-breadcrumbs :items="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Laporan']
        ]" />
    </x-slot>

    @php
        $summaryCards = [
            [
                'label' => 'Total Item',
                'value' => $totalItems,
                'classes' => 'border-emerald-100 bg-emerald-50 text-emerald-800',
            ],
            [
                'label' => 'Stok Rendah',
                'value' => $lowStockCount,
                'classes' => 'border-amber-100 bg-amber-50 text-amber-800',
            ],
            [
                'label' => 'Near Expiry',
                'value' => $nearExpiryCount,
                'classes' => 'border-red-100 bg-red-50 text-red-800',
            ],
            [
                'label' => 'Pergerakan Hari Ini',
                'value' => $movementsToday,
                'classes' => 'border-sky-100 bg-sky-50 text-sky-800',
            ],
        ];
    @endphp

    <div class="py-12">
        <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="rounded border border-green-400 bg-green-100 px-4 py-3 text-green-700">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="rounded border border-red-400 bg-red-100 px-4 py-3 text-red-700">
                    {{ session('error') }}
                </div>
            @endif

            <div class="rounded border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800">
                Ringkasan laporan ini menggabungkan kondisi stok minimum, kedaluwarsa terdekat, histori pergerakan, dan akses cepat ke kartu stok per barang.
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
                            <h3 class="text-base font-semibold text-gray-900">Filter & Export Laporan</h3>
                            <p class="text-sm text-gray-500">Sesuaikan jenis laporan, periode, lalu ekspor bila diperlukan.</p>
                        </div>
                        <a href="{{ route('reports.movements') }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50">
                            Lihat Pergerakan Detail
                        </a>
                    </div>
                </div>

                <div class="p-6 text-gray-900">
                    <form method="GET" class="flex flex-wrap items-end gap-3">
                        <div>
                            <label class="block text-xs text-gray-500">Jenis Laporan</label>
                            <select name="report" class="mt-1 block w-72 rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                                <option value="">Ringkasan (default)</option>
                                <optgroup label="Pencatatan Pergerakan">
                                    <option value="mov_in" {{ request('report') === 'mov_in' ? 'selected' : '' }}>Barang Masuk</option>
                                    <option value="mov_out" {{ request('report') === 'mov_out' ? 'selected' : '' }}>Barang Keluar</option>
                                    <option value="mov_both" {{ request('report') === 'mov_both' ? 'selected' : '' }}>Barang Masuk & Keluar</option>
                                </optgroup>
                                <optgroup label="Persediaan">
                                    <option value="low" {{ request('report') === 'low' ? 'selected' : '' }}>Stok Di Bawah Minimum</option>
                                    <option value="near_expiry" {{ request('report') === 'near_expiry' ? 'selected' : '' }}>Mendekati Kedaluwarsa</option>
                                </optgroup>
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
                        <div>
                            <label class="block text-xs text-gray-500">Near Days</label>
                            <input type="number" name="near_days" value="{{ request('near_days', 14) }}" class="mt-1 block w-32 rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="submit" class="inline-flex items-center rounded-md border border-transparent bg-emerald-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-emerald-700">
                                Terapkan
                            </button>
                            <a href="{{ route('reports.index') }}" class="text-xs font-semibold uppercase tracking-widest text-gray-600 hover:text-gray-900">
                                Reset
                            </a>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 xl:ml-auto">
                            <button formaction="{{ route('reports.export.pdf') }}" class="inline-flex items-center rounded-md border border-transparent bg-amber-500 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-amber-600">
                                Ekspor PDF
                            </button>
                            <button formaction="{{ route('reports.export.excel') }}" class="inline-flex items-center rounded-md border border-transparent bg-emerald-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-emerald-700">
                                Ekspor Excel
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                    <div class="border-b border-gray-200 px-6 py-4">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h3 class="text-base font-semibold text-gray-900">Stok Di Bawah Minimum</h3>
                                <p class="text-sm text-gray-500">Barang yang perlu segera direstock agar tidak mengganggu operasional.</p>
                            </div>
                            <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">
                                {{ $lowStocks->total() }} item
                            </span>
                        </div>
                    </div>
                    <div class="p-6">
                        <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Barang</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Stok</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Minimum</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white">
                                    @forelse ($lowStocks as $barang)
                                        @php
                                            $shortage = max((int) $barang->min_stock - (int) $barang->stok, 0);
                                        @endphp
                                        <tr>
                                            <td class="px-4 py-3 align-top text-sm text-gray-900">
                                                <div class="font-medium">{{ $barang->kode_barang }} - {{ $barang->nama_barang }}</div>
                                                @if ($barang->kategori)
                                                    <div class="mt-1 text-xs text-gray-400">{{ $barang->kategori }}</div>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 align-top text-sm text-gray-700">{{ $barang->stok }}</td>
                                            <td class="px-4 py-3 align-top text-sm text-gray-700">{{ $barang->min_stock }}</td>
                                            <td class="px-4 py-3 align-top whitespace-nowrap">
                                                <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">
                                                    Kurang {{ $shortage }}
                                                </span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="px-4 py-8 text-center text-sm text-gray-500">Tidak ada data stok rendah.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-4">
                            {{ $lowStocks->links() }}
                        </div>
                    </div>
                </div>

                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                    <div class="border-b border-gray-200 px-6 py-4">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h3 class="text-base font-semibold text-gray-900">Hampir Kedaluwarsa</h3>
                                <p class="text-sm text-gray-500">Barang yang perlu segera diprioritaskan pemakaian atau dievaluasi.</p>
                            </div>
                            <span class="inline-flex items-center rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-800">
                                &le; {{ $nearDays }} hari
                            </span>
                        </div>
                    </div>
                    <div class="p-6">
                        <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Barang</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Kadaluarsa</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Stok</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white">
                                    @forelse ($nearExpiries as $barang)
                                        @php
                                            $expiryDate = \Illuminate\Support\Carbon::parse($barang->expiry_date)->startOfDay();
                                            $daysLeft = today()->diffInDays($expiryDate, false);
                                            $badgeClasses = $daysLeft < 0
                                                ? 'bg-red-100 text-red-800'
                                                : ($daysLeft === 0 ? 'bg-amber-100 text-amber-800' : 'bg-sky-100 text-sky-800');
                                            $badgeLabel = $daysLeft < 0
                                                ? 'Lewat ' . abs($daysLeft) . ' hari'
                                                : ($daysLeft === 0 ? 'Hari ini' : $daysLeft . ' hari lagi');
                                        @endphp
                                        <tr>
                                            <td class="px-4 py-3 align-top text-sm text-gray-900">
                                                <div class="font-medium">{{ $barang->kode_barang }} - {{ $barang->nama_barang }}</div>
                                                @if ($barang->kategori)
                                                    <div class="mt-1 text-xs text-gray-400">{{ $barang->kategori }}</div>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 align-top text-sm text-gray-700">{{ $expiryDate->format('d M Y') }}</td>
                                            <td class="px-4 py-3 align-top text-sm text-gray-700">{{ $barang->stok }}</td>
                                            <td class="px-4 py-3 align-top whitespace-nowrap">
                                                <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $badgeClasses }}">
                                                    {{ $badgeLabel }}
                                                </span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="px-4 py-8 text-center text-sm text-gray-500">Tidak ada data mendekati kedaluwarsa.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-4">
                            {{ $nearExpiries->links() }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h3 class="text-base font-semibold text-gray-900">Kartu Stok Per Barang</h3>
                    <p class="text-sm text-gray-500">Lihat histori pergerakan detail untuk satu barang tertentu.</p>
                </div>
                <div class="p-6 text-gray-900">
                    <form method="GET" action="{{ route('reports.stock-card') }}" class="flex flex-wrap items-end gap-3">
                        <div>
                            <label class="block text-xs text-gray-500">Barang</label>
                            <select name="barang_id" class="mt-1 block w-80 rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm" required>
                                <option value="">-- Pilih Barang --</option>
                                @foreach ($barangs as $barang)
                                    <option value="{{ $barang->id }}">
                                        {{ $barang->kode_barang }} - {{ $barang->nama_barang }}{{ $barang->deleted_at ? ' (arsip)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500">Dari</label>
                            <input type="date" name="from" value="{{ request('from') }}" class="mt-1 block w-40 rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500">Sampai</label>
                            <input type="date" name="to" value="{{ request('to') }}" class="mt-1 block w-40 rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                        </div>
                        <div class="flex items-center gap-2">
                            <button class="inline-flex items-center rounded-md border border-transparent bg-emerald-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-emerald-700">
                                Lihat Kartu Stok
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
