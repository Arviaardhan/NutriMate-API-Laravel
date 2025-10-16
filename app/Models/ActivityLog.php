<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Model untuk mencatat log aktivitas harian pengguna.
 *
 * @property int $id
 * @property int $user_id Foreign Key ke User.
 * @property string $name Nama aktivitas (e.g., Lari 30 menit).
 * @property int $calories_burned Jumlah kalori yang terbakar dari aktivitas ini.
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 *
 * @property-read \App\Models\User $user Pemilik log aktivitas ini.
 */

class ActivityLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',          
        'name',
        'calories_burned',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'calories_burned' => 'integer',
    ];
}
