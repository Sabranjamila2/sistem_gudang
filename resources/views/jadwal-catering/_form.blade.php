@csrf

<div class="grid grid-cols-1 gap-4 md:grid-cols-2">
    <div>
        <label for="tanggal" class="block text-sm font-medium text-gray-700">Tanggal Pengiriman</label>
        <input
            type="date"
            name="tanggal"
            id="tanggal"
            value="{{ old('tanggal', optional($jadwalCatering ?? null)->tanggal?->format('Y-m-d')) }}"
            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
            required
        >
    </div>

    <div>
        <label for="sesi" class="block text-sm font-medium text-gray-700">Sesi</label>
        <input
            type="text"
            name="sesi"
            id="sesi"
            value="{{ old('sesi', optional($jadwalCatering ?? null)->sesi) }}"
            placeholder="Pagi / Siang / Malam"
            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
            required
        >
    </div>

    <div class="md:col-span-2">
        <label for="lokasi_pengiriman" class="block text-sm font-medium text-gray-700">Lokasi Pengiriman</label>
        <input
            type="text"
            name="lokasi_pengiriman"
            id="lokasi_pengiriman"
            value="{{ old('lokasi_pengiriman', optional($jadwalCatering ?? null)->lokasi_pengiriman) }}"
            placeholder="Contoh: Ruang Meeting Lt. 2 / Gedung A"
            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
        >
    </div>

    <div>
        <label for="porsi" class="block text-sm font-medium text-gray-700">Total Pax Catering</label>
        <input
            type="number"
            name="porsi"
            id="porsi"
            min="1"
            value="{{ old('porsi', optional($jadwalCatering ?? null)->porsi ?? 1) }}"
            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
            required
        >
        <p class="mt-1 text-xs text-gray-500">Jumlah pax acara ini. AI akan memakai angka ini sebagai acuan awal jika pax menu tidak diubah per baris.</p>
    </div>

@if (isset($menus))
        @php
            $defaultMenuPax = (int) old('porsi', optional($jadwalCatering ?? null)->porsi ?? 1);
            $menuRows = old('menus');

            if ($menuRows === null) {
                $menuRows = [];
            }

            if (empty($menuRows)) {
                $menuRows = [[
                    'menu_name' => '',
                    'jumlah_pax' => $defaultMenuPax,
                ]];
            }
        @endphp

        <div class="md:col-span-2">
            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-sm font-semibold text-gray-900">Susunan Menu Catering</h3>
                        <p class="text-xs text-gray-500">Ketik nama menu yang akan disajikan. AI akan mencari resep yang relevan lalu memperkirakan bahan dan jumlah pemakaian untuk tiap menu.</p>
                    </div>
                    <button
                        type="button"
                        id="add-jadwal-menu-row"
                        class="inline-flex items-center rounded-md border border-transparent bg-emerald-600 px-3 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-emerald-700"
                    >
                        Tambah Menu
                    </button>
                </div>

                @error('menus')
                    <div class="mb-4 rounded border border-red-300 bg-red-50 px-3 py-2 text-sm text-red-700">{{ $message }}</div>
                @enderror

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200" id="jadwal-menu-table">
                        <thead class="bg-white">
                            <tr>
                                <th class="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Menu</th>
                                <th class="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Pax Menu</th>
                                <th class="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Info AI</th>
                                <th class="px-3 py-2 text-right text-xs font-medium uppercase tracking-wider text-gray-500">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @foreach ($menuRows as $index => $row)
                                <tr data-row>
                                    <td class="px-3 py-3 align-top">
                                        <input
                                            type="text"
                                            name="menus[{{ $index }}][menu_name]"
                                            value="{{ $row['menu_name'] ?? '' }}"
                                            placeholder="Contoh: Rendang, Ayam Bakar, Nasi Box"
                                            class="jadwal-menu-name block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
                                        >
                                    </td>
                                    <td class="px-3 py-3 align-top">
                                        <input
                                            type="number"
                                            min="1"
                                            name="menus[{{ $index }}][jumlah_pax]"
                                            value="{{ $row['jumlah_pax'] ?? $defaultMenuPax }}"
                                            class="block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
                                        >
                                    </td>
                                    <td class="px-3 py-3 align-top">
                                        <p class="jadwal-menu-hint text-xs text-gray-500">Ketik nama menu. AI akan memperkirakan resep dan bahan yang dipakai untuk pax ini.</p>
                                    </td>
                                    <td class="px-3 py-3 text-right align-top">
                                        <button type="button" class="remove-jadwal-menu-row text-sm text-red-600 hover:text-red-800">Hapus</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    @endif

    <div class="md:col-span-2">
        <label for="catatan" class="block text-sm font-medium text-gray-700">Catatan</label>
        <textarea
            name="catatan"
            id="catatan"
            rows="4"
            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
            placeholder="Catatan pengiriman, alergi, kebutuhan layanan, atau instruksi khusus"
        >{{ old('catatan', optional($jadwalCatering ?? null)->catatan) }}</textarea>
    </div>
</div>

<div class="flex items-center justify-end gap-2 pt-4">
    <a href="{{ route('jadwal-catering.index') }}" class="text-sm text-gray-600 hover:text-gray-900">Batal</a>
    <button type="submit" class="inline-flex items-center rounded-md border border-transparent bg-emerald-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-emerald-700">
        Simpan Jadwal
    </button>
</div>

@if (isset($menus))
    <template id="jadwal-menu-row-template">
        <tr data-row>
            <td class="px-3 py-3 align-top">
                <input type="text" name="menus[__INDEX__][menu_name]" placeholder="Contoh: Rendang, Ayam Bakar, Nasi Box" class="jadwal-menu-name block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
            </td>
            <td class="px-3 py-3 align-top">
                <input type="number" min="1" name="menus[__INDEX__][jumlah_pax]" value="{{ $defaultMenuPax }}" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
            </td>
            <td class="px-3 py-3 align-top">
                <p class="jadwal-menu-hint text-xs text-gray-500">Ketik nama menu. AI akan memperkirakan resep dan bahan yang dipakai untuk pax ini.</p>
            </td>
            <td class="px-3 py-3 text-right align-top">
                <button type="button" class="remove-jadwal-menu-row text-sm text-red-600 hover:text-red-800">Hapus</button>
            </td>
        </tr>
    </template>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const tableBody = document.querySelector('#jadwal-menu-table tbody');
            const addButton = document.getElementById('add-jadwal-menu-row');
            const template = document.getElementById('jadwal-menu-row-template');
            const totalPaxInput = document.getElementById('porsi');
            let nextIndex = {{ count($menuRows) }};

            const updateRowHint = (row) => {
                const input = row.querySelector('.jadwal-menu-name');
                const hint = row.querySelector('.jadwal-menu-hint');
                const menuName = (input?.value || '').trim();

                if (!menuName) {
                    hint.textContent = 'Ketik nama menu. AI akan memperkirakan resep dan bahan yang dipakai untuk pax ini.';
                    return;
                }

                hint.textContent = `AI akan mencari resep perkiraan untuk menu "${menuName}" dan menghitung kebutuhan bahannya berdasarkan pax menu ini.`;
            };

            const bindRowEvents = (row) => {
                row.querySelector('.jadwal-menu-name').oninput = function () {
                    updateRowHint(row);
                };

                row.querySelector('.remove-jadwal-menu-row').onclick = function () {
                    if (tableBody.querySelectorAll('tr[data-row]').length === 1) {
                        row.querySelectorAll('input').forEach((input) => {
                            input.value = input.name.includes('[jumlah_pax]') ? (totalPaxInput?.value || '1') : '';
                        });
                        updateRowHint(row);
                        return;
                    }

                    row.remove();
                };

                updateRowHint(row);
            };

            addButton?.addEventListener('click', function () {
                const html = template.innerHTML.replaceAll('__INDEX__', String(nextIndex));

                tableBody.insertAdjacentHTML('beforeend', html);
                const row = tableBody.querySelector('tr[data-row]:last-child');
                const paxInput = row?.querySelector('input[name$="[jumlah_pax]"]');

                if (paxInput) {
                    paxInput.value = totalPaxInput?.value || '1';
                }

                nextIndex += 1;
                if (row) {
                    bindRowEvents(row);
                }
            });

            tableBody.querySelectorAll('tr[data-row]').forEach(bindRowEvents);
        });
    </script>
@endif
