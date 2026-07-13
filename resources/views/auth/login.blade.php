<x-guest-layout>
    <style>
        body.login-page > div.min-h-screen {
            background: #ECFDF5 !important;
            background-image: none !important;
        }
        body.login-page .pointer-events-none { display: none !important; }
        body.login-page .bg-zinc-900\/60 {
            background-color: #ffffff !important;
            backdrop-filter: none !important;
            border-color: #D1FAE5 !important;
            box-shadow: 0 20px 60px -15px rgba(16,185,129,.15) !important;
        }
    </style>
    <script>
        document.addEventListener('DOMContentLoaded', function(){
            document.body.classList.add('login-page');
        });
    </script>
    <div class="mb-6 text-center">
        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-gradient-to-r from-emerald-500 to-green-400 text-black text-xs font-semibold shadow-sm ring-1 ring-emerald-300/50">
            Selamat Datang
        </div>
        <h2 class="mt-3 text-2xl font-extrabold text-black">Masuk ke Akun</h2>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ url()->current() }}" class="space-y-4">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" class="text-emerald-900" />
            <x-text-input id="email" class="block mt-1 w-full bg-white border-emerald-200 text-gray-900 placeholder:text-gray-500 focus:border-emerald-400 focus:ring-emerald-400/60" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" class="text-emerald-900" />

            <x-text-input id="password" class="block mt-1 w-full bg-white border-emerald-200 text-gray-900 placeholder:text-gray-500 focus:border-emerald-400 focus:ring-emerald-400/60"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded bg-white border-emerald-300 text-emerald-600 shadow-sm focus:ring-emerald-400 focus:ring-offset-0" name="remember">
                <span class="ms-2 text-sm text-emerald-700">{{ __('Remember me') }}</span>
            </label>
        </div>

        <div class="mt-6">
            <x-primary-button class="w-full justify-center normal-case tracking-normal bg-gradient-to-r from-emerald-600 to-green-500 hover:from-emerald-500 hover:to-green-400 text-white border-0 ring-1 ring-emerald-300/40 shadow-[0_10px_30px_-10px_rgba(16,185,129,.6)] py-3 text-sm">
                {{ __('Log in') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
