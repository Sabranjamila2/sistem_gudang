<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div class="min-h-screen relative overflow-hidden flex items-center justify-center p-6 lg:p-12 bg-gradient-to-br from-emerald-950 via-emerald-900 to-teal-950">
            <div class="pointer-events-none absolute -top-32 -right-24 w-[36rem] h-[36rem] rounded-full bg-emerald-400/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-40 -left-32 w-[36rem] h-[36rem] rounded-full bg-teal-300/10 blur-3xl"></div>
            <div class="pointer-events-none absolute inset-0 [mask-image:radial-gradient(circle_at_center,black,transparent_70%)] bg-[conic-gradient(from_120deg,rgba(255,255,255,0.05),transparent_40%,rgba(255,255,255,0.05))]"></div>

            <div class="relative z-10 w-full max-w-md">
                <div class="bg-zinc-900/60 backdrop-blur-xl border border-white/10 ring-1 ring-emerald-300/20 shadow-[0_20px_60px_-15px_rgba(0,0,0,.6)] rounded-2xl p-6 md:p-8">
                    <div class="h-1 w-20 bg-gradient-to-r from-emerald-400 to-green-300 rounded-full mb-5"></div>
                    {{ $slot }}
                </div>
                <p class="mt-6 text-center text-sm text-emerald-100/60">© {{ date('Y') }} {{ config('app.name', 'Sistem Gudang') }}</p>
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
                        confirmButtonColor: '#10B981',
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
