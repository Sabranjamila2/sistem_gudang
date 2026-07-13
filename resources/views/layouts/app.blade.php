<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&family=plus-jakarta-sans:500,600,700,800&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-slate-900">
        <div
            x-data="appLayout"
            @keydown.window.escape="closeSidebar()"
            class="min-h-screen bg-transparent"
        >
            <div class="flex min-h-screen">
                <div
                    x-cloak
                    x-show="sidebarOpen && !isDesktop"
                    x-transition.opacity.duration.200ms
                    class="fixed inset-0 z-30 bg-slate-950/30 backdrop-blur-sm lg:hidden"
                    @click="closeSidebar()"
                ></div>

                @include('layouts.navigation')

                <div class="min-h-screen min-w-0 flex-1">
                    <!-- Page Heading -->
                    @isset($header)
                        <header class="border-b border-slate-200/80 bg-white/90 shadow-sm backdrop-blur">
                            <div class="mx-auto max-w-7xl px-4 py-5 sm:px-6 lg:px-8">
                                <div class="flex items-center gap-3">
                                    <button
                                        type="button"
                                        @click="toggleSidebar()"
                                        :aria-label="isDesktop ? (sidebarCollapsed ? 'Perbesar sidebar' : 'Kecilkan sidebar') : (sidebarOpen ? 'Tutup sidebar' : 'Buka sidebar')"
                                        class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:border-amber-200 hover:text-emerald-700"
                                    >
                                        <svg x-show="!isDesktop" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M2 5.75A.75.75 0 012.75 5h14.5a.75.75 0 010 1.5H2.75A.75.75 0 012 5.75zm0 4.25a.75.75 0 01.75-.75h9.5a.75.75 0 010 1.5h-9.5A.75.75 0 012 10zm0 4.25a.75.75 0 01.75-.75h14.5a.75.75 0 010 1.5H2.75a.75.75 0 01-.75-.75z" clip-rule="evenodd" />
                                        </svg>
                                        <svg x-show="isDesktop && !sidebarCollapsed" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M12.78 14.78a.75.75 0 01-1.06 0L7.47 10.53a.75.75 0 010-1.06l4.25-4.25a.75.75 0 111.06 1.06L9.06 10l3.72 3.72a.75.75 0 010 1.06z" clip-rule="evenodd" />
                                        </svg>
                                        <svg x-show="isDesktop && sidebarCollapsed" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M7.22 14.78a.75.75 0 001.06 0l4.25-4.25a.75.75 0 000-1.06L8.28 5.22a.75.75 0 10-1.06 1.06L10.94 10l-3.72 3.72a.75.75 0 000 1.06z" clip-rule="evenodd" />
                                        </svg>
                                    </button>

                                    <div class="min-w-0 flex-1">
                                        {{ $header }}
                                    </div>
                                </div>
                            </div>
                        </header>
                    @endisset

                    <!-- Page Content -->
                    <main class="min-w-0">
                        {{ $slot }}
                    </main>
                </div>
            </div>
        </div>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script>
    (function() {
        window.addEventListener('pageshow', function (event) {
            const navigation = typeof performance.getEntriesByType === 'function'
                ? performance.getEntriesByType('navigation')[0]
                : null;
            const isHistoryNavigation = navigation && navigation.type === 'back_forward';

            if (event.persisted || isHistoryNavigation) {
                window.location.reload();
            }
        });

        const bindLogoutConfirm = () => {
            document.querySelectorAll('form.js-logout-form').forEach(form => {
                if (form.dataset.bound === '1') return;
                form.dataset.bound = '1';
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    Swal.fire({
                        title: 'Keluar dari akun?',
                        text: 'Anda yakin ingin logout sekarang?',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Ya, Logout',
                        cancelButtonText: 'Batal',
                        confirmButtonColor: '#059669',
                        cancelButtonColor: '#6b7280',
                        reverseButtons: true
                    }).then((result) => {
                        if (result.isConfirmed) {
                            form.submit();
                        }
                    });
                });
            });
        };
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', bindLogoutConfirm);
        } else {
            bindLogoutConfirm();
        }
    })();
        </script>
    </body>
</html>
