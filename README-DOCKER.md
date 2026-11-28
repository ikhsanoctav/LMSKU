# 🐳 Petunjuk Menjalankan LMSKU Menggunakan Docker

Dokumentasi ini menjelaskan langkah-langkah untuk menjalankan aplikasi **LMSKU** yang terintegrasi (Laravel 13, Inertia.js Vue 3, PostgreSQL 16, Nginx, PHP-FPM 8.4) secara terisolasi dan mudah di dalam container Docker.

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
3. Menyiapkan database PostgreSQL 16 (`lms_db`).
4. Menjalankan migrasi database lengkap (`php artisan migrate --force`).
5. Mengisi data awal (*seeders*) akun Superadmin, Admin IT/BAAK, Dosen, Mahasiswa, Roster perkuliahan, Presensi, dan Materi perkuliahan (`php artisan db:seed --force`).
6. Membuat symlink penyimpanan berkas (`php artisan storage:link --force`) dan konfigurasi Nginx langsung untuk berkas modul/tugas mahasiswa.
7. Menjalankan Nginx dan PHP-FPM di port **8000** (atau port yang ditentukan pada environment `APP_PORT`).

Setelah container aktif, buka browser Anda dan akses:
👉 **http://localhost:8000**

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

---

## 👤 3. Akun Demo & Kredensial

Setelah seeder berjalan, semua akun berikut tersedia untuk mencoba setiap peran (*role*) secara penuh.

> **Password semua akun:** `password`

### 🔑 Akun Admin & Staf

| Role | Email | Nama |
|------|-------|------|
| **Super Admin** | `superadmin@ukri.ac.id` | Super Administrator LMS |
| **Admin IT** | `admin@ukri.ac.id` | Administrator IT & BAAK |
| **Akademik (BAAK)** | `akademik@ukri.ac.id` | Staf Bagian Akademik (BAAK) |
| **Tata Usaha (TU)** | `tu@ukri.ac.id` | Staf Tata Usaha FAST |

### 🎓 Akun Dosen

| Dosen | Email | Nama Lengkap | Kelas Diampu |
|-------|-------|-------------|--------------|
| Dosen 1 | `dosen@ukri.ac.id` | Dr. Ir. H. Ahmad Fauzi, M.T. | IF-301, IF-304 |
| Dosen 2 | `dosen.siti@ukri.ac.id` | Dr. Siti Nurhaliza, S.Kom., M.Cs. | IF-402, IF-308 |
| Dosen 3 | `dosen.budi@ukri.ac.id` | Budi Hartono, S.T., M.Kom. | IF-405, IF-202 |
| Dosen 4 | `ratna.k@ukri.ac.id` | Ratna Kusumawati, S.T., M.Kom. | SI-201, SI-305 |

### 🧑‍🎓 Akun Mahasiswa

| Mahasiswa | Email | Nama | NPM |
|-----------|-------|------|-----|
| Mahasiswa 1 | `mahasiswa@ukri.ac.id` | Mahasiswa Utama LMS | 2210631170000 |
| Mahasiswa 2 | `aditya.p@mhs.ukri.ac.id` | Aditya Pratama | 2210631170001 |
| Mahasiswa 3 | `dwi.l@mhs.ukri.ac.id` | Dwi Lestari | 2210631170004 |
| Mahasiswa 4 | `gita.g@mhs.ukri.ac.id` | Gita Gutawa | 2210631170002 |
| Mahasiswa 5 | `farhan.r@mhs.ukri.ac.id` | Farhan Ramadhan | 2210631170003 |
| Mahasiswa 6 | `chairul.a@mhs.ukri.ac.id` | Chairul Anwar | 2210631170005 |
| Mahasiswa 7 | `maya.s@mhs.ukri.ac.id` | Maya Sari | 2210631170006 |

> **Catatan:** Setiap dosen hanya dapat melihat notifikasi, daftar kelas, dan data aktivitas yang terkait dengan kelas yang diampu masing-masing. Isolasi data per akun dosen sudah diterapkan penuh.
