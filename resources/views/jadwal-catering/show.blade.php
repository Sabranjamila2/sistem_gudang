<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Detail Jadwal Catering') }}
        </h2>
        <x-breadcrumbs :items="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Jadwal Catering', 'url' => route('jadwal-catering.index')],
            ['label' => 'Detail']
        ]" />
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <div class="text-xs text-gray-500">Tanggal</div>
                            <div class="text-base font-semibold">{{ $jadwalCatering->tanggal?->format('d M Y') }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">Sesi/Waktu</div>
                            <div class="text-base font-semibold">{{ $jadwalCatering->sesi }}</div>
                        </div>
                        <div class="md:col-span-2">
                            <div class="text-xs text-gray-500">Menu</div>
                            <div class="text-base font-semibold">{{ $jadwalCatering->menu }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500">Jumlah Porsi</div>
                            <div class="text-base font-semibold">{{ $jadwalCatering->porsi }}</div>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <div class="text-xs text-gray-500">Kebutuhan Bahan</div>
                        <div class="text-sm whitespace-pre-line">{{ $jadwalCatering->kebutuhan_bahan ?: '-' }}</div>
                    </div>
                    <div class="space-y-2">
                        <div class="text-xs text-gray-500">Catatan</div>
                        <div class="text-sm whitespace-pre-line">{{ $jadwalCatering->catatan ?: '-' }}</div>
                    </div>

                    <div class="pt-4">
                        <div class="flex items-center justify-between mb-2">
                            <div class="text-sm font-semibold text-gray-800">Pemakaian Bahan (Barang Keluar)</div>
                            @can('estimate-catering')
                                <a href="{{ route('jadwal-catering.items.create', $jadwalCatering->id) }}" class="text-sm text-emerald-700 hover:text-emerald-900">+ Catat Pemakaian</a>
                            @endcan
                        </div>
                        <div class="rounded-lg border border-gray-200">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Barang</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jumlah</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Catatan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white">
                                    @forelse($jadwalCatering->items as $item)
                                        <tr>
                                            <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-700">
                                                {{ $item->occurred_at?->format('d M Y') ?? '-' }}
                                            </td>
                                            <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900">
                                                {{ $item->barang->nama_barang ?? '-' }}
                                            </td>
                                            <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900">
                                                {{ $item->quantity }}
                                            </td>
                                            <td class="px-4 py-2 text-sm text-gray-700 whitespace-pre-line">
                                                {{ $item->notes ?: '-' }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="px-4 py-3 text-center text-sm text-gray-500">Belum ada pemakaian bahan tercatat.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 pt-2">
                        <a href="{{ route('jadwal-catering.index') }}" class="text-sm text-gray-600 hover:text-gray-900">Kembali</a>
                        @can('estimate-catering')
                            <a href="{{ route('jadwal-catering.estimasi', $jadwalCatering->id) }}" class="text-sm text-emerald-700 hover:text-emerald-900">Isi/Perbarui Estimasi</a>
                        @endcan
                        @can('manage-catering')
                            <a href="{{ route('jadwal-catering.edit', $jadwalCatering->id) }}" class="text-sm text-blue-600 hover:text-blue-800">Edit</a>
                            <form action="{{ route('jadwal-catering.destroy', $jadwalCatering->id) }}" method="POST" onsubmit="return confirm('Hapus jadwal ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-sm text-red-600 hover:text-red-800">Hapus</button>
                            </form>
                        @endcan
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
