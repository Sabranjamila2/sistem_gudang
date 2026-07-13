@php
    $mainItems = [
        [
            'label' => 'Dashboard',
            'href' => route('dashboard'),
            'active' => request()->routeIs('dashboard'),
            'visible' => true,
            'icon' => '<path fill-rule="evenodd" d="M9.664 2.53a1.5 1.5 0 012.672 0l1.07 2.166 2.39.347a1.5 1.5 0 01.832 2.558l-1.73 1.686.409 2.38a1.5 1.5 0 01-2.176 1.58L11 12.12l-2.13 1.12a1.5 1.5 0 01-2.177-1.58l.41-2.38-1.73-1.686a1.5 1.5 0 01.831-2.558l2.39-.347 1.07-2.166zM11 4.23l-.82 1.66a1.5 1.5 0 01-1.129.82l-1.833.267 1.326 1.292a1.5 1.5 0 01.431 1.327l-.313 1.826 1.64-.862a1.5 1.5 0 011.396 0l1.64.862-.313-1.826a1.5 1.5 0 01.431-1.327l1.326-1.292-1.833-.267a1.5 1.5 0 01-1.129-.82L11 4.23z" clip-rule="evenodd" />',
        ],
        [
            'label' => 'Data Barang',
            'href' => route('barang.index'),
            'active' => request()->routeIs('barang.*'),
            'visible' => true,
            'icon' => '<path d="M4.75 3A1.75 1.75 0 003 4.75v10.5C3 16.217 3.783 17 4.75 17h10.5A1.75 1.75 0 0017 15.25V4.75A1.75 1.75 0 0015.25 3H4.75zM5 6.25A.75.75 0 015.75 5.5h8.5a.75.75 0 010 1.5h-8.5A.75.75 0 015 6.25zm0 3.5a.75.75 0 01.75-.75h8.5a.75.75 0 010 1.5h-8.5A.75.75 0 015 9.75zm.75 2.75a.75.75 0 000 1.5h5.5a.75.75 0 000-1.5h-5.5z" />',
        ],
        [
            'label' => 'Jadwal Catering',
            'href' => route('jadwal-catering.index'),
            'active' => request()->routeIs('jadwal-catering.*'),
            'visible' => auth()->user()?->can('view-catering'),
            'icon' => '<path fill-rule="evenodd" d="M10 2.75A7.25 7.25 0 1020 10a7.25 7.25 0 00-10-7.25zm0 1.5a5.75 5.75 0 014.88 8.79L10.5 9.25V5.75a.75.75 0 00-1.5 0v4a.75.75 0 00.22.53l4.76 4.76A5.75 5.75 0 1110 4.25z" clip-rule="evenodd" />',
        ],
        [
            'label' => 'Purchase Request',
            'href' => route('purchase-requests.index'),
            'active' => request()->routeIs('purchase-requests.*'),
            'visible' => auth()->user()?->can('view-purchase-requests'),
            'icon' => '<path fill-rule="evenodd" d="M4.75 3A1.75 1.75 0 003 4.75v10.5C3 16.217 3.783 17 4.75 17h10.5A1.75 1.75 0 0017 15.25V7.75a.75.75 0 00-.22-.53l-3-3A.75.75 0 0013.25 4h-8.5zM12.5 4.81V7.5a.75.75 0 00.75.75h2.69L12.5 4.81zm-5 4.44a.75.75 0 000 1.5h5a.75.75 0 000-1.5h-5zm0 3a.75.75 0 000 1.5h5a.75.75 0 000-1.5h-5z" clip-rule="evenodd" />',
        ],
        [
            'label' => 'Laporan',
            'href' => route('reports.index'),
            'active' => request()->routeIs('reports.*'),
            'visible' => auth()->user()?->can('view-reports'),
            'icon' => '<path d="M4.75 3A1.75 1.75 0 003 4.75v10.5C3 16.217 3.783 17 4.75 17h10.5A1.75 1.75 0 0017 15.25V8.81a1.75 1.75 0 00-.513-1.237l-3.06-3.06A1.75 1.75 0 0012.19 4H4.75zm7.25 1.81c.05.013.097.04.134.076l2.98 2.98c.036.037.063.084.076.134H12.75a.75.75 0 01-.75-.75V4.81zM6.5 9.75A.75.75 0 017.25 9h5.5a.75.75 0 010 1.5h-5.5A.75.75 0 016.5 9.75zm0 3A.75.75 0 017.25 12h5.5a.75.75 0 010 1.5h-5.5a.75.75 0 01-.75-.75z" />',
        ],
        [
            'label' => 'Transaksi Stok',
            'href' => route('transactions.index'),
            'active' => request()->routeIs('transactions.*'),
            'visible' => auth()->user()?->can('manage-stock'),
            'icon' => '<path fill-rule="evenodd" d="M2.25 5A2.75 2.75 0 015 2.25h10A2.75 2.75 0 0117.75 5v6.586a2.75 2.75 0 01-.805 1.945l-2.414 2.414a2.75 2.75 0 01-1.945.805H5A2.75 2.75 0 012.25 14V5zm3.5 1.25a.75.75 0 000 1.5h8.5a.75.75 0 000-1.5h-8.5zm0 3.5a.75.75 0 000 1.5h5.5a.75.75 0 000-1.5h-5.5zm7.5 4.94l2.44-2.44H13.75a.5.5 0 00-.5.5v1.94z" clip-rule="evenodd" />',
        ],
        [
            'label' => 'Manajemen User',
            'href' => route('users.index'),
            'active' => request()->routeIs('users.*'),
            'visible' => auth()->user()?->can('manage-users'),
            'icon' => '<path fill-rule="evenodd" d="M10 3.5a2.75 2.75 0 100 5.5 2.75 2.75 0 000-5.5zM5.5 6.25a4.5 4.5 0 119 0 4.5 4.5 0 01-9 0zM2.75 15A3.25 3.25 0 016 11.75h8A3.25 3.25 0 0117.25 15v.25a.75.75 0 01-1.5 0V15A1.75 1.75 0 0014 13.25H6A1.75 1.75 0 004.25 15v.25a.75.75 0 01-1.5 0V15z" clip-rule="evenodd" />',
        ],
    ];

    $accountItems = [
        [
            'label' => 'Profile',
            'href' => route('profile.edit'),
            'active' => request()->routeIs('profile.*'),
            'icon' => '<path fill-rule="evenodd" d="M10 3.5a2.75 2.75 0 100 5.5 2.75 2.75 0 000-5.5zM5 13a5 5 0 1110 0v2.25a.75.75 0 01-1.5 0V13a3.5 3.5 0 00-7 0v2.25a.75.75 0 01-1.5 0V13z" clip-rule="evenodd" />',
        ],
    ];

    $linkClasses = static fn (bool $active) => $active
        ? 'bg-gradient-to-r from-emerald-50 via-white to-yellow-50 text-emerald-700 shadow-[0_16px_32px_rgba(16,185,129,0.10)] ring-1 ring-emerald-100/90'
        : 'text-slate-600 hover:bg-yellow-50/80 hover:text-slate-900 hover:shadow-sm';

    $iconClasses = static fn (bool $active) => $active
        ? 'bg-gradient-to-br from-emerald-500 via-green-500 to-amber-400 text-white shadow-lg shadow-emerald-200/80 ring-4 ring-emerald-100/80'
        : 'bg-slate-100 text-slate-500 group-hover:bg-white group-hover:text-emerald-600 group-hover:shadow-sm';
@endphp

<aside
    class="fixed inset-y-0 left-0 z-40 flex flex-col border-r border-slate-200/80 bg-white/95 shadow-2xl shadow-slate-900/10 backdrop-blur transition-[width,transform,box-shadow] duration-500 lg:sticky lg:top-0 lg:h-screen lg:shadow-none"
    style="transition-timing-function:cubic-bezier(0.22,1,0.36,1)"
    :class="isDesktop ? (sidebarCollapsed ? 'w-24 translate-x-0' : 'w-72 translate-x-0') : (sidebarOpen ? 'w-72 translate-x-0' : 'w-72 -translate-x-full')"
>
    <div
        class="border-b border-slate-200/80"
        :class="isDesktop && sidebarCollapsed ? 'flex h-28 flex-col items-center justify-center gap-3 px-2 py-3' : 'flex h-20 items-center justify-between gap-3 px-4'"
    >
        <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-3 overflow-hidden" :class="isDesktop && sidebarCollapsed ? 'justify-center' : ''">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl border border-amber-200/70 bg-white shadow-sm shadow-amber-100/60">
                <x-application-logo class="block h-8 w-auto fill-current text-amber-500" />
            </span>

            <div x-show="showSidebarLabels" x-transition.opacity.duration.150ms class="min-w-0">
                <div class="truncate text-xl font-extrabold tracking-tight text-slate-900">{{ config('app.name', 'Laravel') }}</div>
                <div class="truncate text-[11px] font-semibold uppercase tracking-[0.22em] text-slate-400">Inventory Panel</div>
            </div>
        </a>

        <button
            type="button"
            x-show="isDesktop || sidebarOpen"
            x-cloak
            x-transition.opacity.duration.180ms
            @click="toggleSidebar()"
            class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 shadow-sm transition hover:border-amber-200 hover:text-emerald-700"
            :aria-label="isDesktop ? (sidebarCollapsed ? 'Lebarkan sidebar' : 'Kecilkan sidebar') : 'Tutup sidebar'"
        >
            <svg x-show="isDesktop && !sidebarCollapsed" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M12.78 14.78a.75.75 0 01-1.06 0L7.47 10.53a.75.75 0 010-1.06l4.25-4.25a.75.75 0 111.06 1.06L9.06 10l3.72 3.72a.75.75 0 010 1.06z" clip-rule="evenodd" />
            </svg>
            <svg x-show="isDesktop && sidebarCollapsed" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M7.22 14.78a.75.75 0 001.06 0l4.25-4.25a.75.75 0 000-1.06L8.28 5.22a.75.75 0 10-1.06 1.06L10.94 10l-3.72 3.72a.75.75 0 000 1.06z" clip-rule="evenodd" />
            </svg>
            <svg x-show="!isDesktop" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M4.22 4.22a.75.75 0 011.06 0L10 8.94l4.72-4.72a.75.75 0 111.06 1.06L11.06 10l4.72 4.72a.75.75 0 11-1.06 1.06L10 11.06l-4.72 4.72a.75.75 0 11-1.06-1.06L8.94 10 4.22 5.28a.75.75 0 010-1.06z" clip-rule="evenodd" />
            </svg>
        </button>
    </div>

    <div class="flex-1 overflow-y-auto px-3 py-4">
        <div class="space-y-6">
            <section class="space-y-2">
                <div
                    x-show="showSidebarLabels"
                    x-transition.opacity.duration.150ms
                    class="px-3 text-[11px] font-semibold uppercase tracking-[0.22em] text-slate-400"
                >
                    Menu
                </div>

                <div class="space-y-1.5">
                    @foreach ($mainItems as $item)
                        @if ($item['visible'])
                            <a
                                href="{{ $item['href'] }}"
                                title="{{ $item['label'] }}"
                                @click="if (!isDesktop) closeSidebar()"
                                class="group relative flex w-full items-center gap-3 rounded-2xl px-3 py-2.5 text-[15px] font-semibold transition-all duration-300 {{ $linkClasses($item['active']) }}"
                                :class="isDesktop && sidebarCollapsed ? 'min-h-[56px] justify-center px-2 shadow-none' : 'justify-start'"
                            >
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl transition-all duration-300 {{ $iconClasses($item['active']) }}">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                        {!! $item['icon'] !!}
                                    </svg>
                                </span>

                                <span x-show="showSidebarLabels" x-transition.opacity.duration.180ms class="truncate">
                                    {{ $item['label'] }}
                                </span>

                                <span
                                    x-cloak
                                    x-show="isDesktop && sidebarCollapsed"
                                    class="pointer-events-none absolute left-full top-1/2 z-20 ml-3 -translate-y-1/2 translate-x-1 whitespace-nowrap rounded-xl border border-slate-200/10 bg-slate-950 px-3 py-2 text-xs font-semibold tracking-[0.14em] text-white opacity-0 shadow-2xl shadow-slate-950/25 transition-all duration-200 group-hover:translate-x-0 group-hover:opacity-100 group-focus-visible:translate-x-0 group-focus-visible:opacity-100"
                                >
                                    {{ $item['label'] }}
                                </span>
                            </a>
                        @endif
                    @endforeach
                </div>
            </section>

            <section class="space-y-2 border-t border-slate-200/80 pt-5">
                <div
                    x-show="showSidebarLabels"
                    x-transition.opacity.duration.150ms
                    class="px-3 text-[11px] font-semibold uppercase tracking-[0.22em] text-slate-400"
                >
                    Akun
                </div>

                <div class="space-y-1.5">
                    @foreach ($accountItems as $item)
                        <a
                            href="{{ $item['href'] }}"
                            title="{{ $item['label'] }}"
                            @click="if (!isDesktop) closeSidebar()"
                            class="group relative flex w-full items-center gap-3 rounded-2xl px-3 py-2.5 text-[15px] font-semibold transition-all duration-300 {{ $linkClasses($item['active']) }}"
                            :class="isDesktop && sidebarCollapsed ? 'min-h-[56px] justify-center px-2 shadow-none' : 'justify-start'"
                        >
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl transition-all duration-300 {{ $iconClasses($item['active']) }}">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                    {!! $item['icon'] !!}
                                </svg>
                            </span>

                            <span x-show="showSidebarLabels" x-transition.opacity.duration.180ms class="truncate">
                                {{ $item['label'] }}
                            </span>

                            <span
                                x-cloak
                                x-show="isDesktop && sidebarCollapsed"
                                class="pointer-events-none absolute left-full top-1/2 z-20 ml-3 -translate-y-1/2 translate-x-1 whitespace-nowrap rounded-xl border border-slate-200/10 bg-slate-950 px-3 py-2 text-xs font-semibold tracking-[0.14em] text-white opacity-0 shadow-2xl shadow-slate-950/25 transition-all duration-200 group-hover:translate-x-0 group-hover:opacity-100 group-focus-visible:translate-x-0 group-focus-visible:opacity-100"
                            >
                                {{ $item['label'] }}
                            </span>
                        </a>
                    @endforeach

                    <form method="POST" action="{{ route('logout') }}" class="js-logout-form">
                        @csrf
                        <button
                            type="submit"
                            title="Log Out"
                            class="group relative flex w-full items-center gap-3 rounded-2xl px-3 py-2.5 text-left text-[15px] font-semibold text-slate-600 transition-all duration-300 hover:bg-rose-50 hover:text-rose-700 hover:shadow-sm"
                            :class="isDesktop && sidebarCollapsed ? 'min-h-[56px] justify-center px-2' : 'justify-start'"
                        >
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-500 transition-all duration-300 group-hover:bg-white group-hover:text-rose-600">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M3 4.75A1.75 1.75 0 014.75 3h5.5a.75.75 0 010 1.5h-5.5a.25.25 0 00-.25.25v10.5c0 .138.112.25.25.25h5.5a.75.75 0 010 1.5h-5.5A1.75 1.75 0 013 15.25V4.75z" clip-rule="evenodd" />
                                    <path fill-rule="evenodd" d="M10.22 6.22a.75.75 0 011.06 0l3.25 3.25a.75.75 0 010 1.06l-3.25 3.25a.75.75 0 11-1.06-1.06l1.97-1.97H7.75a.75.75 0 010-1.5h4.44l-1.97-1.97a.75.75 0 010-1.06z" clip-rule="evenodd" />
                                </svg>
                            </span>

                            <span x-show="showSidebarLabels" x-transition.opacity.duration.180ms class="truncate">
                                Log Out
                            </span>

                            <span
                                x-cloak
                                x-show="isDesktop && sidebarCollapsed"
                                class="pointer-events-none absolute left-full top-1/2 z-20 ml-3 -translate-y-1/2 translate-x-1 whitespace-nowrap rounded-xl border border-slate-200/10 bg-slate-950 px-3 py-2 text-xs font-semibold tracking-[0.14em] text-white opacity-0 shadow-2xl shadow-slate-950/25 transition-all duration-200 group-hover:translate-x-0 group-hover:opacity-100 group-focus-visible:translate-x-0 group-focus-visible:opacity-100"
                            >
                                Log Out
                            </span>
                        </button>
                    </form>
                </div>
            </section>
        </div>
    </div>
</aside>
