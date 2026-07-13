<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Impor Bahan dari Excel') }}</h2>
        <x-breadcrumbs :items="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Transaksi', 'url' => route('transactions.index')],
            ['label' => 'Impor Excel']
        ]" />
    </x-slot>

    <div class="py-12">
        <div class="mx-auto max-w-5xl space-y-6 sm:px-6 lg:px-8">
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

            <div class="rounded border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800">
                Impor ini cocok untuk stok awal atau pembaruan massal data barang. Sistem menggunakan <code>kode_barang</code> sebagai identitas stabil untuk update dan restore data lama.
            </div>

            <div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1.1fr)_minmax(320px,420px)]">
                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                    <div class="border-b border-gray-200 px-6 py-4">
                        <h3 class="text-base font-semibold text-gray-900">Panduan Format</h3>
                        <p class="text-sm text-gray-500">Header dikenali tanpa membedakan huruf besar atau kecil.</p>
                    </div>
                    <div class="space-y-4 p-6 text-gray-900">
                        <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                            <div class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Header CSV / Excel</div>
                            <code class="mt-3 block break-all text-sm text-slate-800">kode_barang, name, category, unit, min_stock, current_stock, expiry_date</code>
                        </div>

                        <div class="grid gap-3 text-sm text-gray-600">
                            <div class="rounded-lg border border-gray-200 bg-gray-50 px-4 py-3">
                                <div class="font-medium text-gray-900">Kolom wajib</div>
                                <div class="mt-1"><code>kode_barang</code> harus selalu terisi.</div>
                            </div>
                            <div class="rounded-lg border border-gray-200 bg-gray-50 px-4 py-3">
                                <div class="font-medium text-gray-900">Perilaku update</div>
                                <div class="mt-1">Jika kode sudah ada, data barang akan diperbarui tanpa membuat duplikasi.</div>
                            </div>
                            <div class="rounded-lg border border-gray-200 bg-gray-50 px-4 py-3">
                                <div class="font-medium text-gray-900">Riwayat stok</div>
                                <div class="mt-1">Perubahan stok dari impor tetap tercatat sebagai histori pergerakan.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                    <div class="border-b border-gray-200 px-6 py-4">
                        <h3 class="text-base font-semibold text-gray-900">Upload File</h3>
                        <p class="text-sm text-gray-500">Format yang didukung: <code>.xlsx</code>, <code>.xls</code>, dan <code>.csv</code>.</p>
                    </div>
                    <div class="p-6 text-gray-900">
                        <form action="{{ route('transactions.import.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                            @csrf
                            <div>
                                <label class="block text-sm font-medium text-gray-700">File Excel</label>
                                <input type="file" name="file" accept=".xlsx,.xls,.csv" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm" required>
                            </div>

                            <div class="flex flex-wrap items-center justify-end gap-2">
                                <a href="{{ route('transactions.index') }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50">
                                    Batal
                                </a>
                                <button type="submit" class="inline-flex items-center rounded-md border border-transparent bg-emerald-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-emerald-700">
                                    Impor Data
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            @if (session('failures'))
                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                    <div class="border-b border-gray-200 px-6 py-4">
                        <h3 class="text-base font-semibold text-gray-900">Baris Gagal</h3>
                        <p class="text-sm text-gray-500">Periksa kembali data berikut sebelum impor diulang.</p>
                    </div>
                    <div class="p-6">
                        <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Baris</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Error</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white">
                                    @foreach (session('failures') as $failure)
                                        <tr>
                                            <td class="px-6 py-4 align-top text-sm font-medium text-gray-900">{{ $failure->row() }}</td>
                                            <td class="px-6 py-4 align-top text-sm text-gray-700">
                                                @foreach ($failure->errors() as $error)
                                                    <div>{{ $error }}</div>
                                                @endforeach
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
