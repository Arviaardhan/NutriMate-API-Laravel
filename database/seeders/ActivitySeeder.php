<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Mengisi (seed) data awal untuk tabel 'activities'.
 * Data ini digunakan sebagai pilihan Tingkat Aktivitas saat register.
 */

class ActivitySeeder extends Seeder
{
    /**
     * Menjalankan seeds database.
     * Memasukkan data: 'Tidak Aktif', 'Sedikit Aktif', 'Cukup Aktif', 'Sangat Aktif'.
     */
    public function run(): void
    {
        \DB::table('activities')->insert([
            ['name' => 'Tidak Aktif'],
            ['name' => 'Sedikit Aktif'],
            ['name' => 'Cukup Aktif'],
            ['name' => 'Sangat Aktif'],
        ]);
    }
}
