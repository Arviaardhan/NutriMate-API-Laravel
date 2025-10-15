# healthy\_web

[](https://www.google.com/search?q=https://github.com/username/healthy_web)
[](https://laravel.com/)

Aplikasi *backend* web yang dibangun menggunakan **Laravel** framework. Proyek ini berfungsi sebagai API layanan kesehatan untuk membantu pengguna dalam memantau dan mengelola tujuan kesehatan (**Goal**) dan aktivitas harian (**Activity**).

## 🚀 Instalasi dan Setup Awal

Ikuti langkah-langkah berikut untuk menjalankan proyek ini di lingkungan pengembangan lokal Anda.

### Prasyarat

Pastikan sistem Anda memiliki prasyarat berikut:

  * **PHP** (Versi yang didukung oleh Laravel 10)
  * **Composer**
  * **Database** (MySQL, PostgreSQL, atau lainnya)
  * **Git**

### 1\. Kloning Repositori

Buka terminal atau *command prompt*, lalu kloning repositori GitHub ini:

```bash
git clone https://github.com/username/healthy_web.git
cd healthy_web
```

### 2\. Instalasi Dependensi PHP

Gunakan **Composer** untuk mengunduh semua *package* dan dependensi PHP yang diperlukan proyek:

```bash
composer install
```

### 3\. Konfigurasi Lingkungan

Salin file lingkungan contoh (`.env.example`) dan buat file `.env` baru. File ini akan menyimpan konfigurasi spesifik lingkungan Anda:

```bash
cp .env.example .env
```

### 4\. Konfigurasi Kunci Aplikasi & Database

Buka file `.env` dan lakukan langkah-langkah berikut:

1.  **Generate Kunci Aplikasi**:

    ```bash
    php artisan key:generate
    ```

2.  **Konfigurasi Database**:
    Sesuaikan detail koneksi database Anda (misalnya, untuk MySQL):

    ```dotenv
    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=healthy_web_db # Ganti dengan nama database Anda
    DB_USERNAME=root         # Ganti dengan username Anda
    DB_PASSWORD=             # Ganti dengan password Anda
    ```

### 5\. Migrasi Database

Jalankan migrasi database untuk membuat semua tabel yang dibutuhkan di database Anda:

```bash
php artisan migrate
```

> **Opsional**: Jika Anda memiliki data awal yang perlu diisi, jalankan *seeder*:
>
> ```bash
> php artisan db:seed
> ```

### 6\. Menjalankan Server Pengembangan

Jalankan aplikasi dengan server pengembangan bawaan Laravel:

```bash
php artisan serve
```

Aplikasi kini dapat diakses di `http://127.0.0.1:8000` dan API sudah siap digunakan.

-----

## 🏛️ Struktur Proyek dan Komponen Inti

Proyek ini dibangun dengan fokus pada arsitektur API, di mana logika utama dikelola oleh *Controllers* yang berinteraksi dengan *Models* dan Database melalui *Migrations*.

### 1\. Modul Otentikasi (Auth)

Sistem otentikasi dikelola menggunakan token API, yang disimpan di kolom `api_token` pada tabel `users`.

| Komponen | Deskripsi |
| :--- | :--- |
| **Model** (`app/Models/User.php`) | Representasi tabel `users`. Mencakup detail seperti `api_token` dan `profile_picture`. |
| **Controller** (`app/Http/Controllers/AuthController.php`) | Menangani *endpoint* **Login** (`login`) dan **Register** (`register`), serta proses otentikasi. |
| **Migrations** | Digunakan untuk membuat tabel `users` dan menambahkan kolom `api_token` dan `profile_picture` (berdasarkan `2025_09_16_125430_add_api_token_to_users_table.php` dan `2025_09_22_200031_add_profile_picture_to_users_table.php`). |

### 2\. Data Master & Log (Goals dan Activities)

Ini adalah modul inti aplikasi untuk memantau aktivitas kesehatan pengguna.

| Komponen | Deskripsi |
| :--- | :--- |
| **Models** | `GoalModel.php`, `ActivityModel.php`, `ActivityLog.php`, `FoodLog.php`. Model-model ini mendefinisikan struktur data untuk tujuan, jenis aktivitas, log aktivitas harian, dan log asupan makanan. |
| **Controller (List)** (`app/Http/Controllers/ListController.php`) | Bertanggung jawab atas operasi CRUD untuk data master seperti **Goal** dan **Activity**. |
| **Migrations** | Skema database untuk `goals`, `activities`, `activity_logs`, dan `food_logs` (berdasarkan file seperti `2025_09_21_121944_create_goals_table.php`, dll.). |

### 3\. Modul Antarmuka dan Laporan

| Komponen | Deskripsi |
| :--- | :--- |
| **Controller (Dashboard)** (`app/Http/Controllers/DashboardController.php`) | Menyediakan *endpoint* API untuk mengambil data ringkasan, statistik, atau progres terkini untuk ditampilkan pada *dashboard* pengguna. |
| **Controller (History)** (`app/Http/Controllers/HistoryController.php`) | Mengelola *endpoint* untuk mengakses dan menampilkan riwayat aktivitas dan log pengguna, termasuk pengambilan riwayat berdasarkan ID. |
| **Controller (Profile)** (`app/Http/Controllers/ProfileController.php`) | Menangani fungsionalitas untuk melihat dan memperbarui informasi profil pengguna yang terotentikasi. |
| **Controller (Smart Meal)** (`app/Http/Controllers/SmartMealController.php`) | Berisi logika untuk fitur terkait perencanaan atau rekomendasi makanan pintar (*smart meal*). |

-----

## 🔑 API Routes (`routes/api.php`)

Semua *endpoint* API didefinisikan dalam `routes/api.php`. Sebagian besar rute dilindungi oleh *middleware* `ApiTokenMiddleware` yang memastikan setiap permintaan memiliki token otentikasi yang valid.

| Kategori | Contoh Endpoint | Controller Terkait |
| :--- | :--- | :--- |
| **Auth** | `POST /api/register`, `POST /api/login` | `AuthController` |
| **Goals** | `GET /api/goals`, `POST /api/goals` | `ListController` |
| **Activities** | `GET /api/activities`, `POST /api/activities` | `ListController` |
| **Logs** | `POST /api/activity-log`, `POST /api/food-log` | `ListController` (atau spesifik) |
| **Dashboard** | `GET /api/dashboard` | `DashboardController` |
| **History** | `GET /api/history`, `GET /api/history/{id}` | `HistoryController` |
| **Profile** | `GET /api/profile`, `POST /api/profile` | `ProfileController` |
| **Smart Meal** | `GET /api/smart-meals` | `SmartMealController` |

-----

## 🤝 Kontribusi

Selamat datang untuk semua kontribusi\! Silakan buka *issue* atau *pull request* untuk perbaikan, penambahan fitur, atau laporan *bug*.
