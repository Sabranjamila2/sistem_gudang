<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Tambah Bahan Estimasi') }}</h2>
        <x-breadcrumbs :items="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Jadwal Catering', 'url' => route('jadwal-catering.index')],
            ['label' => 'Estimasi', 'url' => route('jadwal-catering.estimasi', $jadwalCatering)],
            ['label' => 'Tambah Bahan']
        ]" />
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-4xl sm:px-6 lg:px-8">
            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="mb-4 text-sm text-gray-600">
                        Menu: <span class="font-semibold text-gray-900">{{ $jadwalCateringMenu->displayName() }}</span>
                    </div>

                    @if ($errors->any())
                        <div class="mb-4 rounded border border-red-400 bg-red-100 px-4 py-3 text-red-700">
                            <strong class="font-bold">Oops! Terjadi kesalahan:</strong>
                            <ul class="mt-2 list-disc list-inside text-sm">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('jadwal-catering.bahan.store', [$jadwalCatering, $jadwalCateringMenu]) }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label for="barang_id" class="block text-sm font-medium text-gray-700">Pilih Barang Master</label>
                            <select name="barang_id" id="barang_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                                <option value="">-- Pilih jika bahan sudah ada di master barang --</option>
                                @foreach ($barangs as $barang)
                                    <option value="{{ $barang->id }}" {{ (string) old('barang_id') === (string) $barang->id ? 'selected' : '' }}>
                                        {{ $barang->kode_barang }} - {{ $barang->nama_barang }} (Stok: {{ $barang->stok }}{{ $barang->satuan ? ' ' . $barang->satuan : '' }})
                                    </option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-xs text-gray-500">Kalau bahan belum ada di master, biarkan kosong lalu isi nama bahan manual di bawah.</p>
                        </div>

                        <div>
                            <label for="nama_barang_manual" class="block text-sm font-medium text-gray-700">Nama Bahan Manual</label>
                            <input type="text" name="nama_barang_manual" id="nama_barang_manual" value="{{ old('nama_barang_manual') }}" placeholder="Contoh: Daun pisang / Saus spesial / Cup dessert" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label for="qty_estimasi" class="block text-sm font-medium text-gray-700">Qty Estimasi</label>
                                <input type="number" name="qty_estimasi" id="qty_estimasi" min="1" value="{{ old('qty_estimasi', 1) }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm" required>
                            </div>
                            <div>
                                <label for="satuan" class="block text-sm font-medium text-gray-700">Satuan</label>
                                <input type="text" name="satuan" id="satuan" value="{{ old('satuan') }}" placeholder="Opsional, misal kg / pcs / box" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                            </div>
                        </div>

                        <div>
                            <label for="catatan" class="block text-sm font-medium text-gray-700">Catatan</label>
                            <textarea name="catatan" id="catatan" rows="4" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">{{ old('catatan') }}</textarea>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-4">
                            <a href="{{ route('jadwal-catering.estimasi', $jadwalCatering) }}" class="text-sm text-gray-600 hover:text-gray-900">Batal</a>
                            <button type="submit" class="inline-flex items-center rounded-md border border-transparent bg-emerald-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-emerald-700">
                                Simpan Bahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
