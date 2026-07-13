<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Transaksi Barang Masuk') }}</h2>
        <x-breadcrumbs :items="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Transaksi', 'url' => route('transactions.index')],
            ['label' => 'Barang Masuk']
        ]" />
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-5xl space-y-6 sm:px-6 lg:px-8">
            @if ($errors->any())
                <div class="rounded border border-red-400 bg-red-100 px-4 py-3 text-red-700">
                    <strong class="font-bold">Oops! Terjadi kesalahan:</strong>
                    <ul class="mt-2 list-disc list-inside text-sm">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="rounded border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                Gunakan form ini untuk menerima stok manual dari pembelian, retur, atau koreksi stok yang menambah persediaan barang.
            </div>

            <div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(280px,320px)_minmax(0,1fr)]">
                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                    <div class="border-b border-gray-200 px-6 py-4">
                        <h3 class="text-base font-semibold text-gray-900">Filter Barang</h3>
                        <p class="text-sm text-gray-500">Persempit daftar barang sebelum input transaksi.</p>
                    </div>
                    <div class="space-y-4 p-6 text-gray-900">
                        <form method="GET" action="{{ route('transactions.in.create') }}" class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Kategori</label>
                                <select name="category" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                                    <option value="">Semua</option>
                                    @isset($categories)
                                        @foreach ($categories as $cat)
                                            <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                                        @endforeach
                                    @endisset
                                </select>
                            </div>
                            <div class="rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-600">
                                {{ $barangs->count() }} barang tersedia untuk dipilih{{ request('category') ? ' pada filter ini' : '' }}.
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <button class="inline-flex items-center rounded-md border border-transparent bg-emerald-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-emerald-700">
                                    Terapkan
                                </button>
                                <a href="{{ route('transactions.in.create') }}" class="text-xs font-semibold uppercase tracking-widest text-gray-600 hover:text-gray-900">
                                    Reset
                                </a>
                            </div>
                        </form>

                        @can('manage-barang')
                            <div class="border-t border-gray-200 pt-4">
                                <a href="{{ route('barang.create') }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50">
                                    Tambah Barang Baru
                                </a>
                            </div>
                        @endcan
                    </div>
                </div>

                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                    <div class="border-b border-gray-200 px-6 py-4">
                        <h3 class="text-base font-semibold text-gray-900">Input Transaksi</h3>
                        <p class="text-sm text-gray-500">Simpan penerimaan stok dan histori pergerakannya akan tercatat otomatis.</p>
                    </div>
                    <div class="p-6 text-gray-900">
                        <form action="{{ route('transactions.store') }}" method="POST" class="space-y-5">
                            @csrf
                            <input type="hidden" name="type" value="in">

                            <div>
                                <label class="block text-sm font-medium text-gray-700">Barang</label>
                                <select name="barang_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm" required>
                                    <option value="">-- Pilih Barang --</option>
                                    @foreach ($barangs as $barang)
                                        <option value="{{ $barang->id }}" {{ (string) old('barang_id', request('barang_id')) === (string) $barang->id ? 'selected' : '' }}>
                                            {{ $barang->kode_barang }} - {{ $barang->nama_barang }}@if($barang->kategori) [{{ $barang->kategori }}] @endif (stok: {{ $barang->stok }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Jumlah Masuk</label>
                                    <input type="number" name="quantity" min="1" value="{{ old('quantity') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm" required>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Tanggal & Jam Penerimaan Barang</label>
                                    <input type="datetime-local" name="occurred_at" value="{{ old('occurred_at') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                                    <p class="mt-1 text-xs text-gray-500">Dipakai untuk histori barang masuk, laporan pergerakan, dan grafik dashboard. Kosongkan jika ingin memakai waktu saat ini.</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Tanggal Kedaluwarsa / Expired</label>
                                    <input type="date" name="expiry_date" value="{{ old('expiry_date') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                                    <p class="mt-1 text-xs text-gray-500">Isi dengan tanggal expired batch yang baru diterima. Jika diisi, sistem akan memperbarui expiry barang ke tanggal terdekat yang masih aktif.</p>
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700">Referensi (Opsional)</label>
                                <input type="text" name="reference" maxlength="100" value="{{ old('reference') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700">Catatan (Opsional)</label>
                                <textarea name="notes" rows="4" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">{{ old('notes') }}</textarea>
                            </div>

                            <div class="flex flex-wrap items-center justify-end gap-2">
                                <a href="{{ route('transactions.index') }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50">
                                    Batal
                                </a>
                                <button type="submit" class="inline-flex items-center rounded-md border border-transparent bg-emerald-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-emerald-700">
                                    Simpan Transaksi
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
