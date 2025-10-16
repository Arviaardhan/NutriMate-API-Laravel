# NutriMate-API-Laravel: Dokumentasi Teknis Backend

**NutriMate-API-Laravel** adalah *Back-End* RESTful API berbasis **Laravel** untuk platform **Nutrimate.my.id**. API ini berfungsi sebagai pusat data dan logika bisnis untuk melacak kesehatan, nutrisi, dan aktivitas pengguna, dengan fitur inti berupa kalkulasi nutrisi otomatis (BMR).

| Komponen | Versi |
| :--- | :--- |
| **PHP** | 8.2.11 |
| **Laravel Installer** | 1.3.3 |
| **Composer** | 2.6.5 |

-----

## 🚀 Setup Proyek (Untuk Pengembang)

Bagian ini memandu instalasi dan konfigurasi awal proyek.

### 1\. Kloning dan Instalasi Dependensi

Kloning repositori dan instal semua paket yang diperlukan melalui Composer.

```bash
git clone https://github.com/Arviaardhan/NutriMate-API-Laravel.git
cd NutriMate-API-Laravel
composer install
```

### 2\. Konfigurasi Lingkungan

Salin file contoh lingkungan, *generate* kunci aplikasi, dan atur kredensial database Anda di file `.env`.

```bash
cp .env.example .env
php artisan key:generate
```

#### Detail Konfigurasi Database (`.env`) 📝

Setelah menyalin `.env.example`, Anda harus mengisi variabel koneksi database. Pastikan MySQL di XAMPP Anda sudah berjalan.

```dotenv
# .env (Contoh Konfigurasi Database MySQL)

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nutrimate_db_nama
DB_USERNAME=root
DB_PASSWORD=
```

| Variabel | Deskripsi | Nilai Umum (XAMPP) |
| :--- | :--- | :--- |
| **`DB_CONNECTION`** | Tipe koneksi database yang digunakan. | `mysql` |
| **`DB_HOST`** | Host server database lokal Anda. | `127.0.0.1` atau `localhost` |
| **`DB_PORT`** | Port database. | `3306` |
| **`DB_DATABASE`** | **Nama database** yang harus Anda buat di phpMyAdmin. | *`nutrimate_db_nama`* |
| **`DB_USERNAME`** | Nama pengguna database Anda. | `root` |
| **`DB_PASSWORD`** | Kata sandi database. Kosong jika menggunakan konfigurasi default XAMPP. | (kosong) |

### 3\. Migrasi Database

Jalankan migrasi untuk membuat semua tabel:

```bash
php artisan migrate
```

### 4\. Konfigurasi API & CORS

Untuk mengaktifkan otentikasi API Token dan memastikan API dapat diakses oleh *frontend* (CORS), beberapa file konfigurasi harus disesuaikan:

#### A. Konfigurasi Auth Guard (`config/auth.php`)

Tambahkan *guard* `api` dengan *driver* **`token`** untuk mengaktifkan mekanisme otentikasi API Token:

```php
// config/auth.php - Bagian 'guards'
'guards' => [
    // ...
    'api' => [
        'driver' => 'token', // Menggunakan API Token
        'provider' => 'users',
        'hash' => false,
    ],
],
```

#### B. Aktivasi CORS Global (`bootstrap/app.php`)

Tambahkan *import* `HandleCors` dan *prepend* sebagai *global middleware* agar API dapat diakses oleh semua *Origin*. Pastikan *routing* API juga terdaftar.

```php
// bootstrap/app.php

use Illuminate\Http\Middleware\HandleCors; // Import HandleCors

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        // Pastikan baris ini ada:
        api: __DIR__.'/../routes/api.php', 
        // ...
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Prepend HandleCors agar berjalan di awal setiap request API
        $middleware->prepend(HandleCors::class); 
    })->create();
```

> **Catatan CORS**: Untuk kustomisasi kebijakan CORS lebih lanjut, Anda dapat menjalankan *command* `php artisan vendor:publish --tag=cors` untuk memublikasikan file `config/cors.php`.

### 5\. Menjalankan Server

Jalankan *server* pengembangan Laravel untuk mulai menguji *endpoint* API Anda.

```bash
php artisan serve
```

-----

## 🏛️ Desain Database (Relasi Utama)

Proyek ini menggunakan desain relasi **One-to-Many** di mana semua data pengguna (Log, Tujuan, Resep) terikat secara eksklusif kepada satu entitas **`User`**.

| Tabel Utama | Relasi Kunci | Deskripsi |
| :--- | :--- | :--- |
| **`users`** | `1:M` | Basis data pengguna. Semua data turunan terikat ke `users.id`. |
| **`goals`** | `M:1` ke `users` | Tujuan kesehatan (e.g., *maintenance*, *gain*, *loss*) per pengguna. |
| **`activities`** | `M:1` ke `users` | Tingkat aktivitas (e.g., *sedentary*, *active*) per pengguna. |
| **`food_logs`** | `M:1` ke `users` | Catatan Makanan Harian. Diarsipkan ke riwayat setelah 24 jam. |
| **`activity_logs`** | `M:1` ke `users` | Catatan Aktivitas Harian. Diarsipkan ke riwayat setelah 24 jam. |
| **`smart_meals`** | `M:1` ke `users` | Resep masakan kustom yang disimpan oleh pengguna. |

-----

## 🔑 Struktur API & Otentikasi

Semua *route* API terdaftar dalam `routes/api.php`.

### Middleware Otentikasi

Sebagian besar *endpoint* yang sensitif dilindungi oleh **`ApiTokenMiddleware`**.

**Cara Kerja `ApiTokenMiddleware`:**
Middleware ini memverifikasi keberadaan dan keabsahan `api_token` yang dikirim melalui *header*:

`Authorization: Bearer <token>`

Jika token tidak valid atau tidak ada, respons **`401 Unauthorized`** akan dikembalikan.

### Pengelompokan Endpoint

| Kategori Route | Controller Terkait | Otentikasi Diperlukan? | Fungsi Utama |
| :--- | :--- | :--- | :--- |
| `/list` | `ListController` | Tidak | Mengambil daftar *Goal* dan *Activity* yang digunakan saat registrasi. |
| `/register`, `/login` | `AuthController` | Tidak | Proses Otentikasi. *Register* juga memicu kalkulasi BMR. |
| `/logout`, `/profile` | `AuthController`, `ProfileController` | **Ya** | Mengelola sesi dan informasi profil pengguna. |
| `/dashboard` | `DashboardController` | **Ya** | Mengambil data kebutuhan nutrisi harian dan mengelola **CRUD Food/Activity Log harian**. |
| `/history` | `HistoryController` | **Ya** | Mengambil data log makanan dan aktivitas yang sudah diarsipkan. |
| `/smart-meal` | `SmartMealController` | **Ya** | Mengelola **CRUD** resep masakan pribadi. |

-----

## 💡 Fitur Inti & Alur Logika

Berikut adalah fitur utama yang didukung oleh API dan alur logika yang penting untuk dipahami.

### 1\. Otentikasi dan Kalkulasi Nutrisi (BMR)

| Alur | Controller & Logika |
| :--- | :--- |
| **Register** | `AuthController@register` |
| **Logika Inti** | Selain membuat entri `User`, *backend* melakukan **Kalkulasi Otomatis BMR** berdasarkan *data fisik* (berat, tinggi, umur) dan pilihan **Goal/Activity** pengguna. Hasilnya (total Kalori, Protein, dll.) disimpan di *database* dan menjadi referensi untuk *Dashboard*. |

### 2\. Dashboard dan Siklus Log Harian

| Alur | Controller & Logika |
| :--- | :--- |
| **Dashboard** | `DashboardController` |
| **Log Harian** | Pengguna mencatat `food_logs` dan `activity_logs`. Data ini **hanya tampil** di *Dashboard* selama **24 jam**. |
| **Arsip Otomatis** | Log yang melewati batas **24 jam** secara logika dianggap telah selesai dan akan **diarsipkan** untuk kemudian diakses melalui Halaman Riwayat. |

### 3\. Smart Meal (Resep)

| Alur | Controller & Logika |
| :--- | :--- |
| **Pengelolaan Resep** | `SmartMealController` |
| **Fungsi** | Menyediakan **CRUD** penuh bagi pengguna untuk menyimpan dan mengelola resep masakan pribadi (`smart_meals`). |

### 4\. Riwayat

| Alur | Controller & Logika |
| :--- | :--- |
| **Riwayat** | `HistoryController` |
| **Fungsi** | Menyediakan akses ke arsip permanen dari semua `food_logs` dan `activity_logs` yang telah melewati siklus 24 jam *Dashboard*. |