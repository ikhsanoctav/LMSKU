<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Course;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user();

        if ($user->isStudent()) {
            $enrolledCourses = $user->enrolledCourses()
                ->wherePivot('status', 'active')
                ->with('lecturer')
                ->get();

            if ($enrolledCourses->isEmpty()) {
                $enrolledCourses = Course::with('lecturer')->take(6)->get();
            }

            $totalSks = (int) $enrolledCourses->sum('credits');
            $activeCoursesCount = $enrolledCourses->count();

            // Ekstraksi tahun angkatan dari 2 digit pertama NPM (misal 2210... -> 2022)
            $npmDigits = preg_replace('/[^0-9]/', '', (string) $user->npm);
            $batchYear = strlen($npmDigits) >= 2 ? '20'.substr($npmDigits, 0, 2) : '2022';

            $academicRecord = [
                'role_label' => 'Mahasiswa Aktif',
                'npm' => $user->npm ?? '2210631170006',
                'batch_year' => $batchYear,
                'program_study' => $user->department ?? 'Teknik Informatika',
                'degree' => 'S1 (Sarjana Komputer)',
                'faculty' => $user->faculty ?? 'Fakultas Sains dan Terapan (FAST)',
                'current_semester' => 'Semester 4 (Genap)',
                'academic_advisor' => 'Dr. Ir. Fauzi Hasan, M.Kom.',
                'academic_advisor_nip' => '198503122010121002',
                'academic_status' => 'Mahasiswa Reguler Aktif',
                'krs_status' => 'KRS Disetujui BAAK & Dosen Wali',
                'total_sks_active' => $totalSks > 0 ? $totalSks : 20,
                'total_sks_earned' => 78,
                'gpa_cumulative' => '3.82',
                'gpa_semester' => '3.85',
                'active_courses_count' => $activeCoursesCount > 0 ? $activeCoursesCount : 6,
                'campus_base' => 'Kampus Halimun & Kampus Terpadu UKRI Bandung',
                'siakad_sso_status' => $user->siakad_status ?? 'Mahasiswa Aktif (KRS Disetujui BAAK)',
                'courses' => $enrolledCourses->map(fn ($c) => [
                    'id' => $c->id,
                    'code' => $c->code,
                    'name' => $c->name,
                    'class_code' => $c->class_code,
                    'credits' => $c->credits,
                    'lecturer' => $c->lecturer?->name ?? 'Dosen Pengampu',
                    'schedule' => ($c->schedule_day && $c->schedule_time) ? "{$c->schedule_day}, {$c->schedule_time}" : 'Sesuai Jadwal SIAKAD',
                    'room' => $c->room ?? 'R. Teori / Lab',
                ]),
            ];
        } else {
            $roleLabel = match ($user->role) {
                'superadmin', 'admin' => 'Super Administrator',
                'akademik' => 'Bagian Akademik (BAAK)',
                'tu' => 'Tata Usaha (TU) Fakultas',
                'dosen', 'lecturer' => 'Dosen Tetap',
                default => 'Civitas Akademika',
            };

            $functionalTitle = match ($user->role) {
                'superadmin', 'admin' => $user->academic_title ?? 'Kepala Pusat Sistem Informasi (PUSDATIN)',
                'akademik' => $user->academic_title ?? 'Pengelola Administrasi Akademik & SIAKAD',
                'tu' => $user->academic_title ?? 'Pengadministrasi Akademik & Kemahasiswaan Fakultas',
                'dosen', 'lecturer' => $user->academic_title ?? 'Lektor Kepala',
                default => 'Staf UKRI',
            };

            $rank = match ($user->role) {
                'superadmin', 'admin' => 'Administrator Sistem & Keamanan LMS',
                'akademik' => 'Staf Administrasi Akademik BAAK',
                'tu' => 'Staf Pelayanan Perkuliahan & Absensi FAST',
                'dosen', 'lecturer' => 'Pembina Tingkat I (IV/b)',
                default => 'Pegawai UKRI',
            };

            $academicRecord = [
                'role_label' => $roleLabel,
                'functional_title' => $functionalTitle,
                'rank' => $rank,
                'education_level' => in_array($user->role, ['dosen', 'lecturer']) ? 'S3 - Doktor Ilmu Komputer' : 'S1 / S2 - Sistem Informasi Terapan',
                'certification_status' => in_array($user->role, ['dosen', 'lecturer']) ? 'Sertifikasi Dosen Nasional (Serdos Dikti)' : 'Sertifikasi Operator & Sistem SIAKAD Dikti',
                'decree_number' => match ($user->role) {
                    'superadmin', 'admin' => 'SK-REKTOR-ADMIN/2020/PUSDATIN-01',
                    'akademik' => 'SK-REKTOR/BAAK/2021/0415',
                    'tu' => 'SK-DEKAN-FAST/TU/2022/0820',
                    default => 'SK-YAYASAN-UKRI/2018/D-0412',
                },
                'employment_status' => match ($user->role) {
                    'superadmin', 'admin' => 'Super Administrator PUSDATIN UKRI',
                    'akademik' => 'Staf Biro Administrasi Akademik (BAAK)',
                    'tu' => 'Staf Tata Usaha Fakultas FAST UKRI',
                    default => 'Dosen Tetap Yayasan UKRI',
                },
                'campus_base' => 'Kampus Halimun & Kampus Terpadu UKRI Bandung',
                'siakad_sso_status' => $user->siakad_status ?? 'Terverifikasi Aktif (SSO SIAKAD UKRI)',
            ];
        }

        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $user instanceof MustVerifyEmail,
            'status' => session('status'),
            'academicRecord' => $academicRecord,
        ]);
    }

    /**
     * Perbarui foto profil pengguna.
     */
    public function updateAvatar(Request $request): RedirectResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ]);

        $user = $request->user();

        if ($user->avatar && str_starts_with($user->avatar, '/storage/avatars/')) {
            $oldPath = str_replace('/storage/', '', $user->avatar);
            if (Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }
        }

        $path = $request->file('avatar')->store('avatars', 'public');
        $user->avatar = '/storage/'.$path;
        $user->save();

        return back()->with('success', 'Foto profil berhasil diperbarui.');
    }

    /**
     * Hapus foto profil pengguna dan kembali ke inisial.
     */
    public function destroyAvatar(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->avatar && str_starts_with($user->avatar, '/storage/avatars/')) {
            $oldPath = str_replace('/storage/', '', $user->avatar);
            if (Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }
        }

        $user->avatar = null;
        $user->save();

        return back()->with('success', 'Foto profil berhasil dihapus.');
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
