<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Jadwal Catering') }}</h2>
        <x-breadcrumbs :items="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Jadwal Catering']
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
    @endphp

    <div class="py-12">
        <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    @if (session('success'))
                        <div class="mb-4 rounded border border-green-400 bg-green-100 px-4 py-3 text-green-700">
                            {{ session('success') }}
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="mb-4 rounded border border-red-400 bg-red-100 px-4 py-3 text-red-700">
                            {{ session('error') }}
                        </div>
                    @endif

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

                    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                        <form method="GET" class="flex flex-wrap items-end gap-3">
                            <div>
                                <label class="block text-xs text-gray-500">Mulai Tanggal</label>
                                <input type="date" name="start_date" value="{{ request('start_date') }}" class="mt-1 block w-44 rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                            </div>
                            <div>
                                <label class="block text-xs text-gray-500">Sampai Tanggal</label>
                                <input type="date" name="end_date" value="{{ request('end_date') }}" class="mt-1 block w-44 rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                            </div>
                            <div>
                                <label class="block text-xs text-gray-500">Status</label>
                                <select name="status" class="mt-1 block w-44 rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                                    <option value="">Semua Status</option>
                                    <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                                    <option value="pending_approval" {{ request('status') === 'pending_approval' ? 'selected' : '' }}>Menunggu Approval</option>
                                    <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                                    <option value="confirmed" {{ request('status') === 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                                    <option value="done" {{ request('status') === 'done' ? 'selected' : '' }}>Done</option>
                                </select>
                            </div>
                            <div class="flex items-center gap-2">
                                <button class="inline-flex items-center rounded-md border border-transparent bg-emerald-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-emerald-700">
                                    Filter
                                </button>
                                <a href="{{ route('jadwal-catering.index') }}" class="text-xs text-gray-600 hover:text-gray-900">Reset</a>
                            </div>
                        </form>

                        @can('manage-catering')
                            <a href="{{ route('jadwal-catering.create') }}" class="inline-flex items-center rounded-md border border-transparent bg-emerald-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-emerald-700">
                                Tambah Jadwal
                            </a>
                        @endcan
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Tanggal</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Sesi</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Lokasi</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Menu</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Total Pax</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @forelse ($jadwals as $jadwal)
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap">{{ $jadwal->tanggal?->format('d M Y') }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap">{{ $jadwal->sesi }}</td>
                                        <td class="px-6 py-4 text-sm text-gray-700">{{ $jadwal->lokasi_pengiriman ?: '-' }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $statusStyles[$jadwal->status] ?? 'bg-gray-100 text-gray-700' }}">
                                                {{ strtoupper($jadwal->status) }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-700">
                                            <div>{{ $jadwal->menu_summary }}</div>
                                            <div class="mt-1 text-xs text-gray-400">{{ $jadwal->jadwal_menus_count }} menu tercatat</div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">{{ $jadwal->porsi }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            <div class="flex items-center justify-end gap-2">
                                                <a href="{{ route('jadwal-catering.show', $jadwal) }}" class="text-emerald-700 hover:text-emerald-900">Detail</a>
                                                <a href="{{ route('jadwal-catering.estimasi', $jadwal) }}" class="text-sky-700 hover:text-sky-900">Estimasi</a>
                                                @can('manage-catering')
                                                    @if ($jadwal->isDraft())
                                                        <a href="{{ route('jadwal-catering.edit', $jadwal) }}" class="text-gray-700 hover:text-gray-900">Edit</a>
                                                    @endif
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
