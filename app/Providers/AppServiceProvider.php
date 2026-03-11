<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use App\Models\User; // <--- TAMBAHKAN INI
use Illuminate\Support\Facades\Gate; // <--- TAMBAHKAN INI

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Global password rule: allow < 8 characters (min 6)
        Password::defaults(function () {
            return Password::min(6);
        });

        // --- KITA DEFINISIKAN SEMUA HAK AKSES DI SINI ---

        /**
         * Gate 'manage-users' (Manajemen User)
         * Hanya user dengan role 'admin' yang boleh lolos.
         */
        Gate::define('manage-users', function (User $user) {
            // Admin dan Manajer boleh mengelola pengguna.
            // Batasan spesifik (mis. manajer hanya boleh membuat petugas)
            // di-handle di controller.
            return in_array($user->role, ['admin', 'manajer']);
        });

        /**
         * Gate 'manage-barang' (Manajemen Barang C-U-D)
         * Hanya user yang role-nya BUKAN 'manajer' yang boleh lolos.
         * (Artinya, 'admin' dan 'petugas' boleh lolos)
         */
        Gate::define('manage-barang', function (User $user) {
            return $user->role != 'manajer';
        });

        /**
         * Gate 'view-reports' (Laporan)
         * Hanya 'admin' dan 'manajer' yang boleh melihat/ekspor laporan.
         */
        Gate::define('view-reports', function (User $user) {
            return in_array($user->role, ['admin', 'manajer']);
        });

        /**
         * Gate 'manage-stock' (Transaksi Stock In/Out)
         * Admin dan petugas gudang boleh melakukan transaksi stok.
         */
        Gate::define('manage-stock', function (User $user) {
            return in_array($user->role, ['admin', 'petugas']);
        });

        /**
         * Gate 'view-catering' (Melihat jadwal catering)
         * Admin, manajer, dan petugas boleh melihat jadwal.
         */
        Gate::define('view-catering', function (User $user) {
            return in_array($user->role, ['admin', 'manajer', 'petugas']);
        });

        /**
         * Gate 'manage-catering' (Mengelola jadwal catering)
         * Admin dan manajer boleh membuat/mengubah/menghapus jadwal.
         */
        Gate::define('manage-catering', function (User $user) {
            return in_array($user->role, ['admin', 'manajer']);
        });

        /**
         * Gate 'estimate-catering' (Mengisi estimasi/kebutuhan bahan)
         * Petugas gudang (dan role lain) boleh mengisi kebutuhan bahan.
         */
        Gate::define('estimate-catering', function (User $user) {
            return in_array($user->role, ['petugas', 'admin', 'manajer']);
        });
    }
}
