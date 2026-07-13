<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Detail Jadwal Catering') }}</h2>
        <x-breadcrumbs :items="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Jadwal Catering', 'url' => route('jadwal-catering.index')],
            ['label' => 'Detail']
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
                    Jadwal masih draft. Lengkapi menu dan estimasi awal, lalu kirim untuk approval admin/manajer.
                </div>
            @elseif ($jadwalCatering->isPendingApproval())
                <div class="rounded border border-orange-200 bg-orange-50 px-4 py-3 text-sm text-orange-800">
                    Jadwal sedang menunggu approval. Admin/manajer akan menentukan bahan mana yang disetujui untuk estimasi final.
                </div>
            @elseif ($jadwalCatering->isApproved())
                <div class="rounded border border-teal-200 bg-teal-50 px-4 py-3 text-sm text-teal-800">
                    Approval selesai. Cek kembali bahan yang disetujui, lengkapi stok yang kurang, lalu konfirmasi jadwal untuk memotong stok.
                </div>
            @elseif ($jadwalCatering->isConfirmed())
                <div class="rounded border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800">
                    Jadwal sudah confirmed. Tahap berikutnya adalah input realisasi pemakaian bahan dan penyelesaian jadwal agar stok akhir disesuaikan.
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
                    <div class="font-semibold">Sebagian realisasi membutuhkan stok tambahan sebelum jadwal selesai.</div>
                    <ul class="mt-2 list-disc list-inside space-y-1">
                        @foreach ($adjustmentWarningItems as $item)
                            <li>{{ $item['nama_barang'] }} masih kurang {{ $item['adjustment_shortage_qty'] }}{{ $item['satuan'] ? ' ' . $item['satuan'] : '' }}</li>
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
                                <div class="text-xs text-gray-500">Lokasi Pengiriman</div>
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
                            <div>
                                <div class="text-xs text-gray-500">Total Menu</div>
                                <div class="text-base font-semibold">{{ $jadwalCatering->jadwalMenus->count() }}</div>
                            </div>
                            <div>
                                <div class="text-xs text-gray-500">Total Pax</div>
                                <div class="text-base font-semibold">{{ $jadwalCatering->porsi }}</div>
                            </div>
                            <div class="md:col-span-2">
                                <div class="text-xs text-gray-500">Catatan</div>
                                <div class="text-sm whitespace-pre-line text-gray-700">{{ $jadwalCatering->catatan ?: '-' }}</div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('jadwal-catering.estimasi', $jadwalCatering) }}" class="inline-flex items-center rounded-md border border-sky-200 bg-sky-50 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-sky-700 hover:bg-sky-100">
                                Lihat Estimasi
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
                                @if ($jadwalCatering->isDraft())
                                    <a href="{{ route('jadwal-catering.edit', $jadwalCatering) }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50">
                                        Edit Jadwal
                                    </a>
                                @endif
                            @endcan
                        </div>
                    </div>
                </div>
            </div>

            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                <div class="border-b border-gray-200 px-6 py-4">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h3 class="text-base font-semibold text-gray-900">Menu Dalam Jadwal</h3>
                            <p class="text-sm text-gray-500">Setiap jadwal bisa memiliki banyak menu dan bahan yang berbeda.</p>
                        </div>
                        @if ($jadwalCatering->isDraft() && auth()->user()?->can('manage-catering'))
                            <a href="{{ route('jadwal-catering.menus.create', $jadwalCatering) }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-900">+ Tambah menu</a>
                        @endif
                    </div>
                </div>

                <div class="space-y-4 p-6">
                    @forelse ($jadwalCatering->jadwalMenus as $jadwalMenu)
                        <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                                <div>
                                    <div class="text-lg font-semibold text-gray-900">{{ $jadwalMenu->displayName() }}</div>
                                    <div class="mt-1 text-sm text-gray-500">
                                        Pax aktual: {{ $jadwalMenu->jumlah_pax }}@if ($jadwalMenu->displayCategory()) | Kategori lama: {{ $jadwalMenu->displayCategory() }} @endif
                                    </div>
                                    @if ($jadwalMenu->catatan)
                                        <div class="mt-2 text-sm whitespace-pre-line text-gray-700">{{ $jadwalMenu->catatan }}</div>
                                    @endif
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    @can('estimate-catering')
                                        @if ($jadwalCatering->isDraft())
                                            <a href="{{ route('jadwal-catering.bahan.create', [$jadwalCatering, $jadwalMenu]) }}" class="text-sm text-sky-700 hover:text-sky-900">+ Tambah bahan</a>
                                        @endif
                                    @endcan
                                    @can('manage-catering')
                                        @if ($jadwalCatering->isDraft())
                                            <a href="{{ route('jadwal-catering.menus.edit', [$jadwalCatering, $jadwalMenu]) }}" class="text-sm text-gray-700 hover:text-gray-900">Edit Menu</a>
                                            <form action="{{ route('jadwal-catering.menus.destroy', [$jadwalCatering, $jadwalMenu]) }}" method="POST" onsubmit="return confirm('Hapus menu ini dari jadwal?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-sm text-red-600 hover:text-red-800">Hapus</button>
                                            </form>
                                        @endif
                                    @endcan
                                </div>
                            </div>

                            <div class="mt-4 overflow-x-auto rounded-lg border border-gray-200 bg-white">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-4 py-2 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Bahan</th>
                                            <th class="px-4 py-2 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Estimasi</th>
                                            <th class="px-4 py-2 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Realisasi</th>
                                            <th class="px-4 py-2 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Catatan</th>
                                            <th class="px-4 py-2 text-right text-xs font-medium uppercase tracking-wider text-gray-500">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200 bg-white">
                                        @forelse ($jadwalMenu->bahans as $bahan)
                                            <tr>
                                                <td class="px-4 py-2 text-sm text-gray-900">
                                                    @if ($bahan->usesMasterBarang())
                                                        <div>{{ $bahan->materialLabel() }}</div>
                                                        <div class="text-xs text-gray-500">Stok saat ini: {{ $bahan->barang->stok }}{{ $bahan->satuan ? ' ' . $bahan->satuan : ($bahan->barang->satuan ? ' ' . $bahan->barang->satuan : '') }}</div>
                                                    @else
                                                        <div>{{ $bahan->materialLabel() }}</div>
                                                        <div class="text-xs text-amber-600">Belum terhubung ke master barang</div>
                                                    @endif
                                                </td>
                                                <td class="px-4 py-2 text-sm text-gray-700">{{ $bahan->qty_estimasi }}{{ $bahan->satuan ? ' ' . $bahan->satuan : '' }}</td>
                                                <td class="px-4 py-2 text-sm text-gray-700">
                                                    {{ $bahan->qty_realisasi !== null ? $bahan->qty_realisasi . ($bahan->satuan ? ' ' . $bahan->satuan : '') : '-' }}
                                                </td>
                                                <td class="px-4 py-2 text-sm whitespace-pre-line text-gray-700">{{ $bahan->catatan ?: '-' }}</td>
                                                <td class="px-4 py-2 text-right text-sm">
                                                    @can('estimate-catering')
                                                        <div class="flex items-center justify-end gap-2">
                                                            @if ($jadwalCatering->isDraft() || $jadwalCatering->isConfirmed())
                                                                <a href="{{ route('jadwal-catering.bahan.edit', [$jadwalCatering, $jadwalMenu, $bahan]) }}" class="text-sky-700 hover:text-sky-900">
                                                                    {{ $jadwalCatering->isDraft() ? 'Edit' : 'Isi Realisasi' }}
                                                                </a>
                                                            @else
                                                                <span class="text-gray-400">Histori final</span>
                                                            @endif
                                                            @if ($jadwalCatering->isDraft())
                                                                <form action="{{ route('jadwal-catering.bahan.destroy', [$jadwalCatering, $jadwalMenu, $bahan]) }}" method="POST" onsubmit="return confirm('Hapus bahan ini?');">
                                                                    @csrf
                                                                    @method('DELETE')
                                                                    <button type="submit" class="text-red-600 hover:text-red-800">Hapus</button>
                                                                </form>
                                                            @endif
                                                        </div>
                                                    @endcan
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
                            Belum ada menu dalam jadwal ini.
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h3 class="text-base font-semibold text-gray-900">Ringkasan Kebutuhan Bahan</h3>
                    <p class="text-sm text-gray-500">Rekap otomatis dari semua menu dalam jadwal.</p>
                </div>
                <div class="p-6">
                    @if ($materialRecap->isEmpty())
                        <div class="rounded-lg border border-dashed border-gray-300 px-6 py-8 text-center text-sm text-gray-500">
                            Belum ada rekap bahan karena menu atau bahan estimasi belum diisi.
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-2 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Barang</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Total Estimasi</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Stok</th>
                                        @if ($isPostConfirm)
                                            <th class="px-4 py-2 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Penyesuaian</th>
                                        @endif
                                        <th class="px-4 py-2 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white">
                                    @foreach ($materialRecap as $item)
                                        <tr>
                                            <td class="px-4 py-2 text-sm text-gray-900">
                                                <div>{{ $item['kode_barang'] }} - {{ $item['nama_barang'] }}</div>
                                                @if ($item['requires_mapping'])
                                                    <div class="mt-1 text-xs text-amber-600">Perlu mapping ke master barang sebelum konfirmasi stok.</div>
                                                @endif
                                                <div class="mt-1 text-xs text-gray-500">{{ $item['menu_breakdown']->implode(', ') }}</div>
                                            </td>
                                            <td class="px-4 py-2 text-sm text-gray-700">{{ $item['qty_estimasi_total'] }}{{ $item['satuan'] ? ' ' . $item['satuan'] : '' }}</td>
                                            <td class="px-4 py-2 text-sm text-gray-700">{{ $item['stok'] }}{{ $item['satuan'] ? ' ' . $item['satuan'] : '' }}</td>
                                            @if ($isPostConfirm)
                                                <td class="px-4 py-2 text-sm text-gray-700">
                                                    @if ($item['adjustment_type'] === 'pending')
                                                        Menunggu realisasi
                                                    @elseif ($item['adjustment_type'] === 'none')
                                                        Tidak ada penyesuaian
                                                    @elseif ($item['adjustment_type'] === 'return')
                                                        Kembalikan {{ $item['adjustment_qty'] }}{{ $item['satuan'] ? ' ' . $item['satuan'] : '' }}
                                                    @else
                                                        Ambil tambahan {{ $item['adjustment_qty'] }}{{ $item['satuan'] ? ' ' . $item['satuan'] : '' }}
                                                    @endif
                                                </td>
                                            @endif
                                            <td class="px-4 py-2 text-sm">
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
                        <a href="{{ route('jadwal-catering.index') }}" class="text-sm text-gray-600 hover:text-gray-900">Kembali</a>
                        <a href="{{ route('jadwal-catering.estimasi', $jadwalCatering) }}" class="text-sm text-sky-700 hover:text-sky-900">Buka Halaman Estimasi</a>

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
        </div>
    </div>
</x-app-layout>
