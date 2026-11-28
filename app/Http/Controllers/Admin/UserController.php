<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * Tampilkan daftar civitas akademika & manajemen 5 hak akses peran (Role).
     */
    public function index(Request $request): Response
    {
        abort_unless($request->user()->isSuperAdmin(), 403, 'Hanya Super Administrator yang berhak mengelola data akun dan peran sistem.');

        $roleFilter = $request->query('role', 'all');
        $search = $request->query('search', '');

        $query = User::query();

        if ($roleFilter !== 'all' && in_array($roleFilter, [
            User::ROLE_MAHASISWA,
            User::ROLE_DOSEN,
            User::ROLE_TU,
            User::ROLE_AKADEMIK,
            User::ROLE_SUPERADMIN,
        ])) {
            if ($roleFilter === User::ROLE_SUPERADMIN) {
                $query->whereIn('role', [User::ROLE_SUPERADMIN, 'admin']);
            } else {
                $query->where('role', $roleFilter);
            }
        }

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('npm', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhere('nidn', 'like', "%{$search}%");
            });
        }

        $users = $query->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total' => User::count(),
            'mahasiswa' => User::where('role', User::ROLE_MAHASISWA)->count(),
            'dosen' => User::whereIn('role', [User::ROLE_DOSEN, 'lecturer'])->count(),
            'tu' => User::where('role', User::ROLE_TU)->count(),
            'akademik' => User::where('role', User::ROLE_AKADEMIK)->count(),
            'superadmin' => User::whereIn('role', [User::ROLE_SUPERADMIN, 'admin'])->count(),
        ];

        $facultyDepartmentMap = [
            'Fakultas Sains dan Terapan (FAST)' => [
                'Teknik Informatika (S1)',
                'Sistem Informasi (S1)',
                'Fisika Terapan (S1)',
            ],
            'Fakultas Ilmu Komputer & Sistem Informasi (FIKSI)' => [
                'Teknik Informatika (S1)',
                'Sistem Informasi (S1)',
                'Rekayasa Perangkat Lunak (S1)',
            ],
            'Fakultas Teknologi Industri (FTI)' => [
                'Teknik Industri (S1)',
                'Teknik Mesin (S1)',
                'Teknik Elektro (S1)',
            ],
            'Fakultas Teknik Sipil & Perencanaan (FTSP)' => [
                'Teknik Sipil (S1)',
                'Arsitektur (S1)',
                'Perencanaan Wilayah & Kota (S1)',
            ],
            'Fakultas Ekonomi (FE)' => [
                'Manajemen (S1)',
                'Akuntansi (S1)',
                'Bisnis Digital (S1)',
            ],
            'Fakultas Ilmu Sosial & Sastra (FASOS)' => [
                'Ilmu Komunikasi (S1)',
                'Hubungan Internasional (S1)',
                'Sastra Inggris (S1)',
            ],
            'Fakultas Matematika & Ilmu Pengetahuan Alam (FMIPA)' => [
                'Matematika (S1)',
                'Fisika (S1)',
                'Kimia (S1)',
            ],
            'Fakultas Pertanian (FAPERTA)' => [
                'Agroteknologi (S1)',
                'Agribisnis (S1)',
            ],
            'Fakultas Hukum (FH)' => [
                'Ilmu Hukum (S1)',
            ],
            'Biro Administrasi Akademik & Kemahasiswaan (BAAK)' => [
                'Layanan Akademik & Roster Perkuliahan',
                'Subbag Registrasi & SIAKAD',
                'Subbag Evaluasi & Nilai Akhir',
            ],
            'Pusat Data dan Informasi (PUSDATIN)' => [
                'Tata Kelola Sistem Digital & Keamanan',
                'Infrastruktur Server & Jaringan',
                'Pengembangan Aplikasi & Integrasi',
            ],
            'Tata Usaha Fakultas' => [
                'Tata Usaha & Pelayanan Perkuliahan',
                'Administrasi Ujian & Presensi',
                'Pelayanan Mahasiswa & Surat Rekomendasi',
            ],
        ];

        // Tambahkan fakultas & program studi yang telah tersimpan di database
        $existingUsers = User::whereNotNull('faculty')
            ->where('faculty', '!=', '')
            ->select('faculty', 'department')
            ->distinct()
            ->get();

        foreach ($existingUsers as $item) {
            $fac = trim($item->faculty);
            $dept = trim($item->department ?? '');
            if (! isset($facultyDepartmentMap[$fac])) {
                $facultyDepartmentMap[$fac] = [];
            }
            if (! empty($dept) && ! in_array($dept, $facultyDepartmentMap[$fac])) {
                $facultyDepartmentMap[$fac][] = $dept;
            }
        }

        $lecturersList = User::whereIn('role', [User::ROLE_DOSEN, 'lecturer'])
            ->select('id', 'name', 'nip', 'nidn', 'faculty', 'department', 'email')
            ->orderBy('name')
            ->get();

        return Inertia::render('Admin/Users/Index', [
            'users' => $users,
            'filters' => [
                'role' => $roleFilter,
                'search' => $search,
            ],
            'stats' => $stats,
            'rolesList' => [
                ['value' => User::ROLE_MAHASISWA, 'label' => 'Mahasiswa'],
                ['value' => User::ROLE_DOSEN, 'label' => 'Dosen Pengampu'],
                ['value' => User::ROLE_TU, 'label' => 'Tata Usaha (TU)'],
                ['value' => User::ROLE_AKADEMIK, 'label' => 'Bagian Akademik (BAAK)'],
                ['value' => User::ROLE_SUPERADMIN, 'label' => 'Super Admin'],
            ],
            'facultyDepartmentMap' => $facultyDepartmentMap,
            'lecturersList' => $lecturersList,
        ]);
    }

    /**
     * Simpan pengguna baru dengan salah satu dari 5 peran.
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403, 'Hanya Super Administrator yang berhak menambah pengguna baru.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', 'string', Rule::in([
                User::ROLE_MAHASISWA,
                User::ROLE_DOSEN,
                User::ROLE_TU,
                User::ROLE_AKADEMIK,
                User::ROLE_SUPERADMIN,
                'admin',
                'lecturer',
            ])],
            'npm' => ['nullable', 'string', 'max:50', 'unique:users,npm'],
            'nip' => ['nullable', 'string', 'max:50', 'unique:users,nip'],
            'nidn' => ['nullable', 'string', 'max:50', 'unique:users,nidn'],
            'faculty' => ['nullable', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
            'academic_title' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'siakad_status' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'password' => ['nullable', 'string', 'min:6'],
        ], [
            'email.unique' => 'Alamat email ini sudah terdaftar di sistem.',
            'npm.unique' => 'NPM ini sudah terdaftar di sistem.',
            'nip.unique' => 'NIP ini sudah terdaftar di sistem.',
            'nidn.unique' => 'NIDN ini sudah terdaftar di sistem.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
        ]);

        $passwordString = ! empty($validated['password']) ? $validated['password'] : 'password';
        $validated['password'] = Hash::make($passwordString);

        // Normalisasi role alias
        if ($validated['role'] === 'admin') {
            $validated['role'] = User::ROLE_SUPERADMIN;
        } elseif ($validated['role'] === 'lecturer') {
            $validated['role'] = User::ROLE_DOSEN;
        }

        // Konversi string kosong ke null untuk mencegah pelanggaran unique index PostgreSQL
        $validated['npm'] = ! empty($validated['npm']) ? trim($validated['npm']) : null;
        $validated['nip'] = ! empty($validated['nip']) ? trim($validated['nip']) : null;
        $validated['nidn'] = ! empty($validated['nidn']) ? trim($validated['nidn']) : null;

        // Pembersihan field sesuai kebutuhan spesifik per role
        if ($validated['role'] === User::ROLE_MAHASISWA) {
            $validated['nip'] = null;
            $validated['nidn'] = null;
            $validated['academic_title'] = null;
            $validated['siakad_status'] = $validated['siakad_status'] ?? 'Terverifikasi Aktif (KRS SIAKAD)';
        } elseif ($validated['role'] === User::ROLE_DOSEN) {
            $validated['npm'] = null;
            $validated['siakad_status'] = $validated['siakad_status'] ?? 'Dosen Tetap Terverifikasi (SIAKAD)';
        } else {
            // TU, Akademik, Superadmin
            $validated['npm'] = null;
            $validated['nidn'] = null;
            $validated['siakad_status'] = $validated['siakad_status'] ?? 'Pegawai Aktif UKRI';
        }

        User::create($validated);

        return back()->with('success', "Pengguna {$validated['name']} dengan role {$validated['role']} berhasil ditambahkan.");
    }

    /**
     * Perbarui data pengguna dan hak akses perannya.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403, 'Hanya Super Administrator yang berhak memperbarui data pengguna.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'role' => ['required', 'string', Rule::in([
                User::ROLE_MAHASISWA,
                User::ROLE_DOSEN,
                User::ROLE_TU,
                User::ROLE_AKADEMIK,
                User::ROLE_SUPERADMIN,
                'admin',
                'lecturer',
            ])],
            'npm' => ['nullable', 'string', 'max:50', Rule::unique('users', 'npm')->ignore($user->id)],
            'nip' => ['nullable', 'string', 'max:50', Rule::unique('users', 'nip')->ignore($user->id)],
            'nidn' => ['nullable', 'string', 'max:50', Rule::unique('users', 'nidn')->ignore($user->id)],
            'faculty' => ['nullable', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
            'academic_title' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'siakad_status' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'password' => ['nullable', 'string', 'min:6'],
        ], [
            'email.unique' => 'Alamat email ini sudah terdaftar di sistem.',
            'npm.unique' => 'NPM ini sudah terdaftar di sistem.',
            'nip.unique' => 'NIP ini sudah terdaftar di sistem.',
            'nidn.unique' => 'NIDN ini sudah terdaftar di sistem.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
        ]);

        if (! empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        // Normalisasi role alias
        if ($validated['role'] === 'admin') {
            $validated['role'] = User::ROLE_SUPERADMIN;
        } elseif ($validated['role'] === 'lecturer') {
            $validated['role'] = User::ROLE_DOSEN;
        }

        // Konversi string kosong ke null
        $validated['npm'] = ! empty($validated['npm']) ? trim($validated['npm']) : null;
        $validated['nip'] = ! empty($validated['nip']) ? trim($validated['nip']) : null;
        $validated['nidn'] = ! empty($validated['nidn']) ? trim($validated['nidn']) : null;

        // Pembersihan field sesuai kebutuhan spesifik per role
        if ($validated['role'] === User::ROLE_MAHASISWA) {
            $validated['nip'] = null;
            $validated['nidn'] = null;
            $validated['academic_title'] = null;
        } elseif (in_array($validated['role'], [User::ROLE_DOSEN, 'lecturer'])) {
            $validated['npm'] = null;
        } else {
            $validated['npm'] = null;
            $validated['nidn'] = null;
        }

        $user->update($validated);

        return back()->with('success', "Data pengguna {$user->name} berhasil diperbarui.");
    }

    /**
     * Hapus pengguna dari sistem.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403, 'Hanya Super Administrator yang berhak menghapus pengguna.');

        if ($request->user()->id === $user->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.');
        }

        $userName = $user->name;
        $user->delete();

        return back()->with('success', "Akun pengguna {$userName} berhasil dihapus.");
    }
}
