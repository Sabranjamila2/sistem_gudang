<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&family=plus-jakarta-sans:500,600,700,800&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div class="relative flex min-h-screen items-center justify-center overflow-hidden bg-[linear-gradient(135deg,#063b2e_0%,#0a5c45_42%,#1b5d20_100%)] p-6 lg:p-12">
            <div class="pointer-events-none absolute -top-32 -right-24 h-[36rem] w-[36rem] rounded-full bg-yellow-300/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-40 -left-32 h-[36rem] w-[36rem] rounded-full bg-emerald-300/20 blur-3xl"></div>
            <div class="pointer-events-none absolute inset-0 bg-[conic-gradient(from_120deg,rgba(255,255,255,0.05),transparent_40%,rgba(255,255,255,0.05))] [mask-image:radial-gradient(circle_at_center,black,transparent_70%)]"></div>

            <div class="relative z-10 w-full max-w-md">
                <div class="rounded-2xl border border-white/10 bg-zinc-950/55 p-6 shadow-[0_20px_60px_-15px_rgba(0,0,0,.6)] ring-1 ring-yellow-300/20 backdrop-blur-xl md:p-8">
                    <div class="mb-5 h-1 w-20 rounded-full bg-gradient-to-r from-yellow-300 via-amber-300 to-emerald-300"></div>
                    {{ $slot }}
                </div>
                <p class="mt-6 text-center text-sm text-emerald-50/70">&copy; {{ date('Y') }} {{ config('app.name', 'Sistem Gudang') }}</p>
            </div>
        </div>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script>
    (function() {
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
