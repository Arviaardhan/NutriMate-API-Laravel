<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Model untuk menyimpan resep masakan kustom (Smart Meal) per pengguna.
 *
 * @property int $id
 * @property int $user_id Foreign Key ke User.
 * @property string $recipe_name Nama resep masakan.
 * @property array $main_ingredients Daftar bahan utama (di-cast ke array/JSON).
 * @property array $additional_ingredients Daftar bahan tambahan (di-cast ke array/JSON).
 * @property array $instructions Langkah-langkah memasak (di-cast ke array/JSON).
 * @property array $nutrition Informasi nutrisi (e.g., dari AI, di-cast ke array/JSON).
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 *
 * @property-read \App\Models\User $user Pemilik resep ini.
 */

class SmartMeal extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'recipe_name',
        'main_ingredients',
        'additional_ingredients',
        'instructions',
        'nutrition'
    ];

    protected $casts = [
        'main_ingredients' => 'array',
        'additional_ingredients' => 'array',
        'instructions' => 'array',
        'nutrition' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
