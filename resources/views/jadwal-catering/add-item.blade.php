<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Catat Pemakaian Bahan') }}
        </h2>
        <x-breadcrumbs :items="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Jadwal Catering', 'url' => route('jadwal-catering.index')],
            ['label' => 'Pemakaian Bahan']
        ]" />
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="mb-4 space-y-1">
                        <div class="text-sm text-gray-500">Jadwal</div>
                        <div class="font-semibold text-gray-800">{{ $jadwalCatering->tanggal?->format('l, d M Y') }} — {{ $jadwalCatering->sesi }}</div>
                        <div class="text-sm text-gray-700">Menu: {{ $jadwalCatering->menu }} (Porsi: {{ $jadwalCatering->porsi }})</div>
                    </div>

                    @if ($errors->any())
                        <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded" role="alert">
                            <strong class="font-bold">Oops! Terjadi kesalahan:</strong>
                            <ul class="mt-2 list-disc list-inside text-sm">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('jadwal-catering.items.store', $jadwalCatering->id) }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label for="barang_id" class="block text-sm font-medium text-gray-700">Pilih Bahan (Barang)</label>
                            <select name="barang_id" id="barang_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm" required>
                                <option value="">-- Pilih Barang --</option>
                                @foreach ($barangs as $barang)
                                    <option value="{{ $barang->id }}" {{ old('barang_id') == $barang->id ? 'selected' : '' }}>
                                        {{ $barang->nama_barang }} (Stok: {{ $barang->stok }}{{ $barang->satuan ? ' ' . $barang->satuan : '' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="quantity" class="block text-sm font-medium text-gray-700">Jumlah Keluar</label>
                                <input type="number" name="quantity" id="quantity" min="1" value="{{ old('quantity', 1) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm" required>
                            </div>
                            <div>
                                <label for="occurred_at" class="block text-sm font-medium text-gray-700">Tanggal Pemakaian</label>
                                <input type="date" name="occurred_at" id="occurred_at" value="{{ old('occurred_at', now()->toDateString()) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                            </div>
                        </div>

                        <div>
                            <label for="notes" class="block text-sm font-medium text-gray-700">Catatan (opsional)</label>
                            <textarea name="notes" id="notes" rows="3"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
                                placeholder="Misal: untuk menu ayam, kebutuhan bumbu sekian">{{ old('notes') }}</textarea>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2">
                            <a href="{{ route('jadwal-catering.show', $jadwalCatering->id) }}" class="text-sm text-gray-600 hover:text-gray-900">Batal</a>
                            <button type="submit" class="inline-flex items-center px-4 py-2 bg-emerald-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-700">
                                Simpan & Kurangi Stok
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
