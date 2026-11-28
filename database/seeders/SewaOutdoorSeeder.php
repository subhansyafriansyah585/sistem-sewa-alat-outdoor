<?php

namespace Database\Seeders;

use App\Models\Equipment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SewaOutdoorSeeder extends Seeder
{
    public function run(): void
    {
        // Akun contoh untuk pengembangan lokal. Ganti password sebelum dipakai sungguhan.
        User::updateOrCreate(['email' => 'pemilik@sewa.test'], [
            'name' => 'Pemilik Usaha', 'password' => Hash::make('password'), 'role' => 'pemilik',
        ]);
        User::updateOrCreate(['email' => 'pegawai@sewa.test'], [
            'name' => 'Pegawai', 'password' => Hash::make('password'), 'role' => 'pegawai',
        ]);

        $items = [
            ['Tenda Dome Kapasitas 4', 'Tenda', 5, 75000],
            ['Carrier 60L', 'Carrier', 8, 40000],
            ['Sleeping Bag', 'Sleeping Bag', 10, 20000],
            ['Matras Gulung', 'Matras', 12, 10000],
            ['Kompor Portable', 'Alat Masak', 6, 15000],
        ];

        foreach ($items as [$name, $category, $stock, $rate]) {
            Equipment::updateOrCreate(['name' => $name], [
                'category' => $category, 'stock' => $stock, 'daily_rate' => $rate,
                'condition' => 'baik', 'is_active' => true,
            ]);
        }
    }
}
