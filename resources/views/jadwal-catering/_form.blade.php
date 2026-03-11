@csrf

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div>
        <label for="tanggal" class="block text-sm font-medium text-gray-700">Tanggal</label>
        <input type="date" name="tanggal" id="tanggal" value="{{ old('tanggal', optional($jadwalCatering ?? null)->tanggal?->format('Y-m-d')) }}"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm" required>
    </div>
    <div>
        <label for="sesi" class="block text-sm font-medium text-gray-700">Sesi/Waktu</label>
        <input type="text" name="sesi" id="sesi" value="{{ old('sesi', optional($jadwalCatering ?? null)->sesi) }}"
               placeholder="Pagi / Siang / Malam"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm" required>
    </div>
    <div class="md:col-span-2">
        <label for="menu" class="block text-sm font-medium text-gray-700">Menu</label>
        <input type="text" name="menu" id="menu" value="{{ old('menu', optional($jadwalCatering ?? null)->menu) }}"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm" required>
    </div>
    <div>
        <label for="porsi" class="block text-sm font-medium text-gray-700">Jumlah Porsi</label>
        <input type="number" name="porsi" id="porsi" min="1" value="{{ old('porsi', optional($jadwalCatering ?? null)->porsi ?? 1) }}"
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm" required>
    </div>
    <div>
        <label for="kebutuhan_bahan" class="block text-sm font-medium text-gray-700">Kebutuhan Bahan (opsional)</label>
        <textarea name="kebutuhan_bahan" id="kebutuhan_bahan" rows="3"
                  placeholder="Contoh: Ayam fillet 5kg, sayur 3kg..."
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">{{ old('kebutuhan_bahan', optional($jadwalCatering ?? null)->kebutuhan_bahan) }}</textarea>
    </div>
    <div class="md:col-span-2">
        <label for="catatan" class="block text-sm font-medium text-gray-700">Catatan (opsional)</label>
        <textarea name="catatan" id="catatan" rows="3"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">{{ old('catatan', optional($jadwalCatering ?? null)->catatan) }}</textarea>
    </div>
</div>

<div class="flex items-center justify-end gap-2 pt-4">
    <a href="{{ route('jadwal-catering.index') }}" class="text-sm text-gray-600 hover:text-gray-900">Batal</a>
    <button type="submit" class="inline-flex items-center px-4 py-2 bg-emerald-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-700">
        Simpan
    </button>
</div>
