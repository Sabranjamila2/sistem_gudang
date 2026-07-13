<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Purchase Request') }}</h2>
        <x-breadcrumbs :items="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Purchase Request']
        ]" />
    </x-slot>

    @php
        $statusStyles = [
            'open' => 'bg-amber-100 text-amber-800',
            'ordered' => 'bg-sky-100 text-sky-800',
            'completed' => 'bg-emerald-100 text-emerald-800',
            'cancelled' => 'bg-gray-100 text-gray-700',
        ];
        $sourceLabels = [
            'draft_shortage' => 'Kekurangan sebelum konfirmasi',
            'adjustment_shortage' => 'Kekurangan penyesuaian realisasi',
            'manual' => 'PO Manual',
        ];
        $summaryCards = [
            [
                'label' => 'Total PR',
                'value' => $summary['total'] ?? 0,
                'classes' => 'border-emerald-100 bg-emerald-50 text-emerald-800',
            ],
            [
                'label' => 'Open',
                'value' => $summary['open'] ?? 0,
                'classes' => 'border-amber-100 bg-amber-50 text-amber-800',
            ],
            [
                'label' => 'Ordered',
                'value' => $summary['ordered'] ?? 0,
                'classes' => 'border-sky-100 bg-sky-50 text-sky-800',
            ],
            [
                'label' => 'Completed',
                'value' => $summary['completed'] ?? 0,
                'classes' => 'border-emerald-100 bg-white text-slate-800',
            ],
        ];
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

            <div class="rounded border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800">
                Purchase request terbentuk dari alur shortage bahan catering. Gunakan halaman ini untuk memantau permintaan belanja, progres pemesanan, dan status penyelesaiannya.
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
                @foreach ($summaryCards as $card)
                    <article class="rounded-xl border px-5 py-4 shadow-sm {{ $card['classes'] }}">
                        <div class="text-xs font-semibold uppercase tracking-[0.18em] opacity-70">{{ $card['label'] }}</div>
                        <div class="mt-3 text-3xl font-extrabold tracking-tight">{{ $card['value'] }}</div>
                    </article>
                @endforeach
            </div>

            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                        <form method="GET" class="flex flex-wrap items-end gap-3">
                            <div>
                                <label class="block text-xs text-gray-500">Pencarian</label>
                                <input type="text" name="q" value="{{ request('q') }}" placeholder="Nomor PR / Judul" class="mt-1 block w-64 rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                            </div>
                            <div>
                                <label class="block text-xs text-gray-500">Status</label>
                                <select name="status" class="mt-1 block w-44 rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                                    <option value="">Semua</option>
                                    @foreach ($statuses as $status)
                                        <option value="{{ $status }}" {{ request('status') === $status ? 'selected' : '' }}>{{ ucfirst($status) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs text-gray-500">Sumber</label>
                                <select name="source" class="mt-1 block w-56 rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                                    <option value="">Semua</option>
                                    @foreach ($sources as $source)
                                        <option value="{{ $source }}" {{ request('source') === $source ? 'selected' : '' }}>{{ $sourceLabels[$source] ?? $source }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="flex items-center gap-2">
                                <button class="inline-flex items-center rounded-md border border-transparent bg-emerald-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-emerald-700">
                                    Filter
                                </button>
                                <a href="{{ route('purchase-requests.index') }}" class="text-xs text-gray-600 hover:text-gray-900">Reset</a>
                            </div>
                        </form>

                        <div class="flex flex-wrap items-center gap-2">
                            @can('manage-purchase-requests')
                                <a href="{{ route('purchase-requests.create') }}" class="inline-flex items-center rounded-md border border-transparent bg-emerald-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-emerald-700">
                                    Buat PO Manual
                                </a>
                            @endcan
                            <a href="{{ route('jadwal-catering.index') }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50">
                                Lihat Jadwal Catering
                            </a>
                        </div>
                    </div>

                    <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Nomor PR</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Judul</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Jadwal</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Item</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Requester</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @forelse ($purchaseRequests as $purchaseRequest)
                                    <tr>
                                        <td class="px-6 py-4 align-top text-sm text-gray-900">
                                            <div class="font-semibold">{{ $purchaseRequest->nomor_pr ?: 'Draft' }}</div>
                                            <div class="mt-1 text-xs text-gray-400">Dibuat {{ $purchaseRequest->created_at?->format('d M Y H:i') }}</div>
                                        </td>
                                        <td class="px-6 py-4 align-top text-sm text-gray-700">
                                            <div class="font-medium text-gray-900">{{ $purchaseRequest->judul }}</div>
                                            <div class="mt-1 text-xs text-gray-400">{{ $sourceLabels[$purchaseRequest->source_context] ?? $purchaseRequest->source_context }}</div>
                                        </td>
                                        <td class="px-6 py-4 align-top text-sm text-gray-700">
                                            @if ($purchaseRequest->jadwalCatering)
                                                <div>{{ $purchaseRequest->jadwalCatering->tanggal?->format('d M Y') }} - {{ $purchaseRequest->jadwalCatering->sesi }}</div>
                                                <div class="mt-1 text-xs text-gray-400">Kebutuhan sebelum {{ $purchaseRequest->needed_at?->format('d M Y') ?: '-' }}</div>
                                            @else
                                                <div>-</div>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 align-top whitespace-nowrap">
                                            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $statusStyles[$purchaseRequest->status] ?? 'bg-gray-100 text-gray-700' }}">
                                                {{ $purchaseRequest->statusLabel() }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 align-top text-sm text-gray-700">
                                            <div>{{ $purchaseRequest->items_count }} item</div>
                                            <div class="mt-1 text-xs text-red-500">Total kurang: {{ $purchaseRequest->total_shortage_qty }}</div>
                                        </td>
                                        <td class="px-6 py-4 align-top text-sm text-gray-700">{{ $purchaseRequest->requester?->name ?: '-' }}</td>
                                        <td class="px-6 py-4 align-top text-right text-sm font-medium">
                                            <a href="{{ route('purchase-requests.show', $purchaseRequest) }}" class="text-emerald-700 hover:text-emerald-900">Detail</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-6 py-8 text-center text-sm text-gray-500">
                                            Belum ada purchase request yang tercatat.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $purchaseRequests->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
