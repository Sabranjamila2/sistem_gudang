<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Edit Jadwal Catering') }}</h2>
        <x-breadcrumbs :items="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Jadwal Catering', 'url' => route('jadwal-catering.index')],
            ['label' => 'Edit']
        ]" />
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    @php
                        $statusStyles = [
                            'draft' => 'bg-amber-100 text-amber-800',
                            'pending_approval' => 'bg-orange-100 text-orange-800',
                            'approved' => 'bg-teal-100 text-teal-800',
                            'confirmed' => 'bg-sky-100 text-sky-800',
                            'done' => 'bg-emerald-100 text-emerald-800',
                        ];
                    @endphp
                    <div class="mb-6 flex items-center gap-3 rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-700">
                        <span>Status saat ini:</span>
                        <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $statusStyles[$jadwalCatering->status] ?? 'bg-gray-100 text-gray-700' }}">
                            {{ strtoupper($jadwalCatering->status) }}
                        </span>
                    </div>
                    @if ($errors->any())
                        <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded" role="alert">
                            <strong class="font-bold">Oops! Terjadi kesalahan:</strong>
                            <ul class="mt-2 list-disc list-inside text-sm">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <form action="{{ route('jadwal-catering.update', $jadwalCatering->id) }}" method="POST" class="space-y-4">
                        @method('PUT')
                        @include('jadwal-catering._form', ['jadwalCatering' => $jadwalCatering])
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
