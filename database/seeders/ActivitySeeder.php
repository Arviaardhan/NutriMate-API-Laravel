<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ActivitySeeder extends Seeder
{
    /**
     * Run the database seeds.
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
