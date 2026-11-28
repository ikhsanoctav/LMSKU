# 🐳 Petunjuk Menjalankan LMS UKRI Menggunakan Docker

Dokumentasi ini menjelaskan langkah-langkah untuk menjalankan aplikasi **LMS UKRI (Universitas Kebangsaan Republik Indonesia)** yang terintegrasi (Laravel 13, Inertia.js Vue 3, PostgreSQL 16, Nginx, PHP-FPM 8.4) secara terisolasi dan mudah di dalam container Docker.

---

## 📋 Prasyarat
- **Docker Desktop** (atau Docker Engine + Docker Compose) sudah terpasang dan berstatus aktif (*running*).

---

## 🚀 1. Menjalankan Aplikasi Secara Penuh

Cukup jalankan satu perintah berikut di terminal root proyek:

```bash
docker compose up -d --build
```

Container akan secara otomatis:
1. Mengompilasi frontend Vue 3 + Tailwind CSS + Vite ke dalam aset statis production yang optimal.
2. Memasang seluruh dependensi PHP / Composer secara teroptimasi (`--optimize-autoloader`).
3. Menyiapkan database PostgreSQL 16 (`lms_ukri`).
4. Menjalankan migrasi database lengkap (`php artisan migrate --force`).
5. Mengisi data awal (*seeders*) akun Superadmin, Admin IT/BAAK, Dosen, Mahasiswa, Roster perkuliahan, Presensi, dan Materi perkuliahan (`php artisan db:seed --force`).
6. Membuat symlink penyimpanan berkas (`php artisan storage:link --force`) dan konfigurasi Nginx langsung untuk berkas modul/tugas mahasiswa.
7. Menjalankan Nginx dan PHP-FPM di port **8000** (atau port yang ditentukan pada environment `APP_PORT`).

Setelah container aktif, buka browser Anda dan akses:
👉 **http://localhost:8000**

---

## 🔑 Akun Bawaan (Default Credentials)

Semua akun menggunakan password default: **`password`**

| Role | Email | Password | Deskripsi |
| :--- | :--- | :--- | :--- |
| **Super Administrator** | `superadmin@ukri.ac.id` | `password` | Super Administrator (PUSDATIN UKRI) |
| **Administrator IT / BAAK** | `admin@ukri.ac.id` | `password` | Administrator BAAK & Sistem Informasi |
| **Dosen Pengampu** | `dosen@ukri.ac.id` | `password` | Dosen Teknik Informatika |
| **Mahasiswa Utama** | `mahasiswa@ukri.ac.id` | `password` | Mahasiswa Kelas Pemrograman Web |

---

## 🛠️ Perintah Pengelolaan Penting

### Melihat Status & Log Container
```bash
# Cek container yang sedang berjalan
docker compose ps

# Melihat log aplikasi & web server secara realtime
docker compose logs -f app

# Melihat log database PostgreSQL
docker compose logs -f postgres
```

### Menghentikan Container
```bash
# Matikan container tanpa menghapus database
docker compose down

# Matikan dan hapus volume database jika ingin reset data dari nol
docker compose down -v
```

### Menjalankan Perintah Artisan di Dalam Docker
```bash
# Contoh: cek status migrasi
docker compose exec app php artisan migrate:status

# Contoh: membersihkan seluruh cache aplikasi
docker compose exec app php artisan optimize:clear

# Masuk ke terminal shell container
docker compose exec app sh
```

---

## 💻 2. Menjalankan Mode Development (Live Edit)

Jika Anda ingin perubahan kode langsung terrefleksi secara dinamis dengan volume mount:

```bash
docker compose -f docker-compose.dev.yml up -d
```

---

## ⚙️ Kustomisasi Port

Jika port **8000** atau **5432** sedang dipakai oleh aplikasi lain (misalnya proyek Docker lain seperti Lalampah), Anda dapat mengubah port dengan mudah melalui file `.env`:

```env
APP_PORT=8080
FORWARD_DB_PORT=5433
```
Lalu jalankan `docker compose up -d`. Aplikasi akan dapat diakses di `http://localhost:8080`.
