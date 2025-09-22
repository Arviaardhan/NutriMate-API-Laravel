<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GoalSeeder extends Seeder
{
    /**
     * Run the database seeds.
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
