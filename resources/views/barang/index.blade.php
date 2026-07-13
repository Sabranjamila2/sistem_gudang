<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Data Barang') }}
        </h2>
        <x-breadcrumbs :items="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Barang']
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

                    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 mb-4">
                        <form method="GET" class="flex flex-wrap items-end gap-2">
                            <div>
                                <label class="block text-xs text-gray-500">Pencarian</label>
                                <input type="text" name="q" value="{{ request('q') }}" placeholder="Kode/Nama/Kategori" class="mt-1 block w-64 rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                            </div>
                            <div>
                                <label class="block text-xs text-gray-500">Kategori</label>
                                <select name="category" class="mt-1 block w-48 rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                                    <option value="">Semua</option>
                                    @isset($categories)
                                        @foreach ($categories as $cat)
                                            <option value="{{ $cat }}" {{ request('category')===$cat ? 'selected' : '' }}>{{ $cat }}</option>
                                        @endforeach
                                    @endisset
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs text-gray-500">Status</label>
                                <select name="status" class="mt-1 block w-44 rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm">
                                    <option value="">Semua</option>
                                    <option value="low" {{ request('status')==='low' ? 'selected' : '' }}>Stok Rendah</option>
                                    <option value="near_expiry" {{ request('status')==='near_expiry' ? 'selected' : '' }}>Hampir Kedaluwarsa (≤ {{ $nearDays ?? 14 }}h)</option>
                                </select>
                            </div>
                            <div class="flex items-center gap-2">
                                <button class="inline-flex items-center px-4 py-2 bg-emerald-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-700">Filter</button>
                                <a href="{{ route('barang.index') }}" class="text-xs text-gray-600 hover:text-gray-900">Reset</a>
                            </div>
                        </form>

                        <script>
                            document.addEventListener('DOMContentLoaded', function () {
                                var opt = document.querySelector('select[name="status"] option[value="near_expiry"]');
                                if (opt) {
                                    opt.textContent = 'Hampir Kedaluwarsa (<= {{ $nearDays ?? 14 }}h)';
                                }
                            });
                        </script>

                        @can('manage-barang')
                        <a href="{{ route('barang.create') }}" class="inline-flex items-center px-4 py-2 bg-emerald-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-700 active:bg-emerald-800 focus:outline-none focus:border-emerald-900 focus:ring ring-emerald-300 disabled:opacity-25 transition ease-in-out duration-150">
                             Tambah Barang
                        </a>
                        @endcan
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kode</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama Barang</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kategori</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stok</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Satuan</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    
                                    @can('manage-barang')
                                    <th scope="col" class="relative px-6 py-3">
                                        <span class="sr-only">Aksi</span>
                                    </th>
                                    @endcan
                                    </tr>
                            </thead>
                            
                            <tbody class="bg-white divide-y divide-gray-200">
                                @forelse ($barangs as $barang)
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap font-medium text-gray-700">{{ $barang->kode_barang }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap">{{ $barang->nama_barang }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap">{{ $barang->kategori ?: 'Tanpa Kategori' }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap">{{ $barang->stok }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap">{{ $barang->satuan }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex flex-wrap gap-1">
                                                @if($barang->min_stock !== null && $barang->stok <= $barang->min_stock)
                                                    <span class="inline-flex items-center px-2 py-0.5 text-xs font-medium rounded-md bg-yellow-100 text-yellow-700">Stok Rendah</span>
                                                @endif
                                                @if(!empty($barang->expiry_date) && \Illuminate\Support\Carbon::parse($barang->expiry_date)->between(now()->startOfDay(), now()->startOfDay()->addDays($nearDays ?? 14)))
                                                    <span class="inline-flex items-center px-2 py-0.5 text-xs font-medium rounded-md bg-yellow-100 text-yellow-700">Hampir Kedaluwarsa</span>
                                                @endif
                                                @if(empty($barang->kategori))
                                                    <span class="inline-flex items-center px-2 py-0.5 text-xs font-medium rounded-md bg-gray-100 text-gray-700">Tanpa Kategori</span>
                                                @endif
                                            </div>
                                        </td>
                                        
                                        @canany(['manage-barang','manage-stock'])
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            <div class="flex items-center justify-end gap-1.5 md:gap-2">
                                                @can('manage-barang')
                                                <x-action-link :href="route('barang.edit', $barang->id)" variant="soft-emerald" class="p-2 rounded-full ring-1 ring-emerald-200 hover:ring-emerald-300 shadow-sm hover:shadow focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400" title="Edit">
                                                    <x-slot:icon>
                                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-emerald-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M13.586 3.586a2 2 0 112.828 2.828l-8.486 8.486a2 2 0 01-.878.506l-3.004.751a.5.5 0 01-.606-.606l.751-3.004a2 2 0 01.506-.878l8.486-8.486z"/><path d="M12.586 4.586l2.828 2.828"/></svg>
                                                    </x-slot:icon>
                                                    <span class="sr-only">Edit</span>
                                                </x-action-link>
                                                <form action="{{ route('barang.destroy', $barang->id) }}" method="POST" class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                <button type="submit" class="inline-flex items-center justify-center p-2 rounded-full bg-red-50 text-red-700 border border-red-200 hover:bg-red-100" title="Arsipkan" aria-label="Arsipkan" onclick="return confirm('Barang akan diarsipkan agar histori stok tetap tersimpan. Lanjutkan?')">
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 shrink-0 text-red-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                        <path d="M6 8a1 1 0 112 0v6a1 1 0 11-2 0V8zM12 8a1 1 0 112 0v6a1 1 0 11-2 0V8z" />
                                                        <path fill-rule="evenodd" d="M4 5a1 1 0 011-1h3a1 1 0 011-1h2a1 1 0 011 1h3a1 1 0 011 1v1H4V5zm1 3h10l-.8 8a2 2 0 01-2 1.8H7.8a2 2 0 01-2-1.8L5 8z" clip-rule="evenodd" />
                                                    </svg>
                                                    <span class="sr-only">Arsipkan</span>
                                                </button>
                                                </form>
                                                @endcan
                                                @can('manage-stock')
                                                <x-action-link :href="route('transactions.in.create', ['barang_id' => $barang->id])" variant="solid-emerald" class="p-2 rounded-full" title="Barang Masuk">
                                                    <x-slot:icon>
                                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M3 3a1 1 0 011-1h6a1 1 0 010 2H6.414l8.293 8.293a1 1 0 01-1.414 1.414L5 5.414V9a1 1 0 11-2 0V3z"/><path d="M5 13a1 1 0 011 1v2h8a1 1 0 110 2H6a2 2 0 01-2-2v-2a1 1 0 011-1z"/></svg>
                                                    </x-slot:icon>
                                                    <span class="sr-only">Masuk</span>
                                                </x-action-link>
                                               <x-action-link :href="route('transactions.out.create', ['barang_id' => $barang->id])" variant="solid-emerald" class="p-2 rounded-full" title="Barang Keluar">
                                                <x-slot:icon>
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                        <path d="M11 3a1 1 0 100 2h2.586l-6.293 6.293a1 1 0 101.414 1.414L15 6.414V9a1 1 0 102 0V4a1 1 0 00-1-1h-5z" />
                                                        <path d="M5 5a2 2 0 00-2 2v8a2 2 0 002 2h8a2 2 0 002-2v-3a1 1 0 10-2 0v3H5V7h3a1 1 0 000-2H5z" />
                                                    </svg>
                                                </x-slot:icon>
                                                <span class="sr-only">Keluar</span>
                                                 </x-action-link>
                                                @endcan
                                            </div>
                                        </td>
                                        @endcanany
                                        </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-6 py-4 whitespace-nowrap text-center text-gray-500">
                                            Data barang masih kosong.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $barangs->links() }}
                    </div>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>

