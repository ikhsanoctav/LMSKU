# 🎓 LMSKU - Learning Management System
### Modern & Integrated Higher Education Learning Management Platform

[![Laravel Version](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![Vue Version](https://img.shields.io/badge/Vue.js-3.x-4FC08D?style=for-the-badge&logo=vue.js&logoColor=white)](https://vuejs.org)
[![Inertia.js](https://img.shields.io/badge/Inertia.js-Modern%20Monolith-9553E9?style=for-the-badge&logo=inertia&logoColor=white)](https://inertiajs.com)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white)](https://tailwindcss.com)
[![PHP Version](https://img.shields.io/badge/PHP-8.4+-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![REST API](https://img.shields.io/badge/REST_API-SIAKAD_Integrated-0052CC?style=for-the-badge&logo=fastapi&logoColor=white)](https://laravel.com)
[![Tests Passing](https://img.shields.io/badge/Tests-78%20Passing-brightgreen?style=for-the-badge&logo=phpunit&logoColor=white)](tests)

---

## 📖 Tentang LMSKU

**LMSKU** adalah platform *Learning Management System* modern dan komprehensif yang dirancang untuk kebutuhan institusi pendidikan tinggi dan perguruan tinggi. Platform ini menghubungkan kegiatan perkuliahan daring dan luring secara terpusat, dengan integrasi REST API 2-arah ke sistem **SIAKAD** (Sistem Informasi Akademik) untuk otomatisasi data perwalian, sinkronisasi KRS mahasiswa, penjadwalan ruang perkuliahan, serta pengiriman nilai akhir semester.

Aplikasi ini menggunakan arsitektur **Single Page Application (SPA)** berbasis **Laravel + Inertia.js + Vue 3**, memberikan pengalaman pengguna yang cepat, reaktif, dan intuitif tanpa *page reload*.

---

## 📸 Tangkapan Layar (Screenshots)

Berikut adalah dokumentasi visual fitur-fitur utama sistem:

| **Portal Beranda LMSKU** | **Portal Autentikasi & Login Multi-Role** |
|:---:|:---:|
| ![Portal Beranda](docs/screenshots/01-landing-page.png) | ![Portal Login](docs/screenshots/02-portal-login.png) |
| *Halaman Beranda & Informasi Perkuliahan Terpadu* | *Sistem Otentikasi Terintegrasi untuk 5 Peran Pengguna* |

| **Dashboard Dosen Pengampu** | **Course Builder 16 Sesi Perkuliahan** |
|:---:|:---:|
| ![Dashboard Dosen](docs/screenshots/03-dashboard-dosen.png) | ![Course Builder](docs/screenshots/04-course-builder-16-pertemuan.png) |
| *Statistik Mata Kuliah, Jadwal Mengajar & Roster Kelas* | *Penyusunan 16 Sesi Lengkap dengan Slot UTS & UAS* |

| **Portal Mahasiswa & Perkuliahan** | **Monitoring Akademik BAAK** |
|:---:|:---:|
| ![Portal Mahasiswa](docs/screenshots/05-dashboard-mahasiswa.png) | ![Monitoring BAAK](docs/screenshots/06-monitoring-akademik.png) |
| *Tampilan Dashboard Mahasiswa dengan Status Perkuliahan & KRS* | *Pemantauan Ketercapaian 16 Pertemuan Seluruh Dosen* |

| **Manajemen Jadwal Perkuliahan** | **Modal Atur Jadwal & Ruangan Kuliah** |
|:---:|:---:|
| ![Jadwal Perkuliahan](docs/screenshots/07-jadwal-perkuliahan.png) | ![Modal Ruangan & Jam](docs/screenshots/08-modal-jadwal-ruangan.png) |
| *Sinkronisasi Data Jadwal dan Ruang Kuliah dengan SIAKAD* | *Dropdown Ruangan Kuliah & Clock Time Picker Presisi* |

---

## ✨ Fitur-Fitur Unggulan

### 1. 📅 Struktur Perkuliahan Standar 16 Pertemuan
- **Pertemuan 1 – 7**: Penyampaian materi, silabus, modul ajar, dan tugas mingguan.
- **Pertemuan 8 (UTS)**: Slot khusus Ujian Tengah Semester dengan instruksi dan upload berkas ujian.
- **Pertemuan 9 – 15**: Lanjutan materi kuliah, diskusi kasus, dan proyek kelompok.
- **Pertemuan 16 (UAS)**: Slot khusus Ujian Akhir Semester sebagai evaluasi capaian akhir.
- Dukungan status sesi: *Dibuka (Active)*, *Ditutup (Completed)*, dan *Terkunci (Locked)* sesuai jadwal kalender akademik.

### 2. 🔄 Integrasi 2-Arah SIAKAD REST API Gateway
- **Sinkronisasi Otomatis Mahasiswa Perwalian**: Daftar mahasiswa di kelas LMS diambil langsung dari mahasiswa yang telah menyelesaikan perwalian dan menyetujui KRS di SIAKAD.
- **Jadwal & Ruang Perkuliahan**: Sinkronisasi jadwal antara SIAKAD dan LMS secara instan.
- **Ekspor Nilai Semester**: Rekapitulasi nilai akhir mata kuliah dikirimkan kembali ke SIAKAD melalui endpoint terenkripsi token API.
- **CLI Sync Command**:
  ```bash
  php artisan siakad:sync-roster
  ```

### 3. ⏱️ Penjadwalan Interaktif (Ruangan Kuliah & Clock Time Picker)
- **Dropdown Ruangan Kuliah & Laboratorium**:
  - `Lab Komputer / Multimedia`
  - `Lab Jaringan & Siber`
  - `Ruang Kuliah Teori Gedung Utama`
  - `Ruang Kuliah Audio Visual`
  - `Aula Serbaguna Kampus`
- **Clock Time Picker**: Pemilihan jam mulai dan selesai perkuliahan dalam format jam digital presisi (`HH:mm - HH:mm WIB`).

### 4. 📝 Sistem Tugas & Real-time PDF Annotation Workspace
- Pengumpulan berkas tugas oleh mahasiswa (PDF, ZIP, DOCX, kode sumber).
- Workspace koreksi untuk Dosen Pengampu dengan fitur anotasi PDF langsung di browser, pemberian coretan/catatan per halaman, pemberian skor numerik, dan masukan revisi.

### 5. 📊 Gradebook & Rekapitulasi Nilai Terpadu
- Perhitungan nilai otomatis berdasarkan bobot:
  - **Presensi / Kehadiran**: 10%
  - **Tugas & Kuis**: 20%
  - **UTS**: 30%
  - **UAS**: 40%
- Ekspor rekapitulasi nilai dan presensi mahasiswa ke format Excel (`.xlsx`) dan PDF siap cetak untuk BAAK & Fakultas.

### 6. 🛡️ Validasi Anti-Bentrok Jadwal & Ruang (*Smart Scheduling Anti-Collision*)
- Deteksi otomatis tumpang tindih waktu (*overlapping time range*) pada hari yang sama.
- Mencegah alokasi ruangan kuliah yang sama dipakai oleh dua kelas berbeda secara bersamaan (*Room Conflict Prevention*).
- Mencegah seorang dosen dijadwalkan mengajar dua kelas berbeda di waktu yang bertabrakan (*Lecturer Conflict Prevention*).

### 7. 🔑 Presensi Mandiri Mahasiswa (OTP 6-Karakter) & Syarat Kelayakan UAS (75%)
- Dosen pengampu dapat membuka sesi absensi dengan durasi waktu (misal: 15–30 menit) dan menghasilkan kode OTP unik 6-karakter.
- Mahasiswa melakukan *self-attendance* mandiri melalui antarmuka web dengan memasukkan kode OTP aktif.
- Kalkulasi otomatis rasio kehadiran mahasiswa dengan ambang batas minimal $\ge 75\%$ untuk berhak mengikuti Ujian Akhir Semester (UAS). Jika kehadiran di bawah 75%, status mahasiswa ditandai *Ineligible for UAS*.

### 8. 📑 Alur Persetujuan Nilai Akhir Bertingkat (*Grade Approval Workflow*)
- **Dosen Pengampu**: Mengunci nilai akhir dan mengirim pengajuan persetujuan (*Submit for Approval*). Status beralih ke `submitted`.
- **BAAK / Akademik**: Memeriksa kelengkapan nilai, dengan hak menyetujui (*Approve*) atau mengembalikan dengan catatan revisi (*Reject with Revision Notes*).
- **Sinkronisasi SIAKAD**: Hanya nilai yang telah berstatus `approved` yang dapat disinkronkan ke SIAKAD.

### 9. 💬 Pusat Bantuan WhatsApp & Helpdesk
- Widget *Floating Action Button (FAB)* responsif di pojok kanan bawah.
- Tautan langsung ke WhatsApp Helpdesk Akademik dengan format pesan otomatis mencakup Nama Pengguna, Role, dan kendala sistem.

---

## 👥 Peran Pengguna & Hak Akses (Multi-Role RBAC)

Sistem mengadopsi kontrol akses berbasis peran (*Role-Based Access Control*):

| Role | Deskripsi & Wewenang |
|:---|:---|
| **Super Admin** | Akses penuh seluruh sistem, pengaturan server/infrastruktur, manajemen pengguna, konfigurasi koneksi SIAKAD API. |
| **BAAK (Bagian Akademik)** | Manajemen kalender akademik, monitoring seluruh mata kuliah, verifikasi KRS mahasiswa, approval nilai akhir, dan audit log. |
| **Tata Usaha (TU Fakultas)** | Penjadwalan ruang kuliah, pengaturan kode rombel kelas, distribusi dosen, dan rekapitulasi absensi fisik/digital. |
| **Dosen Pengampu** | Penyusunan modul 16 pertemuan, pembuatan kuis & tugas, pemeriksaan tugas dengan anotasi PDF, input nilai UTS & UAS. |
| **Mahasiswa** | Mengakses materi, mengunduh modul, mengumpulkan tugas, mengikuti kuis, melihat jadwal kuliah, dan memantau nilai. |

---

## 🛠️ Arsitektur & Teknologi (Tech Stack)

- **Backend**: [Laravel 12](https://laravel.com) / PHP 8.4+
- **Frontend**: [Vue.js 3](https://vuejs.org) (Composition API & `<script setup>`)
- **Routing & Client Bridge**: [Inertia.js](https://inertiajs.com)
- **Styling**: [Tailwind CSS](https://tailwindcss.com) + Lucide Icons
- **Database**: PostgreSQL / MySQL / SQLite
- **Authentication**: Laravel Session & Token-based API Authentication
- **Testing**: PHPUnit & Laravel Feature Test Suites (78 Tests Passing, 436 Assertions)

---

## 🚀 Panduan Instalasi & Menjalankan Proyek

### 1. Kloning Repository
```bash
git clone https://github.com/ikhsanoctav/LMSKU.git
cd LMSKU
```

### 2. Konfigurasi Environment
Salin berkas konfigurasi `.env.example` menjadi `.env`:
```bash
cp .env.example .env
```
Sesuaikan konfigurasi database dan API SIAKAD pada `.env`:
```dotenv
APP_NAME="LMSKU"
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=sqlite
# atau PostgreSQL / MySQL:
# DB_CONNECTION=pgsql
# DB_HOST=127.0.0.1
# DB_PORT=5432
# DB_DATABASE=lms_db
# DB_USERNAME=postgres
# DB_PASSWORD=your_password

# Gateway Integrasi SIAKAD
SIAKAD_API_URL=http://127.0.0.1:8001/api/v1
SIAKAD_API_KEY=siakad_secret_token_2026
```

### 3. Instalasi Dependensi PHP & JavaScript
```bash
# Instalasi pustaka PHP
composer install

# Instalasi paket frontend
npm install
```

### 4. Generate Kunci Enkripsi & Migrasi Database
```bash
php artisan key:generate
php artisan migrate:fresh --seed
```

### 5. Menjalankan Aplikasi
Jalankan server aplikasi beserta Vite asset compiler:
```bash
# Opsi 1: Menjalankan keduanya sekaligus
composer run dev

# Opsi 2: Menjalankan di dua terminal terpisah
# Terminal 1 (Backend):
php artisan serve

# Terminal 2 (Frontend Hot Reload):
npm run dev
```

Buka browser dan akses: **`http://localhost:8000`**

---

## 🧪 Menjalankan Pengujian (Testing)

Proyek ini dilengkapi dengan cakupan pengujian komprehensif (78 feature & unit tests, 436 assertions) untuk memastikan stabilitas sistem:

```bash
# Menjalankan seluruh test suite
php artisan test

# Menjalankan testing dengan PHPUnit langsung
vendor/bin/phpunit
```

---

## 📡 Dokumentasi Endpoint REST API SIAKAD

LMSKU mengonsumsi endpoint berikut dari layanan **SIAKAD**:

| Method | Endpoint | Fungsi |
|:---:|:---|:---|
| `GET` | `/api/v1/students` | Mengambil data mahasiswa aktif dan status registrasi |
| `GET` | `/api/v1/lecturers` | Mengambil daftar dosen pengampu dan NIDN |
| `GET` | `/api/v1/courses` | Mengambil katalog mata kuliah, SKS, dan silabus |
| `GET` | `/api/v1/krs/approved?course_id={id}` | Mengambil mahasiswa yang telah disetujui perwaliannya pada matakuliah |
| `POST` | `/api/v1/grades/batch-submit` | Mengirimkan rekapitulasi nilai akhir dari LMS ke SIAKAD |

---

## 👨‍💻 Kontributor & Pengembang

- **Ikhsan Octav** - Lead Developer & Maintainer ([@ikhsanoctav](https://github.com/ikhsanoctav))

---

## 📄 Lisensi

Proyek ini dilisensikan di bawah lisensi [MIT](LICENSE). Dikembangkan untuk kemajuan ekosistem teknologi pendidikan digital perguruan tinggi.
