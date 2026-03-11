<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Laporan Pergerakan Stok') }}
        </h2>
        <x-breadcrumbs :items="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Laporan', 'url' => route('reports.index')],
            ['label' => 'Pergerakan']
        ]" />
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <form method="GET" class="flex flex-wrap items-end gap-3 mb-4">
                        <div>
                            <label class="block text-xs text-gray-500">Jenis</label>
                            <select name="type" class="mt-1 block w-40 rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                                <option value="">Semua</option>
                                <option value="in" {{ request('type')==='in' ? 'selected' : '' }}>Barang Masuk</option>
                                <option value="out" {{ request('type')==='out' ? 'selected' : '' }}>Barang Keluar</option>
                                <option value="both" {{ request('type')==='both' ? 'selected' : '' }}>Masuk & Keluar</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500">Dari</label>
                            <input type="date" name="from" value="{{ request('from') }}" class="mt-1 block w-48 rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500">Sampai</label>
                            <input type="date" name="to" value="{{ request('to') }}" class="mt-1 block w-48 rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                        </div>
                        <div class="flex items-center gap-2">
                            <button class="inline-flex items-center px-4 py-2 bg-emerald-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-700">Filter</button>
                            <a href="{{ route('reports.movements') }}" class="text-xs text-gray-600 hover:text-gray-900">Reset</a>
                        </div>
                    </form>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Waktu</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Barang</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jenis</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Qty</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Before → After</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Referensi</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Oleh</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @forelse ($movements as $m)
                                <tr>
                                    <td class="px-4 py-2 whitespace-nowrap">{{ $m->occurred_at?->format('d M Y H:i') }}</td>
                                    <td class="px-4 py-2 whitespace-nowrap">{{ $m->barang->nama_barang ?? '-' }}</td>
                                    <td class="px-4 py-2 whitespace-nowrap">
                                        @if($m->type === 'in')
                                            <span class="inline-flex items-center px-2 py-0.5 text-xs font-medium rounded-md bg-emerald-100 text-emerald-700">Masuk</span>
                                        @elseif($m->type === 'out')
                                            <span class="inline-flex items-center px-2 py-0.5 text-xs font-medium rounded-md bg-yellow-100 text-yellow-700">Keluar</span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 text-xs font-medium rounded-md bg-gray-100 text-gray-700">Penyesuaian</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-2 whitespace-nowrap">{{ $m->quantity }}</td>
                                    <td class="px-4 py-2 whitespace-nowrap">{{ $m->before_stock }} → {{ $m->after_stock }}</td>
                                    <td class="px-4 py-2 whitespace-nowrap">{{ $m->reference ?: '-' }}</td>
                                    <td class="px-4 py-2 whitespace-nowrap">{{ $m->creator->name ?? '-' }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-2 text-center text-gray-500">Tidak ada data</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">{{ $movements->links() }}</div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
