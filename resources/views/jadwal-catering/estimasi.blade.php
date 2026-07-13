<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Estimasi Bahan Catering') }}</h2>
        <x-breadcrumbs :items="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Jadwal Catering', 'url' => route('jadwal-catering.index')],
            ['label' => 'Estimasi']
        ]" />
    </x-slot>

    @php
        $statusStyles = [
            'draft' => 'bg-amber-100 text-amber-800',
            'pending_approval' => 'bg-orange-100 text-orange-800',
            'approved' => 'bg-teal-100 text-teal-800',
            'confirmed' => 'bg-sky-100 text-sky-800',
            'done' => 'bg-emerald-100 text-emerald-800',
        ];
        $isPostConfirm = $jadwalCatering->isConfirmed() || $jadwalCatering->isDone();
        $shortageItems = $materialRecap->filter(fn ($item) => ! $item['stok_cukup']);
        $adjustmentWarningItems = $materialRecap->filter(fn ($item) => ! $item['adjustment_stock_cukup']);
        $canMapManualMaterials = ($jadwalCatering->isDraft() || $jadwalCatering->isPendingApproval() || $jadwalCatering->isApproved())
            && (auth()->user()?->can('estimate-catering') || auth()->user()?->can('confirm-catering'));
        $manualMaterialCount = $jadwalCatering->jadwalMenus
            ->flatMap(fn ($jadwalMenu) => $jadwalMenu->bahans)
            ->filter(fn ($bahan) => $bahan->isManualItem())
            ->count();
    @endphp

    <div class="py-12">
        <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="rounded border border-green-400 bg-green-100 px-4 py-3 text-green-700">
                    {{ session('success') }}
                </div>
            @endif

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

            @if ($jadwalCatering->isDraft())
                <div class="rounded border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    Lengkapi estimasi bahan, review rekap total, lalu kirim jadwal untuk approval admin/manajer.
                </div>
            @elseif ($jadwalCatering->isPendingApproval())
                <div class="rounded border border-orange-200 bg-orange-50 px-4 py-3 text-sm text-orange-800">
                    Jadwal menunggu approval. Admin/manajer dapat ceklis bahan yang akan dipakai sebagai estimasi final.
                </div>
            @elseif ($jadwalCatering->isApproved())
                <div class="rounded border border-teal-200 bg-teal-50 px-4 py-3 text-sm text-teal-800">
                    Approval selesai. Sistem sekarang hanya menghitung bahan yang disetujui. Jika stok masih kurang, lengkapi melalui purchase request sebelum konfirmasi.
                </div>
            @elseif ($jadwalCatering->isConfirmed())
                <div class="rounded border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800">
                    Jadwal sudah dikonfirmasi. Isi qty realisasi tiap bahan, lalu selesaikan jadwal agar sistem menyesuaikan stok berdasarkan selisih estimasi dan realisasi.
                </div>
            @endif

            @if (! $jadwalCatering->isConfirmed() && ! $jadwalCatering->isDone() && $shortageItems->isNotEmpty())
                <div class="rounded border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800">
                    <div class="font-semibold">Masih ada bahan yang perlu dilengkapi sebelum jadwal dikonfirmasi.</div>
                    <ul class="mt-2 list-disc list-inside space-y-1">
                        @foreach ($shortageItems as $item)
                            <li>
                                @if ($item['requires_mapping'])
                                    {{ $item['nama_barang'] }} belum ada di master barang. Item ini akan masuk purchase request dan perlu dipetakan sebelum stok bisa dipotong.
                                @else
                                    {{ $item['nama_barang'] }} kurang {{ $item['shortage_qty'] }}{{ $item['satuan'] ? ' ' . $item['satuan'] : '' }}
                                @endif
                            </li>
                        @endforeach
                    </ul>
                    <div class="mt-2">Tindakan yang bisa dilakukan: map ke master barang di rincian per menu, revisi pilihan bahan, uncheck saat approval, atau lengkapi stok lewat purchase request.</div>
                    @can('manage-purchase-requests')
                        <div class="mt-3 flex flex-wrap items-center gap-3">
                            <form action="{{ route('purchase-requests.store-from-catering', $jadwalCatering) }}" method="POST">
                                @csrf
                                <input type="hidden" name="mode" value="draft_shortage">
                                <button type="submit" class="inline-flex items-center rounded-md border border-transparent bg-red-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-red-700">
                                    Buat Purchase Request
                                </button>
                            </form>
                            <a href="{{ route('purchase-requests.index') }}" class="text-xs font-semibold uppercase tracking-widest text-red-700 hover:text-red-900">
                                Lihat daftar belanja
                            </a>
                        </div>
                    @endcan
                </div>
            @endif

            @if ($jadwalCatering->isConfirmed() && $hasAdjustmentShortage)
                <div class="rounded border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    <div class="font-semibold">Realisasi tertentu membutuhkan stok tambahan sebelum jadwal bisa diselesaikan.</div>
                    <ul class="mt-2 list-disc list-inside space-y-1">
                        @foreach ($adjustmentWarningItems as $item)
                            <li>{{ $item['nama_barang'] }} masih kurang {{ $item['adjustment_shortage_qty'] }}{{ $item['satuan'] ? ' ' . $item['satuan'] : '' }} untuk penyesuaian akhir.</li>
                        @endforeach
                    </ul>
                    @can('manage-purchase-requests')
                        <div class="mt-3 flex flex-wrap items-center gap-3">
                            <form action="{{ route('purchase-requests.store-from-catering', $jadwalCatering) }}" method="POST">
                                @csrf
                                <input type="hidden" name="mode" value="adjustment_shortage">
                                <button type="submit" class="inline-flex items-center rounded-md border border-transparent bg-amber-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-amber-700">
                                    Buat Purchase Request Tambahan
                                </button>
                            </form>
                            <a href="{{ route('purchase-requests.index') }}" class="text-xs font-semibold uppercase tracking-widest text-amber-800 hover:text-amber-950">
                                Lihat daftar belanja
                            </a>
                        </div>
                    @endcan
                </div>
            @endif

            @if ($manualMaterialCount > 0 && $canMapManualMaterials)
                <div class="rounded border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800">
                    Ada {{ $manualMaterialCount }} bahan manual hasil estimasi AI. Gunakan form <span class="font-semibold">Map ke Master Barang</span> di bagian <span class="font-semibold">Rincian Per Menu</span> supaya item tersebut tidak berhenti di status perlu mapping.
                </div>
            @endif

            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div class="grid flex-1 grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <div class="text-xs text-gray-500">Tanggal</div>
                                <div class="text-base font-semibold">{{ $jadwalCatering->tanggal?->format('d M Y') }}</div>
                            </div>
                            <div>
                                <div class="text-xs text-gray-500">Sesi</div>
                                <div class="text-base font-semibold">{{ $jadwalCatering->sesi }}</div>
                            </div>
                            <div>
                                <div class="text-xs text-gray-500">Lokasi</div>
                                <div class="text-base font-semibold">{{ $jadwalCatering->lokasi_pengiriman ?: '-' }}</div>
                            </div>
                            <div>
                                <div class="text-xs text-gray-500">Status</div>
                                <div class="mt-1">
                                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $statusStyles[$jadwalCatering->status] ?? 'bg-gray-100 text-gray-700' }}">
                                        {{ strtoupper($jadwalCatering->status) }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('jadwal-catering.show', $jadwalCatering) }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50">
                                Detail Jadwal
                            </a>
                            @can('estimate-catering')
                                @if ($jadwalCatering->isDraft() && $jadwalCatering->jadwalMenus->isNotEmpty())
                                    <form action="{{ route('jadwal-catering.estimate-ai', $jadwalCatering) }}" method="POST" onsubmit="return confirm('Generate ulang estimasi bahan dengan AI? Estimasi draft yang ada akan diganti.');">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center rounded-md border border-transparent bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-indigo-700">
                                            Generate Estimasi AI
                                        </button>
                                    </form>
                                @endif
                            @endcan
                            @can('manage-catering')
                                @if ($jadwalCatering->isDraft() && $materialRecap->isNotEmpty())
                                    <form action="{{ route('jadwal-catering.submit', $jadwalCatering) }}" method="POST" onsubmit="return confirm('Kirim jadwal ini untuk approval?');">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center rounded-md border border-transparent bg-orange-500 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-orange-600">
                                            Kirim Untuk Approval
                                        </button>
                                    </form>
                                @endif
                            @endcan
                            @can('confirm-catering')
                                @if ($jadwalCatering->isApproved() && $materialRecap->isNotEmpty())
                                    <form action="{{ route('jadwal-catering.confirm', $jadwalCatering) }}" method="POST" onsubmit="return confirm('Konfirmasi jadwal ini dan kurangi stok sesuai total estimasi?');">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center rounded-md border border-transparent bg-amber-500 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-amber-600" {{ $hasInsufficientStock ? 'disabled' : '' }}>
                                            Konfirmasi Jadwal & Potong Stok
                                        </button>
                                    </form>
                                @endif
                            @endcan
                            @can('manage-catering')
                                @if ($jadwalCatering->isDraft())
                                    <a href="{{ route('jadwal-catering.menus.create', $jadwalCatering) }}" class="inline-flex items-center rounded-md border border-transparent bg-emerald-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-emerald-700">
                                        Tambah Menu
                                    </a>
                                @endif
                            @endcan
                        </div>
                    </div>
                </div>
            </div>

            @if ($jadwalCatering->isPendingApproval())
                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                    <div class="border-b border-gray-200 px-6 py-4">
                        <h3 class="text-base font-semibold text-gray-900">Checklist Approval Bahan</h3>
                        <p class="text-sm text-gray-500">Centang bahan yang disetujui untuk estimasi final. Yang tidak diceklis tidak akan ikut ke tahap konfirmasi stok.</p>
                    </div>

                    <div class="p-6">
                        @can('confirm-catering')
                            @php
                                $checkedMaterialKeys = session()->hasOldInput('approved_material_keys')
                                    ? collect(old('approved_material_keys', []))->map(fn ($id) => (string) $id)->all()
                                    : $materialRecap->pluck('material_key')->map(fn ($id) => (string) $id)->all();
                            @endphp
                            <form action="{{ route('jadwal-catering.approve', $jadwalCatering) }}" method="POST" class="space-y-4">
                                @csrf

                                @error('approval')
                                    <div class="rounded border border-red-300 bg-red-50 px-3 py-2 text-sm text-red-700">{{ $message }}</div>
                                @enderror

                                <div class="overflow-x-auto">
                                    <table class="min-w-full divide-y divide-gray-200">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Setujui</th>
                                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Barang</th>
                                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Breakdown Menu</th>
                                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Total Estimasi</th>
                                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Stok Saat Ini</th>
                                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Catatan</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-200 bg-white">
                                            @foreach ($materialRecap as $item)
                                                <tr>
                                                    <td class="px-4 py-3 align-top">
                                                        <input
                                                            type="checkbox"
                                                            name="approved_material_keys[]"
                                                            value="{{ $item['material_key'] }}"
                                                            class="rounded border-gray-300 text-emerald-600 shadow-sm focus:ring-emerald-500"
                                                            {{ in_array((string) $item['material_key'], $checkedMaterialKeys, true) ? 'checked' : '' }}
                                                        >
                                                    </td>
                                                    <td class="px-4 py-3 text-sm text-gray-900">
                                                        <div>{{ $item['kode_barang'] }} - {{ $item['nama_barang'] }}</div>
                                                        @if ($item['requires_mapping'])
                                                            <div class="mt-1 text-xs text-amber-600">Belum terhubung ke master barang.</div>
                                                        @endif
                                                    </td>
                                                    <td class="px-4 py-3 text-sm text-gray-700">
                                                        @foreach ($item['menu_breakdown'] as $breakdown)
                                                            <div>{{ $breakdown }}</div>
                                                        @endforeach
                                                    </td>
                                                    <td class="px-4 py-3 text-sm font-semibold text-gray-900">{{ $item['qty_estimasi_total'] }}{{ $item['satuan'] ? ' ' . $item['satuan'] : '' }}</td>
                                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $item['stok'] }}{{ $item['satuan'] ? ' ' . $item['satuan'] : '' }}</td>
                                                    <td class="px-4 py-3 text-sm">
                                                        @if ($item['stok_cukup'])
                                                            <span class="inline-flex items-center rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800">Stok cukup</span>
                                                        @else
                                                            <span class="inline-flex items-center rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-800">Kurang {{ $item['shortage_qty'] }}{{ $item['satuan'] ? ' ' . $item['satuan'] : '' }}</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <button type="submit" class="inline-flex items-center rounded-md border border-transparent bg-teal-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-teal-700">
                                        Simpan Approval
                                    </button>
                                    <a href="{{ route('jadwal-catering.show', $jadwalCatering) }}" class="text-sm text-gray-600 hover:text-gray-900">
                                        Kembali ke detail
                                    </a>
                                </div>
                            </form>
                        @else
                            <div class="rounded border border-dashed border-gray-300 px-6 py-8 text-center text-sm text-gray-500">
                                Menunggu admin/manajer membuka checklist approval bahan.
                            </div>
                        @endcan
                    </div>
                </div>
            @endif

            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                <div class="border-b border-gray-200 px-6 py-4">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h3 class="text-base font-semibold text-gray-900">Rekap Total Kebutuhan Bahan</h3>
                            <p class="text-sm text-gray-500">Gabungan semua bahan dari seluruh menu dalam satu jadwal.</p>
                        </div>
                        @if ($hasInsufficientStock)
                            <div class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-800">
                                Ada bahan yang masih perlu dilengkapi
                            </div>
                        @endif
                    </div>
                </div>

                <div class="p-6">
                    @if ($materialRecap->isEmpty())
                        <div class="rounded-lg border border-dashed border-gray-300 px-6 py-8 text-center text-sm text-gray-500">
                            Tambahkan menu dan bahan estimasi terlebih dahulu agar rekap total bisa dihitung.
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Barang</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Breakdown Menu</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Total Estimasi</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Stok Saat Ini</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                            {{ $isPostConfirm ? 'Stok Setelah Penyesuaian' : 'Sisa Setelah Confirm' }}
                                        </th>
                                        @if ($isPostConfirm)
                                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Penyesuaian</th>
                                        @endif
                                        <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white">
                                    @foreach ($materialRecap as $item)
                                        @php
                                            $stokPreview = $isPostConfirm ? $item['stok_setelah_selesai'] : $item['stok_setelah_konfirmasi'];
                                        @endphp
                                        <tr>
                                            <td class="px-4 py-3 text-sm text-gray-900">
                                                <div>{{ $item['kode_barang'] }} - {{ $item['nama_barang'] }}</div>
                                                @if ($item['requires_mapping'])
                                                    <div class="mt-1 text-xs text-amber-600">Perlu mapping ke master barang sebelum konfirmasi stok. Form mapping tersedia di rincian per menu.</div>
                                                @endif
                                                @if ($item['qty_realisasi_total'] !== null)
                                                    <div class="mt-1 text-xs text-emerald-700">Total realisasi: {{ $item['qty_realisasi_total'] }}{{ $item['satuan'] ? ' ' . $item['satuan'] : '' }}</div>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-sm text-gray-700">
                                                @foreach ($item['menu_breakdown'] as $breakdown)
                                                    <div>{{ $breakdown }}</div>
                                                @endforeach
                                            </td>
                                            <td class="px-4 py-3 text-sm font-semibold text-gray-900">{{ $item['qty_estimasi_total'] }}{{ $item['satuan'] ? ' ' . $item['satuan'] : '' }}</td>
                                            <td class="px-4 py-3 text-sm text-gray-700">{{ $item['stok'] }}{{ $item['satuan'] ? ' ' . $item['satuan'] : '' }}</td>
                                            <td class="px-4 py-3 text-sm text-gray-700">
                                                {{ $stokPreview !== null ? $stokPreview . ($item['satuan'] ? ' ' . $item['satuan'] : '') : '-' }}
                                            </td>
                                            @if ($isPostConfirm)
                                                <td class="px-4 py-3 text-sm text-gray-700">
                                                    @if ($item['adjustment_type'] === 'pending')
                                                        Menunggu realisasi
                                                    @elseif ($item['adjustment_type'] === 'none')
                                                        Tidak ada penyesuaian
                                                    @elseif ($item['adjustment_type'] === 'return')
                                                        Kembalikan {{ $item['adjustment_qty'] }}{{ $item['satuan'] ? ' ' . $item['satuan'] : '' }} ke stok
                                                    @else
                                                        Ambil tambahan {{ $item['adjustment_qty'] }}{{ $item['satuan'] ? ' ' . $item['satuan'] : '' }} dari stok
                                                    @endif
                                                </td>
                                            @endif
                                            <td class="px-4 py-3 text-sm">
                                                @if (! $isPostConfirm)
                                                    @if ($item['stok_cukup'])
                                                        <span class="inline-flex items-center rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800">Mencukupi</span>
                                                    @elseif ($item['requires_mapping'])
                                                        <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">Perlu mapping</span>
                                                    @else
                                                        <span class="inline-flex items-center rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-800">Tidak cukup</span>
                                                    @endif
                                                @else
                                                    @if ($item['adjustment_stock_cukup'])
                                                        <span class="inline-flex items-center rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800">Siap diselesaikan</span>
                                                    @else
                                                        <span class="inline-flex items-center rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-800">Butuh stok tambahan</span>
                                                    @endif
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    <div class="mt-6 flex flex-wrap items-center gap-2">
                        @can('manage-catering')
                            @if ($jadwalCatering->isDraft() && $materialRecap->isNotEmpty())
                                <form action="{{ route('jadwal-catering.submit', $jadwalCatering) }}" method="POST" onsubmit="return confirm('Kirim jadwal ini untuk approval?');">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center rounded-md border border-transparent bg-orange-500 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-orange-600">
                                        Kirim Untuk Approval
                                    </button>
                                </form>
                            @endif
                        @endcan

                        @can('estimate-catering')
                            @if ($jadwalCatering->isDraft() && $jadwalCatering->jadwalMenus->isNotEmpty())
                                <form action="{{ route('jadwal-catering.estimate-ai', $jadwalCatering) }}" method="POST" onsubmit="return confirm('Generate ulang estimasi bahan dengan AI? Estimasi draft yang ada akan diganti.');">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center rounded-md border border-transparent bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-indigo-700">
                                        Generate Estimasi AI
                                    </button>
                                </form>
                            @endif
                        @endcan

                        @can('confirm-catering')
                            @if ($jadwalCatering->isApproved() && $materialRecap->isNotEmpty())
                                <form action="{{ route('jadwal-catering.confirm', $jadwalCatering) }}" method="POST" onsubmit="return confirm('Konfirmasi jadwal ini dan kurangi stok sesuai total estimasi?');">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center rounded-md border border-transparent bg-amber-500 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-amber-600" {{ $hasInsufficientStock ? 'disabled' : '' }}>
                                        Konfirmasi Jadwal & Potong Stok
                                    </button>
                                </form>
                            @endif
                        @endcan

                        @can('estimate-catering')
                            @if ($jadwalCatering->isConfirmed() && $pendingActualCount === 0)
                                <form action="{{ route('jadwal-catering.complete', $jadwalCatering) }}" method="POST" onsubmit="return confirm('Tandai jadwal ini selesai?');">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center rounded-md border border-transparent bg-emerald-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-emerald-700" {{ $hasAdjustmentShortage ? 'disabled' : '' }}>
                                        Selesaikan Jadwal & Sesuaikan Stok
                                    </button>
                                </form>
                            @elseif ($jadwalCatering->isConfirmed())
                                <div class="text-sm text-amber-700">
                                    Lengkapi qty realisasi bahan terlebih dahulu. Sisa yang belum diisi: {{ $pendingActualCount }} item.
                                </div>
                            @endif
                        @endcan
                    </div>
                </div>
            </div>

            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h3 class="text-base font-semibold text-gray-900">Rincian Per Menu</h3>
                    <p class="text-sm text-gray-500">Draft dipakai untuk menyusun estimasi, approval memilih bahan final, lalu realisasi diisi setelah status confirmed.</p>
                </div>

                <div class="space-y-4 p-6">
                    @forelse ($jadwalCatering->jadwalMenus as $jadwalMenu)
                        <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <div class="text-base font-semibold text-gray-900">{{ $jadwalMenu->displayName() }}</div>
                                    <div class="text-sm text-gray-500">Pax aktual: {{ $jadwalMenu->jumlah_pax }} | AI akan menghitung kebutuhan bahan berdasarkan nama menu ini.@if ($jadwalMenu->displayCategory()) Kategori lama: {{ $jadwalMenu->displayCategory() }}.@endif</div>
                                </div>
                                @can('estimate-catering')
                                    @if ($jadwalCatering->isDraft())
                                        <a href="{{ route('jadwal-catering.bahan.create', [$jadwalCatering, $jadwalMenu]) }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-900">+ Tambah bahan</a>
                                    @endif
                                @endcan
                            </div>

                            <div class="mt-4 overflow-x-auto rounded-lg border border-gray-200 bg-white">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-4 py-2 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Barang</th>
                                            <th class="px-4 py-2 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Estimasi</th>
                                            <th class="px-4 py-2 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Realisasi</th>
                                            <th class="px-4 py-2 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Catatan</th>
                                            <th class="px-4 py-2 text-right text-xs font-medium uppercase tracking-wider text-gray-500">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200 bg-white">
                                        @forelse ($jadwalMenu->bahans as $bahan)
                                            <tr id="bahan-{{ $bahan->id }}">
                                                <td class="px-4 py-2 text-sm text-gray-900">
                                                    @if ($bahan->usesMasterBarang())
                                                        {{ $bahan->materialLabel() }}
                                                    @else
                                                        <span>{{ $bahan->materialLabel() }}</span>
                                                        <div class="text-xs text-amber-600">Belum terhubung ke master barang</div>
                                                        @if ($canMapManualMaterials)
                                                            <div class="mt-1 text-xs text-gray-500">Pilih barang master dengan satuan yang sesuai agar stok dan shortage dihitung benar.</div>
                                                        @endif
                                                    @endif
                                                </td>
                                                <td class="px-4 py-2 text-sm text-gray-700">{{ $bahan->qty_estimasi }}{{ $bahan->satuan ? ' ' . $bahan->satuan : '' }}</td>
                                                <td class="px-4 py-2 text-sm text-gray-700">{{ $bahan->qty_realisasi !== null ? $bahan->qty_realisasi . ($bahan->satuan ? ' ' . $bahan->satuan : '') : '-' }}</td>
                                                <td class="px-4 py-2 text-sm text-gray-700 whitespace-pre-line">{{ $bahan->catatan ?: '-' }}</td>
                                                <td class="px-4 py-2 text-right text-sm">
                                                    <div class="flex flex-col items-end gap-2">
                                                        @can('estimate-catering')
                                                            @if ($jadwalCatering->isDraft() || $jadwalCatering->isConfirmed())
                                                                <a href="{{ route('jadwal-catering.bahan.edit', [$jadwalCatering, $jadwalMenu, $bahan]) }}" class="text-sky-700 hover:text-sky-900">
                                                                    {{ $jadwalCatering->isDraft() ? 'Edit Bahan' : 'Isi Realisasi' }}
                                                                </a>
                                                            @endif
                                                        @endcan

                                                        @if ($canMapManualMaterials && $bahan->isManualItem())
                                                            <form action="{{ route('jadwal-catering.bahan.map', [$jadwalCatering, $jadwalMenu, $bahan]) }}" method="POST" class="w-full max-w-sm rounded-lg border border-amber-200 bg-amber-50 p-3 text-left">
                                                                @csrf
                                                                <input type="hidden" name="mapped_bahan_id" value="{{ $bahan->id }}">
                                                                <label for="mapping-barang-{{ $bahan->id }}" class="block text-xs font-semibold uppercase tracking-wider text-amber-800">
                                                                    Map ke Master Barang
                                                                </label>
                                                                <select id="mapping-barang-{{ $bahan->id }}" name="barang_id" class="mt-2 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-amber-500 focus:ring-amber-500" required>
                                                                    <option value="">Pilih barang master...</option>
                                                                    @foreach ($barangs as $barang)
                                                                        <option value="{{ $barang->id }}" {{ (string) old('mapped_bahan_id') === (string) $bahan->id && (string) old('barang_id') === (string) $barang->id ? 'selected' : '' }}>
                                                                            {{ $barang->kode_barang }} - {{ $barang->nama_barang }}{{ $barang->satuan ? ' (' . $barang->satuan . ')' : '' }} | Stok: {{ $barang->stok }}
                                                                        </option>
                                                                    @endforeach
                                                                </select>
                                                                @if ((string) old('mapped_bahan_id') === (string) $bahan->id)
                                                                    @error('barang_id')
                                                                        <div class="mt-2 text-xs text-red-600">{{ $message }}</div>
                                                                    @enderror
                                                                @endif
                                                                <button type="submit" class="mt-3 inline-flex items-center rounded-md border border-transparent bg-amber-600 px-3 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-amber-700">
                                                                    Simpan Mapping
                                                                </button>
                                                            </form>
                                                        @elseif (! $bahan->usesMasterBarang())
                                                            <span class="text-gray-400">Perlu mapping sebelum konfirmasi</span>
                                                        @elseif ($jadwalCatering->isDone())
                                                            <span class="text-gray-400">Histori final</span>
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="px-4 py-3 text-center text-sm text-gray-500">Belum ada bahan untuk menu ini.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @empty
                        <div class="rounded-lg border border-dashed border-gray-300 px-6 py-8 text-center text-sm text-gray-500">
                            Belum ada menu pada jadwal ini.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
