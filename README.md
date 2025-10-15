Tentu, saya akan memperbarui *draft* `README.md` Anda. Saya akan memasukkan detail konfigurasi Laravel yang spesifik (Auth Guard, CORS, dan *routing* di `bootstrap/app.php`), serta menyusun ulang penjelasan fitur sesuai urutan alur pengguna.

Berikut adalah *draft* final `README.md` yang siap Anda gunakan:

-----

# healthy\_web API Backend

[](https://www.google.com/search?q=https://github.com/username/healthy_web)
[](https://laravel.com/)

Aplikasi **Healthy Web** adalah *backend* API berbasis Laravel yang menyediakan layanan untuk melacak dan mengelola kesehatan, nutrisi, dan aktivitas pengguna, termasuk integrasi kalkulasi nutrisi otomatis (BMR) dan fitur AI.

### ℹ️ Versi Lingkungan Pengembangan

Proyek ini telah diuji dengan konfigurasi lingkungan sebagai berikut:

| Komponen | Versi |
| :--- | :--- |
| **PHP** | 8.2.11 |
| **Laravel Installer** | 1.3.3 |
| **Composer** | 2.6.5 |

-----

## 🚀 Instalasi dan Setup Awal

### 1\. Kloning Repositori & Instalasi Dependensi

```bash
git clone https://github.com/username/healthy_web.git
cd healthy_web
composer install
```

### 2\. Konfigurasi Lingkungan

Salin `.env.example`, *generate* kunci aplikasi, dan atur detail database Anda di file `.env`:

```bash
cp .env.example .env
php artisan key:generate
```

### 3\. Migrasi Database

Jalankan migrasi untuk membuat semua tabel:

```bash
php artisan migrate
```

### 4\. Konfigurasi API & CORS

Untuk mengaktifkan otentikasi API Token dan memastikan API dapat diakses oleh *frontend* (CORS), beberapa file konfigurasi harus disesuaikan:

#### A. Konfigurasi Auth Guard (`config/auth.php`)

Tambahkan *guard* `api` dengan *driver* `token` untuk mengaktifkan mekanisme otentikasi API Token:

```php
// config/auth.php

'guards' => [
    'web' => [
        'driver' => 'session',
        'provider' => 'users',
    ],
    // Tambahkan konfigurasi 'api' ini
    'api' => [
        'driver' => 'token',
        'provider' => 'users',
        'hash' => false,
    ],
],
```

#### B. Aktivasi CORS Global (`bootstrap/app.php`)

Tambahkan `api: __DIR__.'/../routes/api.php'` pada konfigurasi *routing* dan `HandleCors::class` sebagai *global middleware* di `bootstrap/app.php` agar API dapat diakses oleh domain *frontend* yang berbeda:

```php
// bootstrap/app.php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\HandleCors; // Import HandleCors

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php', // Pastikan baris ini ada
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Prepend HandleCors agar berjalan di awal setiap request API
        $middleware->prepend(HandleCors::class); 
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // ...
    })->create();
```

> **Catatan CORS**: Untuk kustomisasi kebijakan CORS lebih lanjut, Anda dapat menjalankan *command* `php artisan vendor:publish --tag=cors` untuk memublikasikan file `config/cors.php`.

### 5\. Menjalankan Server

```bash
php artisan serve
```

-----

## 🏛️ Relasi Utama Database

Semua data (log harian, tujuan, dan resep) terikat secara eksklusif kepada satu `User` (relasi **One-to-Many**).

| Tabel Utama | Relasi Kunci | Keterangan |
| :--- | :--- | :--- |
| `users` | `1:M` | Semua data log, tujuan, resep, dan aktivitas yang dipilih terikat ke `users.id`. |
| `goals` | `M:1` ke `users` | Tujuan kesehatan spesifik per pengguna (diset saat registrasi). |
| `activities` | `M:1` ke `users` | Tingkat aktivitas yang dipilih per pengguna (diset saat registrasi). |
| `food_logs` | `M:1` ke `users` | Log Makanan Harian. Data ini menjadi bagian dari **Halaman Riwayat**. |
| `activity_logs` | `M:1` ke `users` | Log Aktivitas Harian. Data ini menjadi bagian dari **Halaman Riwayat**. |
| `smart_meals` | `M:1` ke `users` | Resep masakan yang disimpan atau dibuat (**Smart Meal**) oleh pengguna. |

-----

## 🔑 API Routes (`routes/api.php`)

Semua *endpoint* yang sensitif dilindungi oleh `ApiTokenMiddleware`.

### ApiTokenMiddleware

*Middleware* ini memverifikasi keberadaan dan keabsahan `api_token` yang dikirim melalui *header* `Authorization: Bearer <token>`.

```php
// app/Http/Middleware/ApiTokenMiddleware.php
// ...
public function handle(Request $request, Closure $next): Response
{
    $token = $request->bearerToken();
    if (!$token || ! User::where('api_token', $token)->first()) {
        return response()->json(['message' => 'Unauthorized'], 401);
    }
    return $next($request);
}
```

### Endpoint Penuh

```php
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ListController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SmartMealController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\ProfileController;
use App\Http\Middleware\ApiTokenMiddleware;

// List Global (Tidak memerlukan otentikasi)
// Digunakan untuk mengambil daftar Goal dan Activity yang tersedia saat Register
Route::prefix('list')->group(function () {
    Route::get('/activity', [ListController::class, 'activities']); 
    Route::get('/goal', [ListController::class, 'goals']);     
});

// Otentikasi (Tidak memerlukan otentikasi)
Route::post('/register', [AuthController::class, 'register'])->name('register');
Route::post('/login', [AuthController::class, 'login'])->name('login');

// Rute Terproteksi (Membutuhkan ApiTokenMiddleware)
Route::middleware(ApiTokenMiddleware::class)->group(function () {
    
    // Auth & Profile
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::put('/edit-profile', [ProfileController::class, 'update']); 
    Route::put('/profile/change-photo', [ProfileController::class, 'updatePhoto']);
    Route::put('/profile/change-password', [ProfileController::class, 'updatePassword']);

    // Dashboard & Food/Activity Log CRUD
    Route::get('/dashboard', [DashboardController::class, 'index']);

    Route::post('/dashboard/food', [DashboardController::class, 'storeFood']);
    Route::put('/dashboard/food/{idFood}', [DashboardController::class, 'updateFood']);
    Route::delete('/dashboard/food/{idFood}', [DashboardController::class, 'deleteFood']);

    Route::post('/dashboard/activities', [DashboardController::class, 'storeActivity']);
    Route::put('/dashboard/activities/{idActivity}', [DashboardController::class, 'updateActivity']);
    Route::delete('/dashboard/activities/{idActivity}', [DashboardController::class, 'deleteActivity']);

    // History
    Route::get('/history', [HistoryController::class, 'index']);      
    Route::get('/history/{id}', [HistoryController::class, 'show']);

    // Smart Meal
    Route::prefix('smart-meal')->group(function () {
        Route::get('/all', [SmartMealController::class, 'index']);
        Route::get('/{idMeal}', [SmartMealController::class, 'show']);
        Route::post('/save-meal', [SmartMealController::class, 'storeMeal']);
        Route::put('/edit-meal/{idMeal}', [SmartMealController::class, 'updateMeal']);
        Route::delete('/delete-meal/{idMeal}', [SmartMealController::class, 'destroyMeal']);
    });
});

```
-----

## 💡 Fitur Inti & Alur Pengguna

Proyek ini dirancang mengikuti alur pengguna yang terfokus pada pendaftaran yang komprehensif, pemantauan harian, dan analisis riwayat.

### 1\. Otentikasi dan Kalkulasi BMR

**(Controller: `AuthController`, Models: `User`, `ActivityModel`, `GoalModel`)**

  * **Pendaftaran (Register)**: Ini adalah langkah paling penting. Pengguna tidak hanya mendaftar, tetapi juga menginput data fisik (**Berat Badan**, **Tinggi Badan**, **Umur**), serta memilih **Goal** (tujuan, e.g., menaikkan berat badan) dan **Activity** (tingkat aktivitas, e.g., sangat aktif) yang disediakan oleh `ActivityModel` dan `GoalModel`.
  * **Kalkulasi Otomatis (BMR)**: Setelah *register*, *backend* Laravel secara otomatis menghitung **BMR (Basal Metabolic Rate)** dan **Total Kebutuhan Nutrisi Harian** (Kalori, Protein, Karbohidrat, Lemak) menggunakan rumus BMR. Hasil kalkulasi ini disimpan dan akan langsung ditampilkan di **Dashboard**.

### 2\. Dashboard

**(Controller: `DashboardController`)**

  * Setelah *login*, pengguna langsung menuju *Dashboard*.
  * **Kebutuhan Nutrisi**: Menampilkan total Kalori, Protein, Karbohidrat, dan Lemak yang harus dipenuhi hari itu, berdasarkan data kalkulasi BMR dari saat *register*.
  * **Log Harian (Activity & Food)**: Pengguna dapat menambahkan **Activity Log** dan **Food Log** yang dilakukan pada hari itu (CRUD API tersedia).
      * **Bantuan AI**: Pengisian *Activity* dan *Food Log* dapat dibantu oleh AI untuk mempermudah pencatatan.
      * **Siklus 24 Jam**: Data log yang dicatat di *Dashboard* hanya aktif selama **24 jam**. Setelah itu, log tersebut akan hilang dari *Dashboard* dan secara otomatis **diarsipkan ke Halaman Riwayat**.

### 3\. Nutrimat AI (Chatbot)

Fitur *chatbot* yang dirancang untuk edukasi nutrisi.

  * **Fungsi**: Memungkinkan pengguna untuk berinteraksi, mengobrol, dan menanyakan pertanyaan spesifik seputar kesehatan, nutrisi, atau makanan.

### 4\. Smart Meal

**(Controller: `SmartMealController`)**

Fitur untuk perencanaan makanan dan resep.

  * **Fungsi**: Digunakan untuk menyimpan, mengelola, dan menambahkan resep masakan pribadi per pengguna.
  * **Bantuan AI**: AI dapat membantu dalam proses pembuatan resep masakan baru, misalnya dengan memberikan saran bahan atau menghitung kandungan nutrisi resep tersebut.

### 5\. Halaman Riwayat

**(Controller: `HistoryController`)**

  * **Fungsi**: Halaman arsip permanen. Menyimpan semua **Activity Log** dan **Food Log** yang telah melewati batas 24 jam di *Dashboard*. Ini memungkinkan pengguna melihat tren dan performa kesehatan jangka panjang.

### 6\. Profil

**(Controller: `ProfileController`)**

  * **Fungsi**: Memungkinkan pengguna untuk melihat data profil mereka dan melakukan **Edit Profile** (memperbarui tinggi/berat, mengubah kata sandi, atau mengganti foto).

-----
