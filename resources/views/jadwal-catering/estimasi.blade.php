<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Estimasi Kebutuhan Bahan') }}
        </h2>
        <x-breadcrumbs :items="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Jadwal Catering', 'url' => route('jadwal-catering.index')],
            ['label' => 'Estimasi']
        ]" />
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="mb-4">
                        <div class="text-sm text-gray-500">Tanggal</div>
                        <div class="font-semibold text-gray-800">{{ $jadwalCatering->tanggal?->format('l, d M Y') }} ({{ $jadwalCatering->sesi }})</div>
                        <div class="text-sm text-gray-700">Menu: {{ $jadwalCatering->menu }} — Porsi: {{ $jadwalCatering->porsi }}</div>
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

                    <form action="{{ route('jadwal-catering.estimasi.update', $jadwalCatering->id) }}" method="POST" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <div>
                            <label for="kebutuhan_bahan" class="block text-sm font-medium text-gray-700">Kebutuhan Bahan</label>
                            <textarea name="kebutuhan_bahan" id="kebutuhan_bahan" rows="4" placeholder="Contoh: Ayam fillet 5kg, beras 10kg, sayur 3kg"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">{{ old('kebutuhan_bahan', $jadwalCatering->kebutuhan_bahan) }}</textarea>
                        </div>
                        <div>
                            <label for="catatan" class="block text-sm font-medium text-gray-700">Catatan</label>
                            <textarea name="catatan" id="catatan" rows="3"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">{{ old('catatan', $jadwalCatering->catatan) }}</textarea>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2">
                            <a href="{{ route('jadwal-catering.show', $jadwalCatering->id) }}" class="text-sm text-gray-600 hover:text-gray-900">Batal</a>
                            <button type="submit" class="inline-flex items-center px-4 py-2 bg-emerald-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-700">
                                Simpan Estimasi
                            </button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
