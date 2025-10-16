<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Mengisi (seed) data awal untuk tabel 'goals'.
 * Data ini digunakan sebagai pilihan Tujuan Kesehatan saat register.
 */
    
class GoalSeeder extends Seeder
{
    /**
     * Menjalankan seeds database.
     * Memasukkan data: 'Menurunkan Berat Badan', 'Mempertahankan Berat Badan', 'Menaikkan Berat Badan'.
     */
    public function run(): void
    {
        \DB::table('goals')->insert([
            ['name' => 'Menurunkan Berat Badan'],
            ['name' => 'Mempertahankan Berat Badan'],
            ['name' => 'Menaikkan Berat Badan'],
        ]);
    }
}
