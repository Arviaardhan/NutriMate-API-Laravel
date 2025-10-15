<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FoodLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',      // ✅ tambahkan ini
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
