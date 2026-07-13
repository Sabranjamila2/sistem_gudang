<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Tambah Barang Baru') }}
        </h2>
        <x-breadcrumbs :items="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Barang', 'url' => route('barang.index')],
            ['label' => 'Tambah']
        ]" />
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">

                    <!-- Notifikasi Error Validasi -->
                    @if ($errors->any())
                        <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" role="alert">
                            <strong class="font-bold">Oops! Terjadi kesalahan:</strong>
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <!-- Formulir Tambah Barang -->
                    <form action="{{ route('barang.store') }}" method="POST">
                        @csrf  <!-- Token Keamanan Wajib Laravel -->

                        <div class="mb-4">
                            <label for="kode_barang" class="block text-sm font-medium text-gray-700">Kode Barang</label>
                            <input type="text" name="kode_barang" id="kode_barang" value="{{ old('kode_barang') }}"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
                                   placeholder="Contoh: BRG-001"
                                   required>
                        </div>

                        <!-- Nama Barang -->
                        <div class="mb-4">
                            <label for="nama_barang" class="block text-sm font-medium text-gray-700">Nama Barang</label>
                            <input type="text" name="nama_barang" id="nama_barang" value="{{ old('nama_barang') }}"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
                                   required>
                        </div>

                        <!-- Kategori -->
                        <div class="mb-4">
                            <label for="kategori" class="block text-sm font-medium text-gray-700">Kategori</label>
                            <select name="kategori" id="kategori"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
                                    required>
                                <option value="">-- Pilih Kategori --</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category }}" {{ old('kategori') === $category ? 'selected' : '' }}>
                                        {{ $category }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Stok Awal -->
                        <div class="mb-4">
                            <label for="stok" class="block text-sm font-medium text-gray-700">Stok Awal</label>
                            <input type="number" name="stok" id="stok" value="{{ old('stok', 0) }}"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
                                   required>
                        </div>

                        <!-- STOK MINIMUM (TAMBAHAN BARU) -->
                        <div class="mb-4">
                            <label for="min_stock" class="block text-sm font-medium text-gray-700">Stok Minimum (Batas Peringatan)</label>
                            <input type="number" name="min_stock" id="min_stock" value="{{ old('min_stock', 5) }}"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
                                   required>
                        </div>
                        <!-- AKHIR TAMBAHAN -->

                        <!-- Tanggal Kedaluwarsa (Opsional) -->
                        <div class="mb-4">
                            <label for="expiry_date" class="block text-sm font-medium text-gray-700">Tanggal Kedaluwarsa (Opsional)</label>
                            <input type="date" name="expiry_date" id="expiry_date" value="{{ old('expiry_date') }}"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                        </div>

                        <!-- Satuan -->
                        <div class="mb-4">
                            <label for="satuan" class="block text-sm font-medium text-gray-700">Satuan (Contoh: Pcs, Box, Unit)</label>
                            <input type="text" name="satuan" id="satuan" value="{{ old('satuan') }}"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                        </div>

                        <!-- Tombol Simpan -->
                        <div class="flex items-center justify-end mt-4">
                            <a href="{{ route('barang.index') }}" class="text-sm text-gray-600 hover:text-gray-900 mr-4">
                                Batal
                            </a>
                            <button type="submit" class="inline-flex items-center px-4 py-2 bg-emerald-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-700 active:bg-emerald-800 focus:outline-none focus:border-emerald-900 focus:ring ring-emerald-300 disabled:opacity-25 transition ease-in-out duration-150">
                                Simpan Barang
                            </button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
