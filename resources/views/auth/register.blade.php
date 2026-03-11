<x-guest-layout>
    <div class="mb-6 text-center">
        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-gradient-to-r from-emerald-500 to-green-400 text-black text-xs font-semibold shadow-sm ring-1 ring-emerald-300/50">
            Buat Akun Baru
        </div>
        <h2 class="mt-3 text-2xl font-extrabold bg-gradient-to-r from-emerald-300 via-green-200 to-emerald-400 bg-clip-text text-transparent">Daftar Akun</h2>
        <p class="mt-1 text-sm text-emerald-100/80">Sudah punya akun? <a href="{{ route('login') }}" class="text-emerald-300 hover:text-emerald-200 font-medium">Masuk</a></p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <!-- Name -->
        <div>
            <x-input-label for="name" :value="__('Name')" class="text-emerald-100/90" />
            <x-text-input id="name" class="block mt-1 w-full bg-black/30 border-emerald-200/20 text-emerald-50 placeholder:text-gray-400 focus:border-emerald-400 focus:ring-emerald-400/70" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div class="mt-4">
            <x-input-label for="email" :value="__('Email')" class="text-emerald-100/90" />
            <x-text-input id="email" class="block mt-1 w-full bg-black/30 border-emerald-200/20 text-emerald-50 placeholder:text-gray-400 focus:border-emerald-400 focus:ring-emerald-400/70" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" class="text-emerald-100/90" />

            <x-text-input id="password" class="block mt-1 w-full bg-black/30 border-emerald-200/20 text-emerald-50 placeholder:text-gray-400 focus:border-emerald-400 focus:ring-emerald-400/70"
                            type="password"
                            name="password"
                            required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" class="text-emerald-100/90" />

            <x-text-input id="password_confirmation" class="block mt-1 w-full bg-black/30 border-emerald-200/20 text-emerald-50 placeholder:text-gray-400 focus:border-emerald-400 focus:ring-emerald-400/70"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="mt-6">
            <x-primary-button class="w-full justify-center normal-case tracking-normal bg-gradient-to-r from-emerald-600 to-green-500 hover:from-emerald-500 hover:to-green-400 text-white border-0 ring-1 ring-emerald-300/40 shadow-[0_10px_30px_-10px_rgba(16,185,129,.6)] py-3 text-sm">
                {{ __('Register') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
