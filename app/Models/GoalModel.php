<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Model GoalModel
/**
 * Model untuk daftar pilihan Tujuan Kesehatan (Data Statis/Seeded) berada di folder database/seeders/GoalSeeder.php.
 *
 * @property int $id
 * @property string $name Deskripsi tujuan (e.g., 'Menurunkan Berat Badan').
 */

class GoalModel extends Model
{
    protected $table = 'goals';
}
