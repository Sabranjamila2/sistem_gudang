<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Transaksi Stok') }}
        </h2>
        <x-breadcrumbs :items="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Transaksi']
        ]" />
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    @if (session('success'))
                        <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded" role="alert">
                            <span class="block sm:inline">{{ session('success') }}</span>
                        </div>
                    @endif

                    <div class="flex items-center justify-between mb-4">
                        <div class="flex items-center gap-2">
                            <a href="{{ route('transactions.in.create') }}" class="px-3 py-2 text-xs font-semibold bg-emerald-600 text-white rounded hover:bg-emerald-700">Barang Masuk</a>
                            <a href="{{ route('transactions.out.create') }}" class="px-3 py-2 text-xs font-semibold bg-emerald-600 text-white rounded hover:bg-emerald-700">Barang Keluar</a>
                            @can('manage-barang')
                            <a href="{{ route('barang.create') }}" class="px-3 py-2 text-xs font-semibold bg-emerald-600 text-white rounded hover:bg-emerald-700">Tambah Barang</a>
                            @endcan
                            <a href="{{ route('transactions.import.create') }}" class="px-3 py-2 text-xs font-semibold bg-yellow-500 text-white rounded hover:bg-yellow-600">Impor Excel</a>
                        </div>

                        <form method="GET" class="flex items-end gap-2">
                            <div>
                                <label class="block text-xs text-gray-600">Jenis</label>
                                <select name="type" class="mt-1 block w-36 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                    <option value="">Semua</option>
                                    <option value="in" {{ request('type')=='in' ? 'selected' : '' }}>Masuk</option>
                                    <option value="out" {{ request('type')=='out' ? 'selected' : '' }}>Keluar</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs text-gray-600">Kategori</label>
                                <select name="category" class="mt-1 block w-48 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                    <option value="">Semua</option>
                                    <option value="__none__" {{ request('category')==='__none__' ? 'selected' : '' }}>Tanpa Kategori</option>
                                    @isset($categories)
                                        @foreach($categories as $cat)
                                            <option value="{{ $cat }}" {{ request('category')===$cat ? 'selected' : '' }}>{{ $cat }}</option>
                                        @endforeach
                                    @endisset
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs text-gray-600">Barang</label>
                                <select name="barang_id" class="mt-1 block w-56 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                    <option value="">Semua</option>
                                    @foreach($barangs as $b)
                                        <option value="{{ $b->id }}" {{ request('barang_id')==$b->id ? 'selected' : '' }}>{{ $b->nama_barang }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <button class="inline-flex items-center px-4 py-2 bg-emerald-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-700">Filter</button>
                            </div>
                        </form>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Waktu</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Barang</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jenis</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Qty</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sebelum</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sesudah</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Ref</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @forelse ($movements as $m)
                                    <tr>
                                        <td class="px-4 py-2">{{ $m->occurred_at->format('d M Y H:i') }}</td>
                                        <td class="px-4 py-2">{{ $m->barang->nama_barang }}</td>
                                        <td class="px-4 py-2">{{ strtoupper($m->type) }}</td>
                                        <td class="px-4 py-2">{{ $m->quantity }}</td>
                                        <td class="px-4 py-2">{{ $m->before_stock }}</td>
                                        <td class="px-4 py-2">{{ $m->after_stock }}</td>
                                        <td class="px-4 py-2">{{ $m->reference }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-4 py-3 text-center text-gray-500">Belum ada transaksi.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">{{ $movements->links() }}</div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
