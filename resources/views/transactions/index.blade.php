<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Transaksi Stok') }}</h2>
        <x-breadcrumbs :items="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Transaksi']
        ]" />
    </x-slot>

    @php
        $typeStyles = [
            'in' => 'bg-emerald-100 text-emerald-800',
            'out' => 'bg-amber-100 text-amber-800',
            'adjustment' => 'bg-slate-100 text-slate-700',
        ];
        $typeLabels = [
            'in' => 'Masuk',
            'out' => 'Keluar',
            'adjustment' => 'Penyesuaian',
        ];
        $canDeleteStockTransactions = auth()->user()?->can('delete-stock-transactions') ?? false;
        $transactionTableColspan = $canDeleteStockTransactions ? 9 : 8;
        $summaryCards = [
            [
                'label' => 'Total Pergerakan',
                'value' => $summary['total'] ?? $movements->total(),
                'classes' => 'border-emerald-100 bg-emerald-50 text-emerald-800',
            ],
            [
                'label' => 'Barang Masuk',
                'value' => $summary['in'] ?? 0,
                'classes' => 'border-emerald-100 bg-white text-slate-800',
            ],
            [
                'label' => 'Barang Keluar',
                'value' => $summary['out'] ?? 0,
                'classes' => 'border-amber-100 bg-amber-50 text-amber-800',
            ],
            [
                'label' => 'Penyesuaian',
                'value' => $summary['adjustment'] ?? 0,
                'classes' => 'border-slate-200 bg-slate-50 text-slate-700',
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
            @if ($errors->has('delete'))
                <div class="rounded border border-red-400 bg-red-100 px-4 py-3 text-red-700">
                    {{ $errors->first('delete') }}
                </div>
            @endif

            <div class="rounded border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800">
                Modul ini dipakai untuk transaksi stok manual, melihat histori pergerakan barang, dan masuk ke proses impor stok awal atau update massal.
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
                <div class="border-b border-gray-200 px-6 py-4">
                    <div class="flex flex-col gap-3 xl:flex-row xl:items-end xl:justify-between">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('transactions.in.create') }}" class="inline-flex items-center rounded-md border border-transparent bg-emerald-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-emerald-700">
                                Barang Masuk
                            </a>
                            <a href="{{ route('transactions.out.create') }}" class="inline-flex items-center rounded-md border border-transparent bg-sky-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-sky-700">
                                Barang Keluar
                            </a>
                            @can('manage-barang')
                                <a href="{{ route('barang.create') }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50">
                                    Tambah Barang
                                </a>
                            @endcan
                            <a href="{{ route('transactions.import.create') }}" class="inline-flex items-center rounded-md border border-transparent bg-amber-500 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-amber-600">
                                Impor Excel
                            </a>
                        </div>

                        <div class="text-sm text-gray-500">
                            Menampilkan {{ $movements->count() }} data pada halaman ini dari total {{ $movements->total() }} transaksi.
                        </div>
                    </div>
                </div>

                <div class="space-y-6 p-6 text-gray-900">
                    <form method="GET" class="flex flex-wrap items-end gap-3">
                        <div>
                            <label class="block text-xs text-gray-500">Jenis</label>
                            <select name="type" class="mt-1 block w-40 rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                                <option value="">Semua</option>
                                <option value="in" {{ request('type') == 'in' ? 'selected' : '' }}>Masuk</option>
                                <option value="out" {{ request('type') == 'out' ? 'selected' : '' }}>Keluar</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500">Kategori</label>
                            <select name="category" class="mt-1 block w-52 rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                                <option value="">Semua</option>
                                @isset($categories)
                                    @foreach ($categories as $cat)
                                        <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                                    @endforeach
                                @endisset
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500">Barang</label>
                            <select name="barang_id" class="mt-1 block w-72 rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                                <option value="">Semua</option>
                                @foreach ($barangs as $barang)
                                    <option value="{{ $barang->id }}" {{ (string) request('barang_id') === (string) $barang->id ? 'selected' : '' }}>
                                        {{ $barang->kode_barang }} - {{ $barang->nama_barang }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="flex items-center gap-2">
                            <button class="inline-flex items-center rounded-md border border-transparent bg-emerald-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-emerald-700">
                                Filter
                            </button>
                            <a href="{{ route('transactions.index') }}" class="text-xs font-semibold uppercase tracking-widest text-gray-600 hover:text-gray-900">
                                Reset
                            </a>
                        </div>
                    </form>

                    <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Waktu</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Barang</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Jenis</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Qty</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Sebelum - Sesudah</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Expired Batch</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Referensi</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Oleh</th>
                                    @if ($canDeleteStockTransactions)
                                        <th class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">Aksi</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @forelse ($movements as $movement)
                                    <tr>
                                        <td class="px-6 py-4 align-top text-sm text-gray-700 whitespace-nowrap">
                                            {{ $movement->occurred_at?->format('d M Y H:i') ?: '-' }}
                                        </td>
                                        <td class="px-6 py-4 align-top text-sm text-gray-900">
                                            @if ($movement->barang)
                                                <div class="font-medium">{{ $movement->barang->kode_barang }} - {{ $movement->barang->nama_barang }}</div>
                                                @if ($movement->barang->kategori)
                                                    <div class="mt-1 text-xs text-gray-400">{{ $movement->barang->kategori }}</div>
                                                @endif
                                            @else
                                                <span class="text-red-600">Barang tidak ditemukan</span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 align-top whitespace-nowrap">
                                            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $typeStyles[$movement->type] ?? 'bg-slate-100 text-slate-700' }}">
                                                {{ $typeLabels[$movement->type] ?? strtoupper($movement->type) }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 align-top text-sm font-semibold whitespace-nowrap {{ $movement->type === 'in' ? 'text-emerald-700' : ($movement->type === 'out' ? 'text-amber-700' : 'text-slate-700') }}">
                                            {{ $movement->type === 'in' ? '+' : ($movement->type === 'out' ? '-' : '') }}{{ $movement->quantity }}
                                        </td>
                                        <td class="px-6 py-4 align-top text-sm text-gray-700 whitespace-nowrap">
                                            {{ $movement->before_stock }} -> {{ $movement->after_stock }}
                                        </td>
                                        <td class="px-6 py-4 align-top text-sm text-gray-700 whitespace-nowrap">
                                            @if ($movement->incomingExpiryDate())
                                                <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">
                                                    {{ $movement->incomingExpiryDate()->format('d M Y') }}
                                                </span>
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 align-top text-sm text-gray-700">
                                            <div>{{ $movement->reference ?: '-' }}</div>
                                            @if ($movement->displayNotes())
                                                <div class="mt-1 text-xs text-gray-400 whitespace-pre-line">{{ $movement->displayNotes() }}</div>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 align-top text-sm text-gray-700 whitespace-nowrap">
                                            {{ $movement->creator?->name ?: '-' }}
                                        </td>
                                        @if ($canDeleteStockTransactions)
                                            <td class="px-6 py-4 align-top text-right text-sm whitespace-nowrap">
                                                <form method="POST" action="{{ route('transactions.destroy', $movement) }}" onsubmit="return confirm('Hapus transaksi stok ini? Stok barang akan dikembalikan sesuai transaksi.');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-sm font-semibold text-red-600 hover:text-red-800">
                                                        Hapus
                                                    </button>
                                                </form>
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ $transactionTableColspan }}" class="px-6 py-8 text-center text-sm text-gray-500">
                                            Belum ada transaksi stok yang sesuai dengan filter ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div>
                        {{ $movements->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
