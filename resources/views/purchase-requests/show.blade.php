<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Detail Purchase Request') }}</h2>
        <x-breadcrumbs :items="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Purchase Request', 'url' => route('purchase-requests.index')],
            ['label' => $purchaseRequest->nomor_pr ?: 'Detail']
        ]" />
    </x-slot>

    @php
        $statusStyles = [
            'open' => 'bg-amber-100 text-amber-800',
            'ordered' => 'bg-sky-100 text-sky-800',
            'completed' => 'bg-emerald-100 text-emerald-800',
            'cancelled' => 'bg-gray-100 text-gray-700',
        ];
        $sourceStyles = [
            'draft_shortage' => 'bg-red-100 text-red-800',
            'adjustment_shortage' => 'bg-amber-100 text-amber-900',
            'manual' => 'bg-emerald-100 text-emerald-800',
        ];
        $sourceDescriptions = [
            'draft_shortage' => 'PR ini dibuat dari kekurangan stok sebelum jadwal catering dikonfirmasi.',
            'adjustment_shortage' => 'PR ini dibuat dari kekurangan stok tambahan saat penyesuaian realisasi bahan.',
            'manual' => 'PO ini dibuat manual tanpa AI dan tanpa sumber jadwal catering.',
        ];
        $statusDescriptions = [
            'open' => 'Purchase request masih menunggu tindak lanjut pembelian.',
            'ordered' => 'Barang sudah masuk tahap pemesanan dan menunggu kedatangan.',
            'completed' => 'Purchase request dianggap selesai dan histori siap dipakai untuk monitoring.',
            'cancelled' => 'Purchase request dibatalkan dan tidak dilanjutkan.',
        ];
        $money = static fn ($value) => $value !== null && $value !== '' ? 'Rp ' . number_format((float) $value, 0, ',', '.') : '-';
        $estimatedTotal = $supportsPricing
            ? $purchaseRequest->items->sum(fn ($item) => $item->estimated_unit_price !== null ? (float) $item->estimated_unit_price * (int) $item->qty_requested : 0)
            : 0;
        $actualTotal = $supportsPricing
            ? $purchaseRequest->items->sum(fn ($item) => $item->actual_unit_price !== null ? (float) $item->actual_unit_price * (int) ($item->qty_received ?? $item->qty_requested) : 0)
            : 0;
    @endphp

    <div class="py-12">
        <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="rounded border border-green-400 bg-green-100 px-4 py-3 text-green-700">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="rounded border border-red-400 bg-red-100 px-4 py-3 text-red-700">
                    {{ session('error') }}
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

            <div class="rounded border px-4 py-3 text-sm {{ $sourceStyles[$purchaseRequest->source_context] ?? 'border-slate-200 bg-slate-50 text-slate-700' }}">
                {{ $sourceDescriptions[$purchaseRequest->source_context] ?? 'Purchase request ini dibuat dari kebutuhan operasional.' }}
            </div>

            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div class="grid flex-1 grid-cols-1 gap-4 md:grid-cols-2">
                            <div class="min-w-0">
                                <div class="text-xs text-gray-500">Nomor PR</div>
                                <div class="break-words text-base font-semibold">{{ $purchaseRequest->nomor_pr }}</div>
                            </div>
                            <div>
                                <div class="text-xs text-gray-500">Status</div>
                                <div class="mt-1">
                                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $statusStyles[$purchaseRequest->status] ?? 'bg-gray-100 text-gray-700' }}">
                                        {{ $purchaseRequest->statusLabel() }}
                                    </span>
                                </div>
                                <div class="mt-2 text-sm text-gray-500">{{ $statusDescriptions[$purchaseRequest->status] ?? '-' }}</div>
                            </div>
                            <div class="min-w-0">
                                <div class="text-xs text-gray-500">Sumber</div>
                                <div class="mt-1">
                                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $sourceStyles[$purchaseRequest->source_context] ?? 'bg-gray-100 text-gray-700' }}">
                                        {{ $purchaseRequest->sourceLabel() }}
                                    </span>
                                </div>
                            </div>
                            <div class="min-w-0">
                                <div class="text-xs text-gray-500">Requested By</div>
                                <div class="break-words text-base font-semibold">{{ $purchaseRequest->requester?->name ?: '-' }}</div>
                            </div>
                            <div>
                                <div class="text-xs text-gray-500">Butuh Sebelum</div>
                                <div class="text-base font-semibold">{{ $purchaseRequest->needed_at?->format('d M Y') ?: '-' }}</div>
                            </div>
                            <div>
                                <div class="text-xs text-gray-500">Total Kekurangan</div>
                                <div class="text-base font-semibold">{{ $purchaseRequest->total_shortage_qty }}</div>
                            </div>
                            <div>
                                <div class="text-xs text-gray-500">Total Item</div>
                                <div class="text-base font-semibold">{{ $purchaseRequest->items->count() }}</div>
                            </div>
                            <div>
                                <div class="text-xs text-gray-500">Dibuat Pada</div>
                                <div class="text-base font-semibold">{{ $purchaseRequest->created_at?->format('d M Y H:i') ?: '-' }}</div>
                            </div>
                            <div class="md:col-span-2">
                                <div class="text-xs text-gray-500">Judul</div>
                                <div class="break-words text-base font-semibold">{{ $purchaseRequest->judul }}</div>
                            </div>
                            <div class="md:col-span-2">
                                <div class="text-xs text-gray-500">Catatan</div>
                                <div class="break-words text-sm whitespace-pre-line text-gray-700">{{ $purchaseRequest->notes ?: '-' }}</div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('purchase-requests.index') }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50">
                                Kembali
                            </a>
                            <a href="{{ route('purchase-requests.export.pdf', $purchaseRequest) }}" class="inline-flex items-center rounded-md border border-red-200 bg-red-50 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-red-700 hover:bg-red-100">
                                Download PDF
                            </a>
                            <a href="{{ route('purchase-requests.export.excel', $purchaseRequest) }}" class="inline-flex items-center rounded-md border border-emerald-200 bg-emerald-50 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-emerald-700 hover:bg-emerald-100">
                                Download Excel
                            </a>
                            @if ($purchaseRequest->jadwalCatering)
                                <a href="{{ route('jadwal-catering.show', $purchaseRequest->jadwalCatering) }}" class="inline-flex items-center rounded-md border border-sky-200 bg-sky-50 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-sky-700 hover:bg-sky-100">
                                    Lihat Jadwal Catering
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div
                x-data="{ showStatusEditor: {{ $errors->any() ? 'true' : 'false' }} }"
                class="space-y-6 2xl:grid 2xl:grid-cols-[minmax(0,1.65fr)_minmax(320px,380px)] 2xl:items-start 2xl:gap-6 2xl:space-y-0"
            >
                @if ($purchaseRequest->jadwalCatering)
                    <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div class="border-b border-gray-200 px-6 py-4">
                            <h3 class="text-base font-semibold text-gray-900">Referensi Jadwal Catering</h3>
                            <p class="text-sm text-gray-500">Konteks jadwal yang memicu purchase request ini.</p>
                        </div>
                        <div class="p-6 text-gray-900">
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <div class="text-xs text-gray-500">Tanggal</div>
                                    <div class="text-base font-semibold">{{ $purchaseRequest->jadwalCatering->tanggal?->format('d M Y') }}</div>
                                </div>
                                <div>
                                    <div class="text-xs text-gray-500">Sesi</div>
                                    <div class="text-base font-semibold">{{ $purchaseRequest->jadwalCatering->sesi }}</div>
                                </div>
                                <div>
                                    <div class="text-xs text-gray-500">Lokasi</div>
                                    <div class="text-base font-semibold">{{ $purchaseRequest->jadwalCatering->lokasi_pengiriman ?: '-' }}</div>
                                </div>
                                <div>
                                    <div class="text-xs text-gray-500">Status Jadwal</div>
                                    <div class="text-base font-semibold uppercase">{{ $purchaseRequest->jadwalCatering->status }}</div>
                                </div>
                                <div class="md:col-span-2">
                                    <div class="text-xs text-gray-500">Ringkasan Menu</div>
                                    <div class="text-sm whitespace-pre-line text-gray-700">{{ $purchaseRequest->jadwalCatering->menu_summary }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div class="border-b border-gray-200 px-6 py-4">
                            <h3 class="text-base font-semibold text-gray-900">Referensi Jadwal Catering</h3>
                            <p class="text-sm text-gray-500">Data jadwal asal tidak tersedia lagi.</p>
                        </div>
                        <div class="p-6 text-sm text-gray-500">
                            Jadwal catering asal purchase request ini tidak ditemukan atau sudah tidak tersedia.
                        </div>
                    </div>
                @endif

                @can('manage-purchase-requests')
                    <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div class="flex items-center justify-between gap-3 border-b border-gray-200 px-6 py-4">
                            <div>
                                <h3 class="text-base font-semibold text-gray-900">Update Status</h3>
                                <p class="text-sm text-gray-500">Gunakan bila purchase request sudah dipesan, selesai, atau dibatalkan.</p>
                            </div>
                            <button
                                type="button"
                                @click="showStatusEditor = !showStatusEditor"
                                class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 transition hover:bg-gray-50"
                                x-text="showStatusEditor ? 'Tutup Form' : 'Buka Form'"
                            ></button>
                        </div>

                        <div x-cloak x-show="showStatusEditor" x-transition.opacity.duration.180ms class="p-6 text-gray-900">
                            <form action="{{ route('purchase-requests.update', $purchaseRequest) }}" method="POST" class="space-y-4">
                                @csrf
                                @method('PUT')
                                <div>
                                    <label for="status" class="block text-sm font-medium text-gray-700">Status</label>
                                    <select name="status" id="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                                        @foreach ($statuses as $status)
                                            <option value="{{ $status }}" {{ old('status', $purchaseRequest->status) === $status ? 'selected' : '' }}>
                                                {{ ucfirst($status) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="notes" class="block text-sm font-medium text-gray-700">Catatan</label>
                                    <textarea name="notes" id="notes" rows="4" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">{{ old('notes', $purchaseRequest->notes) }}</textarea>
                                </div>
                                @if ($supportsQtyReceived && $purchaseRequest->status !== 'completed')
                                    <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-4">
                                        <div class="text-sm font-semibold text-emerald-900">Qty Aktual Diterima</div>
                                        <div class="mt-1 text-xs text-emerald-700">Isi jumlah barang yang benar-benar diterima. Angka ini yang akan menambah stok saat status disimpan sebagai completed.</div>
                                        <div class="mt-4 space-y-3">
                                            @foreach ($purchaseRequest->items as $item)
                                                @if ($item->barang_id)
                                                    <div class="grid grid-cols-1 gap-2 md:grid-cols-[minmax(0,1fr)_120px] md:items-center">
                                                        <div class="text-sm text-gray-800">
                                                            <div class="font-medium">{{ $item->itemLabel() }}</div>
                                                            <div class="text-xs text-gray-500">Diminta: {{ $item->qty_requested }}{{ $item->satuan ? ' ' . $item->satuan : '' }}</div>
                                                        </div>
                                                        <input type="number" min="0" name="received_quantities[{{ $item->id }}]" value="{{ old('received_quantities.'.$item->id, $item->qty_received ?? $item->qty_requested) }}" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                                                    </div>
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>
                                @elseif (! $supportsQtyReceived)
                                    <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                                        Qty aktual diterima belum aktif karena migration database belum dijalankan. Sementara stok masuk memakai qty diminta.
                                    </div>
                                @endif
                                <button type="submit" class="inline-flex items-center rounded-md border border-transparent bg-emerald-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-emerald-700">
                                    Simpan Update
                                </button>
                            </form>
                        </div>
                    </div>
                @endcan
            </div>

            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                <div class="border-b border-gray-200 px-6 py-4">
                    <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                        <div>
                            <h3 class="text-base font-semibold text-gray-900">Harga PO</h3>
                            <p class="text-sm text-gray-500">Harga estimasi dan harga sebenarnya bersifat opsional. Petugas gudang juga bisa mengisi bagian ini.</p>
                        </div>
                        @if ($supportsPricing)
                            <div class="grid grid-cols-1 gap-2 text-sm sm:grid-cols-2">
                                <div class="rounded-lg border border-emerald-100 bg-emerald-50 px-4 py-3">
                                    <div class="text-xs font-semibold uppercase tracking-widest text-emerald-700">Total Estimasi</div>
                                    <div class="mt-1 font-bold text-emerald-900">{{ $money($estimatedTotal) }}</div>
                                </div>
                                <div class="rounded-lg border border-sky-100 bg-sky-50 px-4 py-3">
                                    <div class="text-xs font-semibold uppercase tracking-widest text-sky-700">Total Aktual</div>
                                    <div class="mt-1 font-bold text-sky-900">{{ $money($actualTotal) }}</div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="p-6">
                    @if ($supportsPricing)
                        <form action="{{ route('purchase-requests.costs.update', $purchaseRequest) }}" method="POST" class="space-y-4">
                            @csrf
                            @method('PUT')
                            <div class="overflow-x-auto rounded-lg border border-gray-200">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Barang</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Qty</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Harga Estimasi</th>
                                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Harga Sebenarnya</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200 bg-white">
                                        @foreach ($purchaseRequest->items as $item)
                                            <tr>
                                                <td class="px-4 py-3 align-top text-sm text-gray-900">
                                                    <div class="font-medium">{{ $item->itemLabel() }}</div>
                                                    <div class="text-xs text-gray-500">{{ $item->barang?->kategori ?: 'Manual / Tanpa Kategori' }}</div>
                                                </td>
                                                <td class="px-4 py-3 align-top text-sm text-gray-700">
                                                    {{ $item->qty_requested }}{{ $item->satuan ? ' ' . $item->satuan : '' }}
                                                    @if ($supportsQtyReceived && $item->qty_received !== null)
                                                        <div class="text-xs text-gray-500">Diterima: {{ $item->qty_received }}{{ $item->satuan ? ' ' . $item->satuan : '' }}</div>
                                                    @endif
                                                </td>
                                                <td class="px-4 py-3 align-top">
                                                    <input type="number" min="0" step="0.01" name="estimated_unit_prices[{{ $item->id }}]" value="{{ old('estimated_unit_prices.'.$item->id, $item->estimated_unit_price) }}" class="block w-40 rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm" placeholder="Kosongkan">
                                                </td>
                                                <td class="px-4 py-3 align-top">
                                                    <input type="number" min="0" step="0.01" name="actual_unit_prices[{{ $item->id }}]" value="{{ old('actual_unit_prices.'.$item->id, $item->actual_unit_price) }}" class="block w-40 rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm" placeholder="Kosongkan">
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <button type="submit" class="inline-flex items-center rounded-md border border-transparent bg-emerald-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-emerald-700">
                                Simpan Harga
                            </button>
                        </form>
                    @else
                        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                            Input harga belum aktif karena migration database harga belum dijalankan.
                        </div>
                    @endif
                </div>
            </div>

            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h3 class="text-base font-semibold text-gray-900">Daftar Barang Yang Diminta</h3>
                    <p class="text-sm text-gray-500">Snapshot bahan yang kurang saat purchase request dibuat.</p>
                </div>
                <div class="p-6">
                    <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Barang</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Dibutuhkan</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Tersedia</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Kurang</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Diminta</th>
                                    @if ($supportsQtyReceived)
                                        <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Diterima</th>
                                    @endif
                                    @if ($supportsPricing)
                                        <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Harga Est.</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Harga Aktual</th>
                                    @endif
                                    <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Alasan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @forelse ($purchaseRequest->items as $item)
                                    <tr>
                                        <td class="px-4 py-3 align-top text-sm text-gray-900">
                                            <div class="font-medium">{{ $item->itemLabel() }}</div>
                                            @if ($item->barang?->kategori)
                                                <div class="mt-1 text-xs text-gray-400">{{ $item->barang->kategori }}</div>
                                            @elseif ($item->isManualItem())
                                                <div class="mt-1 text-xs text-amber-600">Belum terhubung ke master barang</div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 align-top text-sm text-gray-700">{{ $item->qty_required }}{{ $item->satuan ? ' ' . $item->satuan : '' }}</td>
                                        <td class="px-4 py-3 align-top text-sm text-gray-700">{{ $item->qty_available }}{{ $item->satuan ? ' ' . $item->satuan : '' }}</td>
                                        <td class="px-4 py-3 align-top text-sm font-semibold text-red-700">{{ $item->qty_shortage }}{{ $item->satuan ? ' ' . $item->satuan : '' }}</td>
                                        <td class="px-4 py-3 align-top text-sm text-gray-700">{{ $item->qty_requested }}{{ $item->satuan ? ' ' . $item->satuan : '' }}</td>
                                        @if ($supportsQtyReceived)
                                            <td class="px-4 py-3 align-top text-sm text-gray-700">
                                                {{ $item->qty_received !== null ? $item->qty_received : '-' }}{{ $item->qty_received !== null && $item->satuan ? ' ' . $item->satuan : '' }}
                                            </td>
                                        @endif
                                        @if ($supportsPricing)
                                            <td class="px-4 py-3 align-top text-sm text-gray-700">
                                                <div>{{ $money($item->estimated_unit_price) }}</div>
                                                @if ($item->estimated_unit_price !== null)
                                                    <div class="text-xs text-gray-500">Total: {{ $money((float) $item->estimated_unit_price * (int) $item->qty_requested) }}</div>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 align-top text-sm text-gray-700">
                                                <div>{{ $money($item->actual_unit_price) }}</div>
                                                @if ($item->actual_unit_price !== null)
                                                    <div class="text-xs text-gray-500">Total: {{ $money((float) $item->actual_unit_price * (int) ($item->qty_received ?? $item->qty_requested)) }}</div>
                                                @endif
                                            </td>
                                        @endif
                                        <td class="px-4 py-3 align-top text-sm text-gray-700">
                                            <div>{{ $item->reason ?: '-' }}</div>
                                            @if ($item->notes)
                                                <div class="mt-1 text-xs text-gray-400">{{ $item->notes }}</div>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ 6 + ($supportsQtyReceived ? 1 : 0) + ($supportsPricing ? 2 : 0) }}" class="px-4 py-8 text-center text-sm text-gray-500">
                                            Tidak ada item purchase request.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
