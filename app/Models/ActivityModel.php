<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Model ActivityModel
/**
 * Model untuk daftar pilihan Tingkat Aktivitas (Data Statis/Seeded) berada di folder database/seeders/ActivitySeeder.php.
 *
 * @property int $id
 * @property string $name Deskripsi tingkat aktivitas (e.g., 'Tidak Aktif', 'Sangat Aktif').
 */

class ActivityModel extends Model
{
    protected $table = 'activities';
}
