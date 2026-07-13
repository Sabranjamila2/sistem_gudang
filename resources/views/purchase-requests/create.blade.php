<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Buat PO Manual') }}</h2>
        <x-breadcrumbs :items="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Purchase Request', 'url' => route('purchase-requests.index')],
            ['label' => 'Buat PO Manual']
        ]" />
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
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
                PO manual dibuat langsung dari input kamu. Item dipilih dari master barang.
                @if ($supportsManualItems)
                    Barang yang belum ada di master juga bisa ditulis manual.
                @endif
                @if (! $supportsPricing)
                    <div class="mt-1 text-amber-700">Input harga belum aktif karena migration harga belum dijalankan.</div>
                @endif
            </div>

            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h3 class="text-base font-semibold text-gray-900">Data PO</h3>
                    <p class="text-sm text-gray-500">Nomor PO akan dibuat otomatis setelah disimpan.</p>
                </div>

                <form action="{{ route('purchase-requests.store') }}" method="POST" class="space-y-6 p-6 text-gray-900">
                    @csrf

                    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                        <div class="md:col-span-2">
                            <label for="judul" class="block text-sm font-medium text-gray-700">Judul PO</label>
                            <input type="text" name="judul" id="judul" maxlength="150" value="{{ old('judul') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm" placeholder="Contoh: PO Belanja Bahan Mingguan" required>
                        </div>
                        <div>
                            <label for="needed_at" class="block text-sm font-medium text-gray-700">Dibutuhkan Tanggal</label>
                            <input type="date" name="needed_at" id="needed_at" value="{{ old('needed_at') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                        </div>
                        <div>
                            <label for="notes" class="block text-sm font-medium text-gray-700">Catatan</label>
                            <input type="text" name="notes" id="notes" value="{{ old('notes') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm" placeholder="Opsional">
                        </div>
                    </div>

                    @php
                        $oldItems = old('items', [
                            ['barang_id' => '', 'nama_barang_manual' => '', 'qty_requested' => 1, 'estimated_unit_price' => '', 'actual_unit_price' => '', 'satuan' => '', 'reason' => '']
                        ]);
                    @endphp

                    <div
                        x-data="{
                            rows: @js(array_values($oldItems)),
                            addRow() {
                                this.rows.push({ barang_id: '', nama_barang_manual: '', qty_requested: 1, estimated_unit_price: '', actual_unit_price: '', satuan: '', reason: '' });
                            },
                            removeRow(index) {
                                if (this.rows.length > 1) this.rows.splice(index, 1);
                            }
                        }"
                        class="space-y-4"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 pb-3">
                            <div>
                                <h3 class="text-base font-semibold text-gray-900">Item PO</h3>
                                <p class="text-sm text-gray-500">Isi minimal satu item dari master barang{{ $supportsManualItems ? ' atau nama barang manual' : '' }}.</p>
                            </div>
                            <button type="button" @click="addRow()" class="inline-flex items-center rounded-md border border-emerald-200 bg-emerald-50 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-emerald-700 hover:bg-emerald-100">
                                Tambah Item
                            </button>
                        </div>

                        <template x-for="(row, index) in rows" :key="index">
                            <div class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                                <div class="mb-3 flex items-center justify-between gap-3">
                                    <div class="text-sm font-semibold text-gray-800">Item <span x-text="index + 1"></span></div>
                                    <button type="button" @click="removeRow(index)" x-show="rows.length > 1" class="text-xs font-semibold uppercase tracking-widest text-red-600 hover:text-red-800">
                                        Hapus
                                    </button>
                                </div>

                                <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
                                    <div class="lg:col-span-4">
                                        <label class="block text-xs font-medium text-gray-600">Master Barang</label>
                                        <select x-model="row.barang_id" :name="`items[${index}][barang_id]`" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                                            <option value="">{{ $supportsManualItems ? '-- Barang manual / belum ada master --' : '-- Pilih Barang --' }}</option>
                                            @foreach ($barangs as $barang)
                                                <option value="{{ $barang->id }}">{{ $barang->kode_barang }} - {{ $barang->nama_barang }} (stok: {{ $barang->stok }}{{ $barang->satuan ? ' ' . $barang->satuan : '' }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    @if ($supportsManualItems)
                                        <div class="lg:col-span-3">
                                            <label class="block text-xs font-medium text-gray-600">Nama Manual</label>
                                            <input type="text" x-model="row.nama_barang_manual" :name="`items[${index}][nama_barang_manual]`" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm" placeholder="Jika tidak pilih master">
                                        </div>
                                    @endif
                                    <div class="lg:col-span-2">
                                        <label class="block text-xs font-medium text-gray-600">Qty Diminta</label>
                                        <input type="number" min="1" x-model="row.qty_requested" :name="`items[${index}][qty_requested]`" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm" required>
                                    </div>
                                    <div class="lg:col-span-1">
                                        <label class="block text-xs font-medium text-gray-600">Satuan</label>
                                        <input type="text" x-model="row.satuan" :name="`items[${index}][satuan]`" maxlength="30" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm" placeholder="Kg">
                                    </div>
                                    <div class="lg:col-span-2">
                                        <label class="block text-xs font-medium text-gray-600">Alasan</label>
                                        <input type="text" x-model="row.reason" :name="`items[${index}][reason]`" maxlength="255" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm" placeholder="Opsional">
                                    </div>
                                    @if ($supportsPricing)
                                        <div class="lg:col-span-2">
                                            <label class="block text-xs font-medium text-gray-600">Harga Estimasi</label>
                                            <input type="number" min="0" step="0.01" x-model="row.estimated_unit_price" :name="`items[${index}][estimated_unit_price]`" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm" placeholder="Opsional">
                                        </div>
                                        <div class="lg:col-span-2">
                                            <label class="block text-xs font-medium text-gray-600">Harga Sebenarnya</label>
                                            <input type="number" min="0" step="0.01" x-model="row.actual_unit_price" :name="`items[${index}][actual_unit_price]`" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm" placeholder="Opsional">
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2 border-t border-gray-200 pt-5">
                        <a href="{{ route('purchase-requests.index') }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50">
                            Batal
                        </a>
                        <button type="submit" class="inline-flex items-center rounded-md border border-transparent bg-emerald-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-emerald-700">
                            Simpan PO
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
