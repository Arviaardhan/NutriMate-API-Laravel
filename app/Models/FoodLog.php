<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Model untuk mencatat log makanan harian pengguna.
 *
 * @property int $id
 * @property int $user_id Foreign Key ke User.
 * @property string $name Nama makanan/minuman yang dikonsumsi.
 * @property int $calories Total Kalori.
 * @property int $protein Total Protein (gram).
 * @property int $carbs Total Karbohidrat (gram).
 * @property int $fat Total Lemak (gram).
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 *
 * @property-read \App\Models\User $user Pemilik log makanan ini.
 */

class FoodLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',      
        'name',
        'calories',
        'protein',
        'carbs',
        'fat',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'calories' => 'integer',
        'protein'  => 'integer',
        'carbs'    => 'integer',
        'fat'      => 'integer',
    ];
}
