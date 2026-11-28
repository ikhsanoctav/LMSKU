# 🎓 LMS UKRI - Learning Management System
### Universitas Kebangsaan Republik Indonesia

[![Laravel Version](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![Vue Version](https://img.shields.io/badge/Vue.js-3.x-4FC08D?style=for-the-badge&logo=vue.js&logoColor=white)](https://vuejs.org)
[![Inertia.js](https://img.shields.io/badge/Inertia.js-Modern%20Monolith-9553E9?style=for-the-badge&logo=inertia&logoColor=white)](https://inertiajs.com)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white)](https://tailwindcss.com)
[![PHP Version](https://img.shields.io/badge/PHP-8.4+-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![REST API](https://img.shields.io/badge/REST_API-SIAKAD_Integrated-0052CC?style=for-the-badge&logo=fastapi&logoColor=white)](https://ukri.ac.id)
[![Tests Passing](https://img.shields.io/badge/Tests-71%20Passing-brightgreen?style=for-the-badge&logo=phpunit&logoColor=white)](tests)

---

## 📖 Tentang LMS UKRI

**LMS UKRI** adalah platform *Learning Management System* modern yang dibangun untuk civitas akademika **Universitas Kebangsaan Republik Indonesia (UKRI)**. Platform ini menghubungkan kegiatan perkuliahan daring dan luring secara terpusat, dengan integrasi REST API 2-arah ke sistem **SIAKAD UKRI** untuk otomatisasi data perwalian, sinkronisasi KRS mahasiswa, penjadwalan ruang kuliah, serta pengiriman nilai akhir semester.

Aplikasi ini menggunakan arsitektur **Single Page Application (SPA)** berbasis **Laravel + Inertia.js + Vue 3**, memberikan pengalaman pengguna yang cepat, reaktif, dan intuitif tanpa *page reload*.

---

## 📸 Tangkapan Layar (Screenshots)

Berikut adalah dokumentasi visual fitur-fitur utama sistem yang telah aktif dan berjalan:

| **Portal Beranda LMS UKRI** | **Portal Autentikasi & Login Multi-Role** |
|:---:|:---:|
| ![Portal Beranda](docs/screenshots/01-landing-page.png) | ![Portal Login](docs/screenshots/02-portal-login.png) |
| *Halaman Beranda & Informasi Perkuliahan Terpadu UKRI* | *Sistem Otentikasi Terintegrasi untuk 5 Peran Pengguna* |

| **Dashboard Dosen Pengampu** | **Course Builder 16 Sesi Perkuliahan** |
|:---:|:---:|
| ![Dashboard Dosen](docs/screenshots/03-dashboard-dosen.png) | ![Course Builder](docs/screenshots/04-course-builder-16-pertemuan.png) |
| *Statistik Mata Kuliah, Jadwal Mengajar & Roster Kelas* | *Penyusunan 16 Sesi Lengkap dengan Slot UTS & UAS* |

| **Portal Mahasiswa & Perkuliahan** | **Monitoring Akademik BAAK** |
|:---:|:---:|
| ![Portal Mahasiswa](docs/screenshots/05-dashboard-mahasiswa.png) | ![Monitoring BAAK](docs/screenshots/06-monitoring-akademik.png) |
| *Tampilan Dashboard Mahasiswa dengan Status Perkuliahan & KRS* | *Pemantauan Ketercapaian 16 Pertemuan Seluruh Dosen* |

| **Manajemen Jadwal Perkuliahan** | **Modal Atur Jadwal & Ruangan UKRI** |
|:---:|:---:|
| ![Jadwal Perkuliahan](docs/screenshots/07-jadwal-perkuliahan.png) | ![Modal Ruangan & Jam](docs/screenshots/08-modal-jadwal-ruangan.png) |
| *Sinkronisasi Data Jadwal dan Ruang Kuliah dengan SIAKAD* | *Dropdown Ruangan Kampus UKRI & Clock Time Picker Presisi* |


---

## ✨ Fitur-Fitur Unggulan

### 1. 📅 Struktur Perkuliahan Standar 16 Pertemuan
- **Pertemuan 1 – 7**: Penyampaian materi, silabus, modul ajar, dan tugas mingguan.
- **Pertemuan 8 (UTS)**: Slot khusus Ujian Tengah Semester dengan instruksi dan upload berkas ujian.
- **Pertemuan 9 – 15**: Lanjutan materi kuliah, diskusi kasus, dan proyek kelompok.
- **Pertemuan 16 (UAS)**: Slot khusus Ujian Akhir Semester sebagai evaluasi capaian akhir.
- Dukungan status sesi: *Dibuka (Active)*, *Ditutup (Completed)*, dan *Terkunci (Locked)* sesuai jadwal akademik.

### 2. 🔄 Integrasi 2-Arah SIAKAD REST API Gateway
- **Sinkronisasi Otomatis Mahasiswa Perwalian**: Daftar mahasiswa di kelas LMS diambil langsung dari mahasiswa yang telah menyelesaikan perwalian dan menyetujui KRS di SIAKAD.
- **Jadwal & Ruang Perkuliahan**: Sinkronisasi jadwal antara SIAKAD dan LMS secara instan.
- **Ekspor Nilai Semester**: Rekapitulasi nilai akhir mata kuliah dikirimkan kembali ke SIAKAD melalui endpoint terenkripsi token API.
- **CLI Sync Command**:
  ```bash
  php artisan siakad:sync-roster
  ```

### 3. ⏱️ Penjadwalan Interaktif (Ruangan UKRI & Clock Time Picker)
- **Dropdown Ruangan Resmi UKRI**:
  - `Lab Komputer 301 (Kampus Halimun)`
  - `Lab Komputer 302 (Kampus Halimun)`
  - `Lab Jaringan & Siber 204 (Kampus Halimun)`
  - `Lab Multimedia & AI 205 (Kampus Halimun)`
  - `Ruang Teori 101 - 105 (Gedung A Halimun)`
  - `Ruang Teori 201 - 205 (Gedung B Halimun)`
  - `Ruang Kuliah Kampus Terusan Buah Batu (TB-01 s/d TB-04)`
  - `Aula Garuda Kampus Halimun UKRI`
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

### 6. 💬 Pusat Bantuan WhatsApp BAAK & Helpdesk
- Widget *Floating Action Button (FAB)* responsif di pojok kanan bawah.
- Tautan langsung ke WhatsApp Helpdesk UKRI dengan format pesan otomatis mencakup Nama Pengguna, Role, dan kendala sistem.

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

## 🔑 Akun Demo Bawaan (Default Credentials)

Semua akun default menggunakan password: `password`

| Peran (Role) | Nama Akun | Email Login | Password |
|:---|:---|:---|:---|
| **Super Admin** | Super Administrator PUSDATIN | `superadmin@ukri.ac.id` | `password` |
| **Admin IT / BAAK** | Administrator IT & BAAK UKRI | `admin@ukri.ac.id` | `password` |
| **Bagian Akademik** | Staf Layanan Akademik UKRI | `akademik@ukri.ac.id` | `password` |
| **Tata Usaha (TU)** | Staf Tata Usaha FAST UKRI | `tu@ukri.ac.id` | `password` |
| **Dosen Pengampu** | Dr. Ir. H. Ahmad Fauzi, M.T. | `dosen@ukri.ac.id` | `password` |
| **Dosen Pengampu** | Budi Hartono, S.T., M.Kom. | `dosen.budi@ukri.ac.id` | `password` |
| **Mahasiswa** | Mahasiswa Utama (NPM: 2210631170000) | `mahasiswa@ukri.ac.id` | `password` |

---

## 🛠️ Arsitektur & Teknologi (Tech Stack)

- **Backend**: [Laravel 12](https://laravel.com) / PHP 8.4+
- **Frontend**: [Vue.js 3](https://vuejs.org) (Composition API & `<script setup>`)
- **Routing & Client Bridge**: [Inertia.js](https://inertiajs.com)
- **Styling**: [Tailwind CSS](https://tailwindcss.com) + Lucide Icons
- **Database**: PostgreSQL / MySQL / SQLite
- **Authentication**: Laravel Session & Token-based API Authentication
- **Testing**: PHPUnit & Laravel Feature Test Suites (71 Tests Passing)

---

## 🚀 Panduan Instalasi & Menjalankan Proyek

### 1. Kloning Repository
```bash
git clone https://github.com/ikhsanoctav/LMS-UKRI.git
cd LMS-UKRI
```

### 2. Konfigurasi Environment
Salin berkas konfigurasi `.env.example` menjadi `.env`:
```bash
cp .env.example .env
```
Sesuaikan konfigurasi database dan API SIAKAD pada `.env`:
```dotenv
APP_NAME="LMS UKRI"
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=sqlite
# atau PostgreSQL / MySQL:
# DB_CONNECTION=pgsql
# DB_HOST=127.0.0.1
# DB_PORT=5432
# DB_DATABASE=lms_ukri
# DB_USERNAME=postgres
# DB_PASSWORD=your_password

# Gateway Integrasi SIAKAD
SIAKAD_API_URL=http://127.0.0.1:8001/api/v1
SIAKAD_API_KEY=siakad_ukri_secret_token_2026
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

Proyek ini dilengkapi dengan cakupan pengujian komprehensif (71 feature & unit tests) untuk memastikan stabilitas sistem:

```bash
# Menjalankan seluruh test suite
php artisan test

# Menjalankan testing dengan PHPUnit langsung
vendor/bin/phpunit
```

---

## 📡 Dokumentasi Endpoint REST API SIAKAD

LMS UKRI mengonsumsi endpoint berikut dari layanan **SIAKAD-UKRI**:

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
- **Tim Pengembang Sistem Informasi UKRI** - Universitas Kebangsaan Republik Indonesia

---

## 📄 Lisensi

Proyek ini dilisensikan di bawah lisensi [MIT](LICENSE). Dikembangkan untuk kemajuan ekosistem teknologi pendidikan **Universitas Kebangsaan Republik Indonesia**.
