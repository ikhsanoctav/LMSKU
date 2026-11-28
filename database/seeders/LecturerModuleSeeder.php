<?php

namespace Database\Seeders;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\CourseMaterial;
use App\Models\CourseSession;
use App\Models\SessionAttendance;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class LecturerModuleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 0. Akun Super Administrator & Administrator IT
        User::updateOrCreate(
            ['email' => 'superadmin@ukri.ac.id'],
            [
                'name' => 'Super Administrator LMS UKRI',
                'nip' => '197905152003121001',
                'nidn' => '0415057901',
                'phone' => '+62 811-9988-7766',
                'role' => 'superadmin',
                'faculty' => 'Pusat Data dan Informasi (PUSDATIN)',
                'department' => 'Tata Kelola Sistem Digital & Keamanan',
                'academic_title' => 'Super Administrator / Ahli Utama',
                'gender' => 'Laki-laki',
                'birth_place' => 'Bandung',
                'birth_date' => '1979-05-15',
                'address' => 'Gedung Rektorat UKRI Lt. 3, Bandung',
                'bio' => 'Super Administrator pengelola infrastruktur cloud, hak akses peran sistem, dan integrasi SIAKAD UKRI.',
                'siakad_status' => 'Super Administrator (SSO SIAKAD UKRI)',
                'password' => Hash::make('password'),
            ]
        );

        User::updateOrCreate(
            ['email' => 'admin@ukri.ac.id'],
            [
                'name' => 'Administrator IT & BAAK UKRI',
                'nip' => '198001012005011001',
                'nidn' => '0401018001',
                'phone' => '+62 811-2233-4455',
                'role' => 'admin',
                'faculty' => 'Biro Administrasi Akademik & Kemahasiswaan (BAAK)',
                'department' => 'Pusat Data & Sistem Informasi',
                'academic_title' => 'Pranata Komputer Ahli Madya',
                'gender' => 'Laki-laki',
                'birth_place' => 'Bandung',
                'birth_date' => '1980-01-01',
                'address' => 'Gedung Rektorat UKRI Lt. 2, Bandung',
                'bio' => 'Pengelola sistem informasi terintegrasi SIAKAD & LMS Universitas Kebangsaan Republik Indonesia.',
                'siakad_status' => 'Super Administrator (SSO SIAKAD UKRI)',
                'password' => Hash::make('password'),
            ]
        );

        // 0b. Akun Bagian Akademik (BAAK)
        User::updateOrCreate(
            ['email' => 'akademik@ukri.ac.id'],
            [
                'name' => 'Staf Bagian Akademik (BAAK) UKRI',
                'nip' => '198704152012032001',
                'nidn' => '0415048702',
                'phone' => '+62 812-3344-5566',
                'role' => 'akademik',
                'faculty' => 'Biro Administrasi Akademik & Kemahasiswaan (BAAK)',
                'department' => 'Layanan Akademik & Roster Perkuliahan',
                'academic_title' => 'Pengelola Administrasi Akademik',
                'gender' => 'Perempuan',
                'birth_place' => 'Bandung',
                'birth_date' => '1987-04-15',
                'address' => 'Gedung Rektorat UKRI Lt. 1, Bandung',
                'bio' => 'Staf BAAK yang mengelola provisioning mata kuliah, KRS mahasiswa, monitoring log sinkronisasi nilai SIAKAD, serta validasi kelulusan.',
                'siakad_status' => 'Staf BAAK Aktif (SSO SIAKAD UKRI)',
                'password' => Hash::make('password'),
            ]
        );

        // 0c. Akun Tata Usaha (TU Fakultas)
        User::updateOrCreate(
            ['email' => 'tu@ukri.ac.id'],
            [
                'name' => 'Staf Tata Usaha FAST UKRI',
                'nip' => '199008202015041002',
                'nidn' => '0420089003',
                'phone' => '+62 813-4455-6677',
                'role' => 'tu',
                'faculty' => 'Fakultas Sains dan Terapan (FAST)',
                'department' => 'Tata Usaha & Pelayanan Perkuliahan',
                'academic_title' => 'Pengadministrasi Akademik & Kemahasiswaan',
                'gender' => 'Laki-laki',
                'birth_place' => 'Cimahi',
                'birth_date' => '1990-08-20',
                'address' => 'Gedung FAST Kampus Halimun UKRI Lt. 1, Bandung',
                'bio' => 'Staf Tata Usaha Fakultas Sains dan Terapan UKRI untuk verifikasi berkas perkuliahan, absensi dosen/mahasiswa 16 pertemuan, dan administrasi surat.',
                'siakad_status' => 'Staf TU Aktif (SSO SIAKAD UKRI)',
                'password' => Hash::make('password'),
            ]
        );

        // 1. Akun Dosen-Dosen Pengampu UKRI
        $lecturers = [
            'fauzi' => User::updateOrCreate(
                ['email' => 'dosen@ukri.ac.id'],
                [
                    'name' => 'Dr. Ir. H. Ahmad Fauzi, M.T.',
                    'nip' => '198503122010121002',
                    'nidn' => '0412038501',
                    'phone' => '+62 812-2189-9800',
                    'role' => 'dosen',
                    'faculty' => 'Fakultas Sains dan Terapan (FAST)',
                    'department' => 'Teknik Informatika (S1)',
                    'academic_title' => 'Lektor Kepala / Pembina Utama Muda',
                    'gender' => 'Laki-laki',
                    'birth_place' => 'Bandung',
                    'birth_date' => '1985-03-12',
                    'address' => 'Jl. Halimun No. 37, Malabar, Lengkong, Kota Bandung, Jawa Barat 40262',
                    'bio' => 'Dosen Tetap Program Studi Teknik Informatika UKRI dengan fokus bidang riset pada Rekayasa Perangkat Lunak, Arsitektur Terdistribusi, dan Pemrograman Web Modern.',
                    'siakad_status' => 'Terverifikasi Aktif (SSO SIAKAD UKRI)',
                    'password' => Hash::make('password'),
                ]
            ),
            'siti' => User::updateOrCreate(
                ['email' => 'dosen.siti@ukri.ac.id'],
                [
                    'name' => 'Dr. Siti Nurhaliza, S.Kom., M.Cs.',
                    'nip' => '198807152014042001',
                    'nidn' => '0415078802',
                    'phone' => '+62 812-3456-7890',
                    'role' => 'dosen',
                    'faculty' => 'Fakultas Sains dan Terapan (FAST)',
                    'department' => 'Teknik Informatika (S1)',
                    'academic_title' => 'Lektor / Penata Tk. I',
                    'gender' => 'Perempuan',
                    'birth_place' => 'Bandung',
                    'birth_date' => '1988-07-15',
                    'address' => 'Jl. Buah Batu No. 120, Kota Bandung, Jawa Barat 40265',
                    'bio' => 'Dosen Tetap Program Studi Teknik Informatika UKRI pengampu bidang Kecerdasan Buatan, Pembelajaran Mesin, dan Pemrosesan Big Data.',
                    'siakad_status' => 'Terverifikasi Aktif (SSO SIAKAD UKRI)',
                    'password' => Hash::make('password'),
                ]
            ),
            'budi' => User::updateOrCreate(
                ['email' => 'dosen.budi@ukri.ac.id'],
                [
                    'name' => 'Budi Hartono, S.T., M.Kom.',
                    'nip' => '198611202012101003',
                    'nidn' => '0420118603',
                    'phone' => '+62 813-9876-5432',
                    'role' => 'dosen',
                    'faculty' => 'Fakultas Sains dan Terapan (FAST)',
                    'department' => 'Teknik Informatika (S1)',
                    'academic_title' => 'Lektor / Penata',
                    'gender' => 'Laki-laki',
                    'birth_place' => 'Cimahi',
                    'birth_date' => '1986-11-20',
                    'address' => 'Jl. Gatot Subroto No. 45, Bandung, Jawa Barat 40273',
                    'bio' => 'Dosen Tetap Teknik Informatika UKRI dengan konsentrasi bidang Keamanan Siber, Kriptografi, Jaringan Komputer, dan Cloud Infrastructure.',
                    'siakad_status' => 'Terverifikasi Aktif (SSO SIAKAD UKRI)',
                    'password' => Hash::make('password'),
                ]
            ),
            'ratna' => User::updateOrCreate(
                ['email' => 'ratna.k@ukri.ac.id'],
                [
                    'name' => 'Ratna Kusumawati, S.T., M.Kom.',
                    'nip' => '199002102016012002',
                    'nidn' => '0410029002',
                    'phone' => '+62 811-2345-6789',
                    'role' => 'dosen',
                    'faculty' => 'Fakultas Sains dan Terapan (FAST)',
                    'department' => 'Sistem Informasi (S1)',
                    'academic_title' => 'Asisten Ahli / Penata Muda Tk. I',
                    'gender' => 'Perempuan',
                    'birth_place' => 'Bandung',
                    'birth_date' => '1990-02-10',
                    'address' => 'Jl. Halimun No. 37, Bandung, Jawa Barat 40262',
                    'bio' => 'Dosen Tetap Sistem Informasi UKRI bidang Enterprise Architecture, Manajemen Proses Bisnis (BPMN), dan Analisis Sistem Informasi.',
                    'siakad_status' => 'Terverifikasi Aktif (SSO SIAKAD UKRI)',
                    'password' => Hash::make('password'),
                ]
            ),
        ];

        // 2. Mahasiswa Kelas
        $studentsData = [
            ['name' => 'Mahasiswa Utama UKRI', 'npm' => '2210631170000', 'email' => 'mahasiswa@ukri.ac.id'],
            ['name' => 'Aditya Pratama', 'npm' => '2210631170001', 'email' => 'aditya.p@mhs.ukri.ac.id'],
            ['name' => 'Bintang Nurhaliza', 'npm' => '2210631170002', 'email' => 'bintang.n@mhs.ukri.ac.id'],
            ['name' => 'Chairul Anwar', 'npm' => '2210631170003', 'email' => 'chairul.a@mhs.ukri.ac.id'],
            ['name' => 'Dwi Lestari', 'npm' => '2210631170004', 'email' => 'dwi.l@mhs.ukri.ac.id'],
            ['name' => 'Farhan Ramadhan', 'npm' => '2210631170005', 'email' => 'farhan.r@mhs.ukri.ac.id'],
            ['name' => 'Gita Gutawa Putri', 'npm' => '2210631170006', 'email' => 'gita.g@mhs.ukri.ac.id'],
        ];

        $students = [];
        foreach ($studentsData as $data) {
            $students[] = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'npm' => $data['npm'],
                    'role' => 'mahasiswa',
                    'password' => Hash::make('password'),
                ]
            );
        }

        // 3. Kelas Perkuliahan (Tiap Dosen Memiliki Mata Kuliah Berbeda, Lebih Dari 1 Kelas)
        $coursesData = [
            // Dosen 1: Dr. Ir. H. Ahmad Fauzi, M.T. (2 Mata Kuliah)
            [
                'code' => 'IF-301',
                'name' => 'Pemrograman Berbasis Web',
                'class_code' => 'IF-22-A',
                'credits' => 3,
                'academic_year' => '2025/2026',
                'semester_type' => 'Genap',
                'faculty' => 'Fakultas Sains dan Terapan',
                'department' => 'Teknik Informatika',
                'schedule_day' => 'Senin',
                'schedule_time' => '08:00 - 10:30 WIB',
                'room' => 'Lab Komputer 302 (Kampus Halimun)',
                'lecturer_id' => $lecturers['fauzi']->id,
                'siakad_class_id' => 'SKD-20252-IF301A',
                'grade_status' => 'draft',
            ],
            [
                'code' => 'IF-304',
                'name' => 'Rekayasa Perangkat Lunak Terapan',
                'class_code' => 'IF-22-B',
                'credits' => 3,
                'academic_year' => '2025/2026',
                'semester_type' => 'Genap',
                'faculty' => 'Fakultas Sains dan Terapan',
                'department' => 'Teknik Informatika',
                'schedule_day' => 'Selasa',
                'schedule_time' => '13:00 - 15:30 WIB',
                'room' => 'Ruang 405 Gedung B UKRI',
                'lecturer_id' => $lecturers['fauzi']->id,
                'siakad_class_id' => 'SKD-20252-IF304B',
                'grade_status' => 'draft',
            ],

            // Dosen 2: Dr. Siti Nurhaliza, S.Kom., M.Cs. (2 Mata Kuliah)
            [
                'code' => 'IF-402',
                'name' => 'Kecerdasan Buatan & Pembelajaran Mesin',
                'class_code' => 'IF-21-A',
                'credits' => 3,
                'academic_year' => '2025/2026',
                'semester_type' => 'Genap',
                'faculty' => 'Fakultas Sains dan Terapan',
                'department' => 'Teknik Informatika',
                'schedule_day' => 'Kamis',
                'schedule_time' => '09:30 - 12:00 WIB',
                'room' => 'Smart Classroom 201',
                'lecturer_id' => $lecturers['siti']->id,
                'siakad_class_id' => 'SKD-20252-IF402A',
                'grade_status' => 'draft',
            ],
            [
                'code' => 'IF-308',
                'name' => 'Basis Data Terdistribusi & Big Data',
                'class_code' => 'IF-22-C',
                'credits' => 3,
                'academic_year' => '2025/2026',
                'semester_type' => 'Genap',
                'faculty' => 'Fakultas Sains dan Terapan',
                'department' => 'Teknik Informatika',
                'schedule_day' => 'Rabu',
                'schedule_time' => '10:30 - 13:00 WIB',
                'room' => 'Ruang 304 Gedung A UKRI',
                'lecturer_id' => $lecturers['siti']->id,
                'siakad_class_id' => 'SKD-20252-IF308C',
                'grade_status' => 'draft',
            ],

            // Dosen 3: Budi Hartono, S.T., M.Kom. (2 Mata Kuliah)
            [
                'code' => 'IF-405',
                'name' => 'Keamanan Siber & Kriptografi',
                'class_code' => 'IF-21-B',
                'credits' => 3,
                'academic_year' => '2025/2026',
                'semester_type' => 'Genap',
                'faculty' => 'Fakultas Sains dan Terapan',
                'department' => 'Teknik Informatika',
                'schedule_day' => 'Jumat',
                'schedule_time' => '08:00 - 10:30 WIB',
                'room' => 'Lab Jaringan & Keamanan Komputer',
                'lecturer_id' => $lecturers['budi']->id,
                'siakad_class_id' => 'SKD-20252-IF405B',
                'grade_status' => 'draft',
            ],
            [
                'code' => 'IF-202',
                'name' => 'Jaringan Komputer & Komunikasi Data',
                'class_code' => 'IF-23-A',
                'credits' => 3,
                'academic_year' => '2025/2026',
                'semester_type' => 'Genap',
                'faculty' => 'Fakultas Sains dan Terapan',
                'department' => 'Teknik Informatika',
                'schedule_day' => 'Kamis',
                'schedule_time' => '13:00 - 15:30 WIB',
                'room' => 'Lab Komputer 301 (Kampus Halimun)',
                'lecturer_id' => $lecturers['budi']->id,
                'siakad_class_id' => 'SKD-20252-IF202A',
                'grade_status' => 'draft',
            ],

            // Dosen 4: Ratna Kusumawati, S.T., M.Kom. (2 Mata Kuliah)
            [
                'code' => 'SI-201',
                'name' => 'Tata Kelola TI & Enterprise Architecture',
                'class_code' => 'SI-23-A',
                'credits' => 3,
                'academic_year' => '2025/2026',
                'semester_type' => 'Genap',
                'faculty' => 'Fakultas Sains dan Terapan',
                'department' => 'Sistem Informasi',
                'schedule_day' => 'Rabu',
                'schedule_time' => '08:00 - 10:30 WIB',
                'room' => 'Ruang 203 Gedung Rektorat UKRI',
                'lecturer_id' => $lecturers['ratna']->id,
                'siakad_class_id' => 'SKD-20252-SI201A',
                'grade_status' => 'draft',
            ],
            [
                'code' => 'SI-305',
                'name' => 'Analisis dan Perancangan Sistem Informasi',
                'class_code' => 'SI-22-B',
                'credits' => 3,
                'academic_year' => '2025/2026',
                'semester_type' => 'Genap',
                'faculty' => 'Fakultas Sains dan Terapan',
                'department' => 'Sistem Informasi',
                'schedule_day' => 'Selasa',
                'schedule_time' => '08:00 - 10:30 WIB',
                'room' => 'Smart Classroom 202',
                'lecturer_id' => $lecturers['ratna']->id,
                'siakad_class_id' => 'SKD-20252-SI305B',
                'grade_status' => 'draft',
            ],
        ];

        foreach ($coursesData as $courseInfo) {
            $course = Course::updateOrCreate(
                ['siakad_class_id' => $courseInfo['siakad_class_id']],
                $courseInfo
            );

            // Enroll all students into each course
            foreach ($students as $idx => $student) {
                CourseEnrollment::updateOrCreate(
                    [
                        'course_id' => $course->id,
                        'student_id' => $student->id,
                    ],
                    [
                        'siakad_krs_id' => 'KRS-'.$course->code.'-'.($idx + 1),
                        'status' => 'active',
                    ]
                );
            }

            // Generate 16 Pertemuan untuk setiap kelas jika belum ada
            if ($course->sessions()->count() === 0) {
                $sessionTopics = [
                    1 => 'Pengantar Perkuliahan, Kontrak Belajar & Konsep Dasar Web',
                    2 => 'HTML5 Semantik & Modern CSS Architecture (Flexbox & Grid)',
                    3 => 'JavaScript ES6+, Asynchronous Programming & DOM Manipulation',
                    4 => 'Frontend Frameworks & Reactive Component Architecture',
                    5 => 'State Management & Single Page Application (SPA)',
                    6 => 'Backend Foundations & MVC Architectural Pattern',
                    7 => 'Relational Database Design & Object-Relational Mapping (ORM)',
                    8 => 'Ujian Tengah Semester (UTS) - Praktik Mandiri',
                    9 => 'RESTful API Design & HTTP Status Codes Standards',
                    10 => 'API Authentication, Security (JWT/Sanctum) & Middleware',
                    11 => 'File Storage Management, Uploads & Media Processing',
                    12 => 'Background Queue Processing, Scheduling & Notifications',
                    13 => 'Unit Testing, Feature Testing & Automated Quality Assurance',
                    14 => 'Application Security, OWASP Vulnerabilities & Hardening',
                    15 => 'Containerization (Docker), CI/CD Pipeline & Server Deployment',
                    16 => 'Ujian Akhir Semester (UAS) - Evaluasi Proyek Komprehensif',
                ];

                for ($i = 1; $i <= 16; $i++) {
                    $isUts = ($i === 8);
                    $isUas = ($i === 16);

                    $session = CourseSession::create([
                        'course_id' => $course->id,
                        'session_number' => $i,
                        'title' => 'Pertemuan '.$i.': '.($sessionTopics[$i] ?? 'Materi Topik '.$i),
                        'description' => 'Membahas capaian pembelajaran matakuliah, modul teori, serta studi kasus praktikum yang harus diselesaikan.',
                        'scheduled_at' => now()->addWeeks($i - 1)->toDateString(),
                        'is_uts' => $isUts,
                        'is_uas' => $isUas,
                    ]);

                    // Add sample materials for early sessions
                    if ($i === 1) {
                        CourseMaterial::create([
                            'course_session_id' => $session->id,
                            'title' => 'Slide Presentasi: Pengantar Pemrograman Web Modern',
                            'type' => 'slide',
                            'file_name' => 'Pertemuan_01_Intro_Web.pdf',
                            'file_path' => '/storage/submissions/sample_tugas.pdf',
                            'file_size_bytes' => 1024 * 750,
                            'file_ext' => 'pdf',
                            'visibility' => 'published',
                        ]);
                        CourseMaterial::create([
                            'course_session_id' => $session->id,
                            'title' => 'Video Penjelasan RPS & Setup Environment Coding',
                            'type' => 'video',
                            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                            'visibility' => 'published',
                        ]);
                    } elseif ($i === 2) {
                        CourseMaterial::create([
                            'course_session_id' => $session->id,
                            'title' => 'Modul Praktikum: Modern Responsive CSS & Grid Layout',
                            'type' => 'document',
                            'file_name' => 'Modul_02_CSS_Grid.pdf',
                            'file_path' => '/storage/submissions/sample_tugas.pdf',
                            'file_size_bytes' => 1024 * 1200,
                            'file_ext' => 'pdf',
                            'visibility' => 'published',
                        ]);
                    }

                    // Sinkronisasi data presensi SIAKAD untuk Pertemuan 1 dan 2
                    if ($i <= 2) {
                        foreach ($students as $stdIndex => $std) {
                            $status = 'hadir';
                            $checkIn = now()->subWeeks(2 - $i)->setTime(8, 2 + ($stdIndex * 3), 15);
                            $notes = 'Presensi QR SIAKAD - Hadir di Kelas';

                            if ($stdIndex === 4) {
                                $status = 'izin';
                                $checkIn = null;
                                $notes = 'Dispensasi Kegiatan BEM UKRI terverifikasi BAAK';
                            } elseif ($stdIndex === 5) {
                                $status = 'alpa';
                                $checkIn = null;
                                $notes = 'Tidak tercatat hadir di SIAKAD (Alpa)';
                            }

                            SessionAttendance::updateOrCreate(
                                [
                                    'course_session_id' => $session->id,
                                    'student_id' => $std->id,
                                ],
                                [
                                    'status' => $status,
                                    'siakad_attendance_id' => 'SKD-ATT-'.$course->code.'-S'.$i.'-'.$std->id,
                                    'check_in_at' => $checkIn,
                                    'notes' => $notes,
                                    'synced_at' => now(),
                                ]
                            );
                        }
                    }
                }
            }

            // Create assignments for courses
            $assignmentsConfig = [
                'IF-301' => [
                    [
                        'session_number' => 2,
                        'title' => 'Tugas 1: Perancangan UI/UX & Responsive Web Layout',
                        'description' => "Buatlah rancangan layout antarmuka web responsif menggunakan HTML5 semantik dan CSS Grid/Flexbox.\n\nKetentuan:\n1. Tampilan harus mendukung resolusi desktop (min 1024px) dan mobile (375px).\n2. Format laporan dalam berkas PDF dengan melampirkan tautan repositori Git.\n3. Kumpulkan sebelum batas waktu.",
                        'due_days' => 2,
                        'late_days' => 4,
                        'allowed_file_types' => 'pdf,zip',
                        'max_file_size_mb' => 15,
                        'weight_percentage' => 25.00,
                        'has_submissions' => true,
                    ],
                    [
                        'session_number' => 4,
                        'title' => 'Tugas 2: Implementasi REST API & Autentikasi JWT',
                        'description' => "Rancang endpoint API lengkap CRUD produk dan autentikasi token JWT bearer.\n\nSertakan berkas dokumentasi Postman Collection dan bukti eksekusi pengujian.",
                        'due_days' => 14,
                        'late_days' => 16,
                        'allowed_file_types' => 'pdf,zip',
                        'max_file_size_mb' => 20,
                        'weight_percentage' => 35.00,
                        'has_submissions' => false,
                    ],
                    [
                        'session_number' => 15,
                        'title' => 'Tugas 3: Proyek Akhir Fullstack Web Terintegrasi',
                        'description' => 'Pengembangan aplikasi web berskala enterprise yang mengintegrasikan frontend modern, backend API, dan database relasional.',
                        'due_days' => 42,
                        'late_days' => 45,
                        'allowed_file_types' => 'pdf,zip',
                        'max_file_size_mb' => 50,
                        'weight_percentage' => 40.00,
                        'has_submissions' => false,
                    ],
                ],
                'IF-402' => [
                    [
                        'session_number' => 2,
                        'title' => 'Tugas 1: Eksplorasi Data & Algoritma Supervised Learning',
                        'description' => "Lakukan pra-pemrosesan dataset tabular, seleksi fitur, dan pemodelan klasifikasi menggunakan algoritma Random Forest dan SVM.\n\nSertakan notebook Jupyter dan laporan analisis metrik evaluasi (F1-score, Confusion Matrix).",
                        'due_days' => 3,
                        'late_days' => 5,
                        'allowed_file_types' => 'pdf,zip',
                        'max_file_size_mb' => 25,
                        'weight_percentage' => 40.00,
                        'has_submissions' => true,
                    ],
                    [
                        'session_number' => 6,
                        'title' => 'Tugas 2: Implementasi Jaringan Saraf Tiruan (Deep Learning)',
                        'description' => "Rancang model Convolutional Neural Network (CNN) untuk klasifikasi citra medis.\n\nEvaluasi performa terhadap overfitting dengan dropout dan data augmentation.",
                        'due_days' => 21,
                        'late_days' => 24,
                        'allowed_file_types' => 'pdf,zip',
                        'max_file_size_mb' => 40,
                        'weight_percentage' => 60.00,
                        'has_submissions' => false,
                    ],
                ],
                'IF-405' => [
                    [
                        'session_number' => 2,
                        'title' => 'Tugas 1: Analisis Kerentanan Web & Audit OWASP Top 10',
                        'description' => "Lakukan pengujian penetrasi mandiri pada aplikasi simulasi rentan (DVWA).\n\nIdentifikasi celah SQL Injection dan Cross-Site Scripting (XSS), serta susun rekomendasi mitigasinya.",
                        'due_days' => 4,
                        'late_days' => 6,
                        'allowed_file_types' => 'pdf,zip',
                        'max_file_size_mb' => 20,
                        'weight_percentage' => 40.00,
                        'has_submissions' => true,
                    ],
                    [
                        'session_number' => 7,
                        'title' => 'Tugas 2: Implementasi Kriptografi Kunci Publik & Digital Signature',
                        'description' => 'Implementasikan pertukaran kunci Diffie-Hellman dan tanda tangan digital dokumen PDF menggunakan pustaka OpenSSL.',
                        'due_days' => 25,
                        'late_days' => 28,
                        'allowed_file_types' => 'pdf,zip',
                        'max_file_size_mb' => 30,
                        'weight_percentage' => 60.00,
                        'has_submissions' => false,
                    ],
                ],
                'SI-201' => [
                    [
                        'session_number' => 2,
                        'title' => 'Tugas 1: Pemodelan Proses Bisnis BPMN 2.0',
                        'description' => 'Petakan proses bisnis pengadaan logistik universitas menggunakan notasi standar BPMN 2.0 (Swimlane, Gateway, Event, dan Activity).',
                        'due_days' => 3,
                        'late_days' => 5,
                        'allowed_file_types' => 'pdf,zip',
                        'max_file_size_mb' => 15,
                        'weight_percentage' => 40.00,
                        'has_submissions' => true,
                    ],
                    [
                        'session_number' => 5,
                        'title' => 'Tugas 2: Rancangan Arsitektur Bisnis & Data (TOGAF ADM)',
                        'description' => 'Susun artefak Fase B (Business Architecture) dan Fase C (Data Architecture) untuk studi kasus transformasi digital perbankan daerah.',
                        'due_days' => 20,
                        'late_days' => 23,
                        'allowed_file_types' => 'pdf,zip',
                        'max_file_size_mb' => 25,
                        'weight_percentage' => 60.00,
                        'has_submissions' => false,
                    ],
                ],
            ];

            if (isset($assignmentsConfig[$course->code]) && $course->assignments()->count() === 0) {
                foreach ($assignmentsConfig[$course->code] as $asgConfig) {
                    $session = $course->sessions()->where('session_number', $asgConfig['session_number'])->first();

                    $asg = Assignment::create([
                        'course_id' => $course->id,
                        'course_session_id' => $session ? $session->id : null,
                        'title' => $asgConfig['title'],
                        'description' => $asgConfig['description'],
                        'due_date' => now()->addDays($asgConfig['due_days']),
                        'late_submission_deadline' => now()->addDays($asgConfig['late_days']),
                        'allowed_file_types' => $asgConfig['allowed_file_types'],
                        'max_file_size_mb' => $asgConfig['max_file_size_mb'],
                        'weight_percentage' => $asgConfig['weight_percentage'],
                        'is_active' => true,
                    ]);

                    if ($asgConfig['has_submissions']) {
                        foreach ($students as $index => $std) {
                            $isLate = ($index === 3);
                            $isGraded = ($index === 0 || $index === 1);

                            AssignmentSubmission::create([
                                'assignment_id' => $asg->id,
                                'student_id' => $std->id,
                                'file_path' => '/storage/submissions/sample_tugas.pdf',
                                'file_name' => 'Tugas_'.$course->code.'_'.$std->npm.'_'.str_replace(' ', '', $std->name).'.pdf',
                                'file_size_bytes' => 1024 * 850,
                                'file_ext' => 'pdf',
                                'submitted_at' => $isLate ? now()->subHours(2) : now()->subHours(12),
                                'status' => $isLate ? 'late' : 'on_time',
                                'score' => $isGraded ? ($index === 0 ? 92.50 : 88.00) : null,
                                'feedback' => $isGraded ? 'Hasil kerja rapi, analisis tepat dan relevan. Pertahankan prestasinya!' : null,
                                'graded_at' => $isGraded ? now()->subHours(5) : null,
                                'graded_by' => $isGraded ? $course->lecturer_id : null,
                            ]);
                        }
                    }
                }
            }
        }
    }
}
