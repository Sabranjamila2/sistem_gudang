<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Transaksi Barang Keluar') }}
        </h2>
        <x-breadcrumbs :items="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Transaksi', 'url' => route('transactions.index')],
            ['label' => 'Barang Keluar']
        ]" />
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    @can('manage-barang')
                    <div class="mb-4">
                        <a href="{{ route('barang.create') }}" class="px-3 py-2 text-xs font-semibold bg-green-600 text-white rounded hover:bg-green-700">Tambah Barang</a>
                    </div>
                    @endcan
                    @if ($errors->any())
                        <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded" role="alert">
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="GET" action="{{ route('transactions.out.create') }}" class="mb-4 flex items-end gap-2">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Filter Kategori</label>
                            <select name="category" class="mt-1 block w-60 rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                                <option value="">Semua</option>
                                <option value="__none__" {{ request('category')==='__none__' ? 'selected' : '' }}>Tanpa Kategori</option>
                                @isset($categories)
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat }}" {{ request('category')===$cat ? 'selected' : '' }}>{{ $cat }}</option>
                                    @endforeach
                                @endisset
                            </select>
                        </div>
                        <button class="inline-flex items-center px-4 py-2 bg-emerald-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-700">Terapkan</button>
                    </form>

                    <form action="{{ route('transactions.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="type" value="out">

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700">Barang</label>
                            <select name="barang_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm" required>
                                <option value="">-- Pilih Barang --</option>
                                @foreach ($barangs as $b)
                                    <option value="{{ $b->id }}" {{ (old('barang_id', request('barang_id')) == $b->id) ? 'selected' : '' }}>{{ $b->nama_barang }} @if($b->kategori) [{{ $b->kategori }}] @endif (stok: {{ $b->stok }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700">Jumlah Keluar</label>
                            <input type="number" name="quantity" min="1" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" required>
                            <small class="text-gray-500">Jumlah tidak boleh melebihi stok saat ini.</small>
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700">Tanggal</label>
                            <input type="date" name="occurred_at" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700">Referensi (Opsional)</label>
                            <input type="text" name="reference" maxlength="100" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700">Catatan (Opsional)</label>
                            <textarea name="notes" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"></textarea>
                        </div>

                        <div class="flex items-center justify-end gap-2">
                            <a href="{{ route('transactions.index') }}" class="text-sm text-gray-600 hover:text-gray-900">Batal</a>
                            <button type="submit" class="inline-flex items-center px-4 py-2 bg-emerald-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-700">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
