<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InstitutionController extends Controller
{
    /**
     * Master data default Fakultas dan Program Studi resmi di lingkungan UKRI.
     */
    protected array $defaultFaculties = [
        'Fakultas Sains dan Terapan (FAST)' => [
            'code' => 'FAST',
            'departments' => [
                'Teknik Informatika (S1)',
                'Sistem Informasi (S1)',
                'Fisika Terapan (S1)',
            ],
            'color' => 'red',
        ],
        'Fakultas Ilmu Komputer & Sistem Informasi (FIKSI)' => [
            'code' => 'FIKSI',
            'departments' => [
                'Teknik Informatika (S1)',
                'Sistem Informasi (S1)',
                'Rekayasa Perangkat Lunak (S1)',
            ],
            'color' => 'indigo',
        ],
        'Fakultas Teknologi Industri (FTI)' => [
            'code' => 'FTI',
            'departments' => [
                'Teknik Industri (S1)',
                'Teknik Mesin (S1)',
                'Teknik Elektro (S1)',
            ],
            'color' => 'amber',
        ],
        'Fakultas Teknik Sipil & Perencanaan (FTSP)' => [
            'code' => 'FTSP',
            'departments' => [
                'Teknik Sipil (S1)',
                'Arsitektur (S1)',
                'Perencanaan Wilayah & Kota (S1)',
            ],
            'color' => 'emerald',
        ],
        'Fakultas Ekonomi (FE)' => [
            'code' => 'FE',
            'departments' => [
                'Manajemen (S1)',
                'Akuntansi (S1)',
                'Bisnis Digital (S1)',
            ],
            'color' => 'blue',
        ],
        'Fakultas Ilmu Sosial & Sastra (FASOS)' => [
            'code' => 'FASOS',
            'departments' => [
                'Ilmu Komunikasi (S1)',
                'Hubungan Internasional (S1)',
                'Sastra Inggris (S1)',
            ],
            'color' => 'purple',
        ],
        'Fakultas Matematika & Ilmu Pengetahuan Alam (FMIPA)' => [
            'code' => 'FMIPA',
            'departments' => [
                'Matematika (S1)',
                'Fisika (S1)',
                'Kimia (S1)',
            ],
            'color' => 'teal',
        ],
        'Fakultas Pertanian (FAPERTA)' => [
            'code' => 'FAPERTA',
            'departments' => [
                'Agroteknologi (S1)',
                'Agribisnis (S1)',
            ],
            'color' => 'green',
        ],
        'Fakultas Hukum (FH)' => [
            'code' => 'FH',
            'departments' => [
                'Ilmu Hukum (S1)',
            ],
            'color' => 'rose',
        ],
        'Biro Administrasi Akademik & Kemahasiswaan (BAAK)' => [
            'code' => 'BAAK',
            'departments' => [
                'Layanan Akademik & Roster Perkuliahan',
                'Subbag Registrasi & SIAKAD',
                'Subbag Evaluasi & Nilai Akhir',
            ],
            'color' => 'sky',
        ],
        'Pusat Data dan Informasi (PUSDATIN)' => [
            'code' => 'PUSDATIN',
            'departments' => [
                'Tata Kelola Sistem Digital & Keamanan',
                'Infrastruktur Server & Jaringan',
                'Pengembangan Aplikasi & Integrasi',
            ],
            'color' => 'slate',
        ],
    ];

    /**
     * Tampilkan halaman Master Fakultas, Program Studi, dan Dosen UKRI.
     */
    public function index(Request $request): Response
    {
        $facultyDepartmentMap = [];
        foreach ($this->defaultFaculties as $facName => $data) {
            $facultyDepartmentMap[$facName] = $data['departments'];
        }

        // Ambil juga fakultas & prodi unik yang telah tersimpan di tabel users & courses
        $existingUserFaculties = User::whereNotNull('faculty')
            ->where('faculty', '!=', '')
            ->select('faculty', 'department')
            ->distinct()
            ->get();

        foreach ($existingUserFaculties as $item) {
            $fac = trim($item->faculty);
            $dept = trim($item->department ?? '');
            if (! isset($facultyDepartmentMap[$fac])) {
                $facultyDepartmentMap[$fac] = [];
            }
            if (! empty($dept) && ! in_array($dept, $facultyDepartmentMap[$fac])) {
                $facultyDepartmentMap[$fac][] = $dept;
            }
        }

        // Ambil seluruh data dosen pengampu
        $lecturers = User::whereIn('role', [User::ROLE_DOSEN, 'lecturer'])
            ->select('id', 'name', 'email', 'nip', 'nidn', 'faculty', 'department', 'academic_title', 'phone', 'avatar', 'siakad_status')
            ->orderBy('name')
            ->get();

        // Hitung statistik
        $totalFaculties = count($facultyDepartmentMap);
        $totalDepartments = 0;
        foreach ($facultyDepartmentMap as $depts) {
            $totalDepartments += count($depts);
        }

        $stats = [
            'totalFaculties' => $totalFaculties,
            'totalDepartments' => $totalDepartments,
            'totalLecturers' => $lecturers->count(),
            'totalStudents' => User::where('role', User::ROLE_MAHASISWA)->count(),
            'totalCourses' => Course::count(),
        ];

        return Inertia::render('Admin/Institutions/Index', [
            'facultyDepartmentMap' => $facultyDepartmentMap,
            'lecturers' => $lecturers,
            'stats' => $stats,
            'selectedFacultyQuery' => $request->query('faculty', array_key_first($facultyDepartmentMap)),
        ]);
    }
}
