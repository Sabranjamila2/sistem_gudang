<aside class="w-64 min-h-screen bg-white dark:bg-gray-800 border-r border-gray-200 dark:border-gray-700">
    <div class="h-16 flex items-center px-4 border-b border-gray-200 dark:border-gray-700">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2">
            <x-application-logo class="block h-8 w-auto fill-current text-gray-800 dark:text-gray-200" />
            <span class="text-gray-800 dark:text-gray-200 font-semibold">{{ config('app.name','Laravel') }}</span>
        </a>
    </div>
    <nav class="p-4 space-y-1">
        @php
            $link = function($href, $active, $label) {
                $classes = $active ? 'block px-3 py-2 rounded-md bg-emerald-50 text-emerald-700 dark:bg-gray-700 dark:text-white'
                                   : 'block px-3 py-2 rounded-md text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700';
                return "<a href='{$href}' class='${classes}'>${label}</a>";
            };
        @endphp

        {!! $link(route('dashboard'), request()->routeIs('dashboard'), __('Dashboard')) !!}
        {!! $link(route('barang.index'), request()->routeIs('barang.*'), __('Data Barang')) !!}

        @if(false) {{-- Jadwal Catering disembunyikan sementara --}}
            {!! $link(route('jadwal-catering.index'), request()->routeIs('jadwal-catering.*'), __('Jadwal Catering')) !!}
        @endif

        @can('view-reports')
            {!! $link(route('reports.index'), request()->routeIs('reports.*'), __('Laporan')) !!}
        @endcan

        @can('manage-stock')
            {!! $link(route('transactions.index'), request()->routeIs('transactions.*'), __('Transaksi Stok')) !!}
        @endcan

        @can('manage-users')
            {!! $link(route('users.index'), request()->routeIs('users.*'), __('Manajemen User')) !!}
        @endcan

        <div class="pt-4 mt-4 border-t border-gray-200 dark:border-gray-700">
            <div class="px-3 py-2 text-xs uppercase text-gray-400">Akun</div>
            <a href="{{ route('profile.edit') }}" class="block px-3 py-2 rounded-md text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700">Profile</a>
            <form method="POST" action="{{ route('logout') }}" class="mt-1 js-logout-form">
                @csrf
                <button type="submit" class="w-full text-left block px-3 py-2 rounded-md text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700">Log Out</button>
            </form>
        </div>
    </nav>
</aside>
