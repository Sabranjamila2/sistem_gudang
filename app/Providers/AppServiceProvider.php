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
         * Admin dan manajer boleh mengelola pengguna dari panel internal.
         */
        Gate::define('manage-users', function (User $user) {
            return in_array($user->role, [User::ROLE_ADMIN, User::ROLE_MANAGER], true);
        });

        /**
         * Gate 'manage-barang' (Manajemen Barang C-U-D)
         * Hanya user yang role-nya BUKAN 'manajer' yang boleh lolos.
         * (Artinya, 'admin' dan 'petugas' boleh lolos)
         */
        Gate::define('manage-barang', function (User $user) {
            return $user->role !== User::ROLE_MANAGER;
        });

        /**
         * Gate 'view-reports' (Laporan)
         * Hanya 'admin' dan 'manajer' yang boleh melihat/ekspor laporan.
         */
        Gate::define('view-reports', function (User $user) {
            return in_array($user->role, [User::ROLE_ADMIN, User::ROLE_MANAGER], true);
        });

        /**
         * Gate 'manage-stock' (Transaksi Stock In/Out)
         * Admin dan petugas gudang boleh melakukan transaksi stok.
         */
        Gate::define('manage-stock', function (User $user) {
            return in_array($user->role, [User::ROLE_ADMIN, User::ROLE_STAFF], true);
        });

        /**
         * Gate 'delete-stock-transactions' (Hapus transaksi stok)
         * Hanya admin yang boleh menghapus transaksi stok.
         */
        Gate::define('delete-stock-transactions', function (User $user) {
            return $user->role === User::ROLE_ADMIN;
        });

        /**
         * Gate 'view-catering' (Melihat jadwal catering)
         * Admin, manajer, dan petugas boleh melihat jadwal.
         */
        Gate::define('view-catering', function (User $user) {
            return in_array($user->role, User::ROLES, true);
        });

        /**
         * Gate 'manage-catering' (Mengelola jadwal catering)
         * Admin dan manajer boleh membuat/mengubah/menghapus jadwal.
         */
        Gate::define('manage-catering', function (User $user) {
            return in_array($user->role, [User::ROLE_ADMIN, User::ROLE_MANAGER], true);
        });

        /**
         * Gate 'estimate-catering' (Mengisi estimasi/kebutuhan bahan)
         * Admin dan petugas gudang boleh mengisi estimasi/realisasi bahan.
         */
        Gate::define('estimate-catering', function (User $user) {
            return in_array($user->role, [User::ROLE_ADMIN, User::ROLE_STAFF], true);
        });

        /**
         * Gate 'confirm-catering' (Konfirmasi pengurangan stok catering)
         * Admin dan manajer boleh mengonfirmasi jadwal catering.
         */
        Gate::define('confirm-catering', function (User $user) {
            return in_array($user->role, [User::ROLE_ADMIN, User::ROLE_MANAGER], true);
        });

        /**
         * Gate 'view-purchase-requests' (Melihat purchase request)
         * Semua role internal dapat melihat daftar purchase request/daftar belanja.
         */
        Gate::define('view-purchase-requests', function (User $user) {
            return in_array($user->role, User::ROLES, true);
        });

        /**
         * Gate 'manage-purchase-requests' (Membuat / mengubah status purchase request)
         * Hanya admin dan manajer yang boleh membuat, mengubah status,
         * dan melakukan approval purchase request.
         */
        Gate::define('manage-purchase-requests', function (User $user) {
            return in_array($user->role, [User::ROLE_ADMIN, User::ROLE_MANAGER], true);
        });
    }
}
