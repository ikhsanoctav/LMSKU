<?php

use App\Http\Controllers\Admin\AcademicMonitoringController as AdminAcademicMonitoringController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\InstitutionController as AdminInstitutionController;
use App\Http\Controllers\Admin\ProvisioningController as AdminProvisioningController;
use App\Http\Controllers\Admin\RosterEnrollmentController as AdminRosterEnrollmentController;
use App\Http\Controllers\Admin\ScheduleController as AdminScheduleController;
use App\Http\Controllers\Admin\SyncLogController as AdminSyncLogController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Lecturer\AssignmentController;
use App\Http\Controllers\Lecturer\CourseBuilderController;
use App\Http\Controllers\Lecturer\DashboardController as LecturerDashboardController;
use App\Http\Controllers\Lecturer\GradebookController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Student\CourseController as StudentCourseController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Web Routes - LMS Universitas Kebangsaan Republik Indonesia (UKRI)
|--------------------------------------------------------------------------
|
| Rute aplikasi LMS dengan pembagian wewenang 5 peran:
| 1. Mahasiswa   : Akses materi, kuis, pengumpulan tugas perkuliahan.
| 2. Dosen       : Isi 16 sesi pertemuan, upload materi, koreksi nilai.
| 3. TU          : Atur jadwal kuliah sesuai SIAKAD & input mahasiswa ke sistem.
| 4. Akademik    : Monitoring 16 pertemuan, kelengkapan nilai, dan provisioning.
| 5. Super Admin : Akses penuh seluruh modul dan konfigurasi sistem.
|
*/

// =========================================================================
// 1. PUBLIC & PORTAL UTAMA
// =========================================================================

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

// Pusat Bantuan & Helpdesk Redirect ke WhatsApp Resmi
Route::redirect('/pusat-bantuan', 'https://wa.me/6287779723709?text=Halo%20Helpdesk%20LMS%20UKRI%2C%20saya%20butuh%20bantuan')->name('help.whatsapp');
Route::redirect('/bantuan', 'https://wa.me/6287779723709?text=Halo%20Helpdesk%20LMS%20UKRI%2C%20saya%20butuh%20bantuan');
Route::redirect('/help', 'https://wa.me/6287779723709?text=Halo%20Helpdesk%20LMS%20UKRI%2C%20saya%20butuh%20bantuan');
Route::redirect('/helpdesk', 'https://wa.me/6287779723709?text=Halo%20Helpdesk%20LMS%20UKRI%2C%20saya%20butuh%20bantuan');

// =========================================================================
// 2. SMART DASHBOARD REDIRECTOR (BERDASARKAN 5 ROLE)
// =========================================================================

Route::get('/dashboard', function (Request $request) {
    $user = $request->user();

    if (! $user) {
        return redirect()->route('login');
    }

    // Role Super Admin, Akademik (BAAK), atau Tata Usaha (TU)
    if ($user->isAdmin()) {
        return redirect()->route('admin.dashboard');
    }

    // Role Dosen Pengampu
    if ($user->isLecturer()) {
        return redirect()->route('lecturer.dashboard');
    }

    // Default: Role Mahasiswa
    return redirect()->route('student.dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// =========================================================================
// 3. MODUL DOSEN (LECTURER MODULE) - SINKRONISASI SIAKAD
// =========================================================================

Route::middleware(['auth', 'role:dosen,lecturer,superadmin,admin'])
    ->prefix('lecturer')
    ->name('lecturer.')
    ->group(function () {
        // A. Dasbor Pengampu
        Route::get('/dashboard', [LecturerDashboardController::class, 'index'])->name('dashboard');

        // B. Course Builder & 16 Pertemuan Perkuliahan
        Route::get('/courses/{course}', [CourseBuilderController::class, 'show'])->name('courses.show');
        Route::post('/courses/{course}/sessions', [CourseBuilderController::class, 'storeSession'])->name('courses.sessions.store');
        Route::put('/courses/{course}/sessions/{session}', [CourseBuilderController::class, 'updateSession'])->name('courses.sessions.update');
        Route::post('/courses/{course}/sessions/{session}/materials', [CourseBuilderController::class, 'storeMaterial'])->name('courses.sessions.materials.store');
        Route::post('/courses/{course}/sessions/{session}/open-attendance', [CourseBuilderController::class, 'openAttendance'])->name('courses.sessions.attendance.open');
        Route::post('/courses/{course}/sessions/{session}/close-attendance', [CourseBuilderController::class, 'closeAttendance'])->name('courses.sessions.attendance.close');
        Route::post('/courses/{course}/sessions/{session}/sync-attendance', [CourseBuilderController::class, 'syncSessionAttendance'])->name('courses.sessions.attendance.sync');
        Route::post('/courses/{course}/sync-siakad-sessions', [CourseBuilderController::class, 'syncSessionsFromSiakad'])->name('courses.sessions.siakad.sync');
        Route::patch('/materials/{material}/visibility', [CourseBuilderController::class, 'updateVisibility'])->name('materials.visibility');
        Route::delete('/materials/{material}', [CourseBuilderController::class, 'destroyMaterial'])->name('materials.destroy');

        // C. Manajemen Penugasan & Ruang Koreksi
        Route::get('/courses/{course}/assignments', [AssignmentController::class, 'index'])->name('courses.assignments');
        Route::post('/courses/{course}/assignments', [AssignmentController::class, 'store'])->name('courses.assignments.store');
        Route::put('/assignments/{assignment}', [AssignmentController::class, 'update'])->name('assignments.update');
        Route::delete('/assignments/{assignment}', [AssignmentController::class, 'destroy'])->name('assignments.destroy');
        Route::get('/assignments/{assignment}/grade', [AssignmentController::class, 'gradeWorkspace'])->name('assignments.grade');
        Route::post('/submissions/{submission}/grade', [AssignmentController::class, 'submitScore'])->name('submissions.grade');

        // D. Buku Nilai & Sinkronisasi Nilai Akhir ke SIAKAD
        Route::get('/courses/{course}/gradebook', [GradebookController::class, 'show'])->name('courses.gradebook');
        Route::post('/courses/{course}/gradebook/lock', [GradebookController::class, 'toggleLock'])->name('courses.gradebook.lock');
        Route::post('/courses/{course}/gradebook/submit-approval', [GradebookController::class, 'submitForApproval'])->name('courses.gradebook.submit-approval');
        Route::post('/courses/{course}/gradebook/sync-siakad', [GradebookController::class, 'syncToSiakad'])->name('courses.gradebook.sync');
    });

// =========================================================================
// 4. MODUL MAHASISWA (STUDENT MODULE) - TERINTEGRASI KRS SIAKAD
// =========================================================================

Route::middleware(['auth', 'role:mahasiswa,superadmin,admin'])
    ->prefix('student')
    ->name('student.')
    ->group(function () {
        Route::get('/dashboard', [StudentDashboardController::class, 'index'])->name('dashboard');
        Route::get('/courses/{course}', [StudentCourseController::class, 'show'])->name('courses.show');
        Route::post('/courses/{course}/sessions/{session}/self-attend', [StudentCourseController::class, 'selfAttend'])->name('courses.sessions.self-attend');
        Route::post('/assignments/{assignment}/submit', [StudentCourseController::class, 'submitAssignment'])->name('assignments.submit');
    });

// =========================================================================
// 5. MODUL ADMINISTRASI: SUPER ADMIN, AKADEMIK (BAAK), & TATA USAHA (TU)
// =========================================================================

Route::middleware(['auth', 'role:superadmin,admin,akademik,tu'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        // A. Ringkasan Dasbor Administrasi (Semua Staf Admin/BAAK/TU)
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        // B. Tata Usaha (TU), Akademik (BAAK), & Superadmin: Jadwal Perkuliahan & Roster Kelas
        Route::middleware(['role:superadmin,admin,akademik,tu'])->group(function () {
            // Pengaturan Jadwal Perkuliahan
            Route::get('/schedules', [AdminScheduleController::class, 'index'])->name('schedules.index');
            Route::put('/schedules/{course}', [AdminScheduleController::class, 'update'])->name('schedules.update');

            // Input Mahasiswa & Kelola Roster Kelas
            Route::get('/rosters', [AdminRosterEnrollmentController::class, 'index'])->name('rosters.index');
            Route::get('/rosters/{course}', [AdminRosterEnrollmentController::class, 'show'])->name('rosters.show');
            Route::post('/rosters/{course}/students', [AdminRosterEnrollmentController::class, 'storeStudentAndEnroll'])->name('rosters.store-student');
            Route::post('/rosters/{course}/enroll', [AdminRosterEnrollmentController::class, 'enrollExisting'])->name('rosters.enroll-existing');
            Route::delete('/rosters/{course}/students/{student}', [AdminRosterEnrollmentController::class, 'unenroll'])->name('rosters.unenroll');
        });

        // C. Bagian Akademik (BAAK) & Superadmin: Master Data, Monitoring 16 Pertemuan & Integrasi
        Route::middleware(['role:superadmin,admin,akademik'])->group(function () {
            Route::get('/institutions', [AdminInstitutionController::class, 'index'])->name('institutions.index');
            Route::get('/monitoring', [AdminAcademicMonitoringController::class, 'index'])->name('monitoring.index');
            Route::post('/courses/{course}/grades/approve', [AdminAcademicMonitoringController::class, 'approveGrades'])->name('grades.approve');
            Route::post('/courses/{course}/grades/reject', [AdminAcademicMonitoringController::class, 'rejectGrades'])->name('grades.reject');
            Route::post('/courses/{course}/grades/sync', [AdminAcademicMonitoringController::class, 'syncGrades'])->name('grades.sync');
            Route::get('/provisioning', [AdminProvisioningController::class, 'index'])->name('provisioning');
            Route::post('/provisioning/trigger', [AdminProvisioningController::class, 'trigger'])->name('provisioning.trigger');
            Route::get('/sync-logs', [AdminSyncLogController::class, 'index'])->name('sync-logs');
            Route::post('/sync-logs/{log}/resync', [AdminSyncLogController::class, 'forceResync'])->name('sync-logs.resync');
        });

        // D. Khusus Super Administrator: Manajemen Pengguna & Hak Akses 5 Role
        Route::middleware(['role:superadmin,admin'])->group(function () {
            Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
            Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
            Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
            Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');
        });
    });

// =========================================================================
// 6. NOTIFIKASI & PROFIL PENGGUNA (SEMUA PERAN)
// =========================================================================

Route::middleware('auth')->group(function () {
    Route::post('/notifications/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar.update');
    Route::delete('/profile/avatar', [ProfileController::class, 'destroyAvatar'])->name('profile.avatar.destroy');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// =========================================================================
// 7. SISTEM AUTENTIKASI (LARAVEL BREEZE)
// =========================================================================

require __DIR__.'/auth.php';
