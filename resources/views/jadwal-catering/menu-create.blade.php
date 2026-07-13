<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Tambah Menu Ke Jadwal') }}</h2>
        <x-breadcrumbs :items="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Jadwal Catering', 'url' => route('jadwal-catering.index')],
            ['label' => 'Detail', 'url' => route('jadwal-catering.show', $jadwalCatering)],
            ['label' => 'Tambah Menu']
        ]" />
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-4xl sm:px-6 lg:px-8">
            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="mb-4 text-sm text-gray-600">
                        Jadwal: <span class="font-semibold text-gray-900">{{ $jadwalCatering->tanggal?->format('d M Y') }} | {{ $jadwalCatering->sesi }}</span>
                        <span class="ml-2 text-xs text-gray-500">Total pax acara: {{ $jadwalCatering->porsi }}</span>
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

                    <form action="{{ route('jadwal-catering.menus.store', $jadwalCatering) }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label for="menu_name" class="block text-sm font-medium text-gray-700">Nama Menu</label>
                            <input type="text" name="menu_name" id="menu_name" value="{{ old('menu_name') }}" placeholder="Contoh: Rendang, Ayam Bakar, Nasi Box" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm" required>
                            <p id="menu-template-hint" class="mt-1 text-xs text-gray-500">Ketik nama menu yang akan disajikan. Setelah disimpan, generate estimasi AI dari halaman estimasi untuk menyusun bahan otomatis.</p>
                        </div>

                        <div>
                            <label for="jumlah_pax" class="block text-sm font-medium text-gray-700">Pax Aktual Untuk Menu Ini</label>
                            <input type="number" name="jumlah_pax" id="jumlah_pax" min="1" value="{{ old('jumlah_pax', $jadwalCatering->porsi) }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm" required>
                            <p class="mt-1 text-xs text-gray-500">Default diambil dari total pax jadwal. AI akan memakai angka ini saat memperkirakan jumlah bahan yang terpakai.</p>
                        </div>

                        <div>
                            <label for="catatan" class="block text-sm font-medium text-gray-700">Catatan</label>
                            <textarea name="catatan" id="catatan" rows="4" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">{{ old('catatan') }}</textarea>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-4">
                            <a href="{{ route('jadwal-catering.show', $jadwalCatering) }}" class="text-sm text-gray-600 hover:text-gray-900">Batal</a>
                            <button type="submit" class="inline-flex items-center rounded-md border border-transparent bg-emerald-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-emerald-700">
                                Simpan Menu Jadwal
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const menuInput = document.getElementById('menu_name');
            const hint = document.getElementById('menu-template-hint');

            const updateHint = () => {
                const menuName = (menuInput.value || '').trim();

                if (!menuName) {
                    hint.textContent = 'Ketik nama menu yang akan disajikan. Setelah disimpan, generate estimasi AI dari halaman estimasi untuk menyusun bahan otomatis.';
                    return;
                }

                hint.textContent = `Menu "${menuName}" akan disimpan ke jadwal ini. Gunakan AI di halaman estimasi untuk menghitung kebutuhan bahan.`;
            };

            menuInput?.addEventListener('input', updateHint);
            updateHint();
        });
    </script>
</x-app-layout>
