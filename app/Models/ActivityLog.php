<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',          // ✅ tambahkan
        'name',
        'calories_burned',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'calories_burned' => 'integer',
    ];
}
