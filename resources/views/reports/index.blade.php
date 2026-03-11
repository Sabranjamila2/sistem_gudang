<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Laporan Stok') }}
        </h2>
        <x-breadcrumbs :items="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Laporan']
        ]" />
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    @if (session('success'))
                        <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative" role="alert">
                            <span class="block sm:inline">{{ session('success') }}</span>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                        <div class="p-4 bg-gray-50 rounded border">
                            <div class="text-sm text-gray-500">Total Item</div>
                            <div class="text-2xl font-semibold">{{ $totalItems }}</div>
                        </div>
                        <div class="p-4 bg-gray-50 rounded border">
                            <div class="text-sm text-gray-500">Stok Rendah</div>
                            <div class="text-2xl font-semibold">{{ $lowStockCount }}</div>
                        </div>
                        <div class="p-4 bg-gray-50 rounded border">
                            <div class="text-sm text-gray-500">Hampir Kadaluarsa (&le; {{ $nearDays }} hari)</div>
                            <div class="text-2xl font-semibold">{{ $nearExpiryCount }}</div>
                        </div>
                        <div class="p-4 bg-gray-50 rounded border">
                            <div class="text-sm text-gray-500">Pergerakan Hari Ini</div>
                            <div class="text-2xl font-semibold">{{ $movementsToday }}</div>
                        </div>
                    </div>

                    <form method="GET" class="flex flex-wrap items-end gap-3 mb-6">
                        <div>
                            <label class="block text-xs text-gray-500">Jenis Laporan</label>
                            <select name="report" class="mt-1 block w-72 rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                                <option value="">Ringkasan (default)</option>
                                <optgroup label="Pencatatan Pergerakan">
                                    <option value="mov_in" {{ request('report')==='mov_in' ? 'selected' : '' }}>Barang Masuk</option>
                                    <option value="mov_out" {{ request('report')==='mov_out' ? 'selected' : '' }}>Barang Keluar</option>
                                    <option value="mov_both" {{ request('report')==='mov_both' ? 'selected' : '' }}>Barang Masuk & Keluar</option>
                                </optgroup>
                                <optgroup label="Persediaan">
                                    <option value="low" {{ request('report')==='low' ? 'selected' : '' }}>Stok Di Bawah Minimum</option>
                                    <option value="near_expiry" {{ request('report')==='near_expiry' ? 'selected' : '' }}>Mendekati Kedaluwarsa</option>
                                </optgroup>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500">Dari (untuk Pergerakan)</label>
                            <input type="date" name="from" value="{{ request('from') }}" class="mt-1 block w-48 rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500">Sampai (untuk Pergerakan)</label>
                            <input type="date" name="to" value="{{ request('to') }}" class="mt-1 block w-48 rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500">Near Days (untuk Kedaluwarsa)</label>
                            <input type="number" name="near_days" value="{{ request('near_days', 14) }}" class="mt-1 block w-32 rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                        </div>
                        <div class="flex items-center gap-2">
                            <button formaction="{{ route('reports.export.pdf') }}" class="px-3 py-2 text-xs font-semibold bg-yellow-500 text-white rounded hover:bg-yellow-600">Ekspor PDF</button>
                            <button formaction="{{ route('reports.export.excel') }}" class="px-3 py-2 text-xs font-semibold bg-emerald-600 text-white rounded hover:bg-emerald-700">Ekspor Excel</button>
                        </div>
                    </form>

                    <div class="mb-8">
                        <h3 class="font-semibold mb-2">Stok Di Bawah Minimum</h3>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stok</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Min Stok</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @forelse ($lowStocks as $b)
                                    <tr>
                                        <td class="px-4 py-2">{{ $b->nama_barang }}</td>
                                        <td class="px-4 py-2">{{ $b->stok }}</td>
                                        <td class="px-4 py-2">{{ $b->min_stock }}</td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="3" class="px-4 py-2 text-center text-gray-500">Tidak ada data</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-3">{{ $lowStocks->links() }}</div>
                    </div>

                    <div class="mb-8">
                        <h3 class="font-semibold mb-2">Hampir Kadaluarsa (&le; {{ $nearDays }} hari)</h3>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kadaluarsa</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stok</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @forelse ($nearExpiries as $b)
                                    <tr>
                                        <td class="px-4 py-2">{{ $b->nama_barang }}</td>
                                        <td class="px-4 py-2">{{ \Illuminate\Support\Carbon::parse($b->expiry_date)->format('d M Y') }}</td>
                                        <td class="px-4 py-2">{{ $b->stok }}</td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="3" class="px-4 py-2 text-center text-gray-500">Tidak ada data</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-3">{{ $nearExpiries->links() }}</div>
                    </div>

                    <div class="mb-8">
                        <h3 class="font-semibold mb-2">Kartu Stok</h3>
                        <form method="GET" action="{{ route('reports.stock-card') }}" class="flex flex-wrap items-end gap-3">
                            <div>
                                <label class="block text-sm text-gray-600">ID Barang</label>
                                <input type="number" name="barang_id" class="mt-1 block w-40 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" placeholder="mis. 1" required>
                            </div>
                            <div>
                                <button class="inline-flex items-center px-4 py-2 bg-emerald-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-700">Lihat</button>
                            </div>
                        </form>
                    </div>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
