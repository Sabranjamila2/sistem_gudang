<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Jadwal Catering') }}
        </h2>
        <x-breadcrumbs :items="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Jadwal Catering']
        ]" />
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">

                    @if (session('success'))
                        <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative" role="alert">
                            <span class="block sm:inline">{{ session('success') }}</span>
                        </div>
                    @endif

                    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between mb-4">
                        <form method="GET" class="flex flex-wrap items-end gap-3">
                            <div>
                                <label class="block text-xs text-gray-500">Mulai Tanggal</label>
                                <input type="date" name="start_date" value="{{ request('start_date') }}" class="mt-1 block w-44 rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                            </div>
                            <div>
                                <label class="block text-xs text-gray-500">Sampai Tanggal</label>
                                <input type="date" name="end_date" value="{{ request('end_date') }}" class="mt-1 block w-44 rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                            </div>
                            <div class="flex items-center gap-2">
                                <button class="inline-flex items-center px-4 py-2 bg-emerald-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-700">Filter</button>
                                <a href="{{ route('jadwal-catering.index') }}" class="text-xs text-gray-600 hover:text-gray-900">Reset</a>
                            </div>
                        </form>

                        @can('manage-catering')
                        <a href="{{ route('jadwal-catering.create') }}" class="inline-flex items-center px-4 py-2 bg-emerald-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-700">
                            Tambah Jadwal
                        </a>
                        @endcan
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sesi</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Menu</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Porsi</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kebutuhan Bahan</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Catatan</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @forelse ($jadwals as $jadwal)
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap">{{ $jadwal->tanggal?->format('d M Y') }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap">{{ $jadwal->sesi }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap">{{ $jadwal->menu }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap">{{ $jadwal->porsi }}</td>
                                        <td class="px-6 py-4 whitespace-pre-line text-sm text-gray-700">{{ $jadwal->kebutuhan_bahan ?: '-' }}</td>
                                        <td class="px-6 py-4 whitespace-pre-line text-sm text-gray-700">{{ $jadwal->catatan ?: '-' }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            <div class="flex items-center justify-end gap-2">
                                                <a href="{{ route('jadwal-catering.show', $jadwal->id) }}" class="text-emerald-700 hover:text-emerald-900 text-sm">Detail</a>
                                                @can('manage-catering')
                                                    <a href="{{ route('jadwal-catering.edit', $jadwal->id) }}" class="text-blue-600 hover:text-blue-800 text-sm">Edit</a>
                                                    <form action="{{ route('jadwal-catering.destroy', $jadwal->id) }}" method="POST" onsubmit="return confirm('Hapus jadwal ini?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="text-red-600 hover:text-red-800 text-sm">Hapus</button>
                                                    </form>
                                                @endcan
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-6 py-4 text-center text-sm text-gray-500">Belum ada jadwal catering.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $jadwals->links() }}
                    </div>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
