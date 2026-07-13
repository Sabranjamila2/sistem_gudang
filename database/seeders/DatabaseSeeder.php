<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\JadwalCatering;
use App\Models\JadwalCateringMenu;
use App\Models\Menu;
use App\Models\User;
use App\Support\BarangCategory;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@sistem-gudang.test'],
            [
                'name' => 'Admin Gudang',
                'password' => Hash::make('password'),
                'role' => User::ROLE_ADMIN,
            ],
        );

        User::updateOrCreate(
            ['email' => 'manajer@sistem-gudang.test'],
            [
                'name' => 'Manajer Gudang',
                'password' => Hash::make('password'),
                'role' => User::ROLE_MANAGER,
            ],
        );

        User::updateOrCreate(
            ['email' => 'petugas@sistem-gudang.test'],
            [
                'name' => 'Petugas Gudang',
                'password' => Hash::make('password'),
                'role' => User::ROLE_STAFF,
            ],
        );

        $demoBarangs = [
            [
                'kode_barang' => 'BRG-DEMO-001',
                'nama_barang' => 'Beras Premium',
                'kategori' => BarangCategory::GROCERIES,
                'stok' => 50,
                'min_stock' => 10,
                'satuan' => 'Kg',
            ],
            [
                'kode_barang' => 'BRG-DEMO-002',
                'nama_barang' => 'Minyak Goreng',
                'kategori' => BarangCategory::GROCERIES,
                'stok' => 24,
                'min_stock' => 8,
                'satuan' => 'Liter',
            ],
            [
                'kode_barang' => 'BRG-DEMO-003',
                'nama_barang' => 'Daging Ayam Fillet',
                'kategori' => BarangCategory::DAGING_LAUK,
                'stok' => 15,
                'min_stock' => 5,
                'satuan' => 'Kg',
                'expiry_date' => now()->addDays(10)->toDateString(),
            ],
        ];

        foreach ($demoBarangs as $barang) {
            Barang::updateOrCreate(
                ['kode_barang' => $barang['kode_barang']],
                $barang,
            );
        }

        $demoMenu = Menu::updateOrCreate(
            ['nama_menu' => 'Nasi Box Demo'],
            [
                'kategori' => 'Nasi Box',
                'base_pax' => 30,
            ],
        );

        $demoSchedule = JadwalCatering::updateOrCreate(
            [
                'tanggal' => now()->addDays(2)->toDateString(),
                'sesi' => 'Siang',
            ],
            [
                'porsi' => 120,
                'catatan' => 'Data demo untuk validasi modul catering.',
            ],
        );

        JadwalCateringMenu::updateOrCreate(
            [
                'jadwal_catering_id' => $demoSchedule->id,
                'menu_id' => $demoMenu->id,
            ],
            [
                'jumlah_pax' => $demoSchedule->porsi,
            ],
        );
    }
}
