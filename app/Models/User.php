<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Carbon\Carbon;
use App\Models\ActivityModel;
use App\Models\GoalModel;

/**
 * Model User mewakili pengguna platform.
 * Menyimpan data pribadi, otentikasi, dan hasil kalkulasi BMR/Nutrisi.
 *
 * @property int $id
 * @property string $name Nama lengkap pengguna.
 * @property string $email
 * @property string $password (Hashed)
 * @property string $jenis_kelamin Jenis kelamin (male/female).
 * @property string $tanggal_lahir
 * @property float $berat_badan Berat badan pengguna saat ini (kg).
 * @property float $tinggi_badan Tinggi badan pengguna saat ini (cm).
 * @property string|null $api_token Digunakan untuk otentikasi API Bearer Token.
 * @property int $activity_id Foreign Key ke tabel 'activities'.
 * @property int $goal_id Foreign Key ke tabel 'goals'.
 * @property string|null $profile_picture Path gambar profil.
 * @property int $umur [Appended Attribute] Umur berdasarkan tanggal_lahir.
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 *
 * @property-read \App\Models\ActivityModel $activity Tingkat aktivitas pengguna pada saat register.
 * @property-read \App\Models\GoalModel $goal Tujuan kesehatan pengguna pada saat register.
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\FoodLog> $foodLogs Log makanan milik pengguna di Dashboard.
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ActivityLog> $activityLogs Log aktivitas milik pengguna di Dashboard.
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\SmartMeal> $smartMeals Resep kustom milik pengguna.
 */

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'tanggal_lahir',
        'berat_badan',
        'tinggi_badan',
        'jenis_kelamin',
        'api_token',
        'activity_id',
        'goal_id',
        'profile_picture',  
    ];

    protected $appends = ['umur'];

    public function getUmurAttribute()
    {
        return Carbon::parse($this->tanggal_lahir)->age;
    }

    public function activity()
    {
        return $this->belongsTo(ActivityModel::class);
    }

    public function goal()
    {
        return $this->belongsTo(GoalModel::class);
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'email_verified_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
