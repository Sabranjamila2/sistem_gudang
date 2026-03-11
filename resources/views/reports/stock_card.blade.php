<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Kartu Stok') }} - {{ $barang->nama_barang }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="mb-4 text-sm text-gray-600">Periode: {{ $from->format('d M Y') }} - {{ $to->format('d M Y') }}</div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tipe</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Qty</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sebelum</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sesudah</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Ref</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @forelse ($movements as $m)
                                <tr>
                                    <td class="px-4 py-2">{{ $m->occurred_at->format('d M Y H:i') }}</td>
                                    <td class="px-4 py-2">{{ strtoupper($m->type) }}</td>
                                    <td class="px-4 py-2">{{ $m->quantity }}</td>
                                    <td class="px-4 py-2">{{ $m->before_stock }}</td>
                                    <td class="px-4 py-2">{{ $m->after_stock }}</td>
                                    <td class="px-4 py-2">{{ $m->reference }}</td>
                                </tr>
                                @empty
                                <tr><td colspan="6" class="px-4 py-3 text-center text-gray-500">Belum ada pergerakan stok pada periode ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">{{ $movements->appends(request()->query())->links() }}</div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

