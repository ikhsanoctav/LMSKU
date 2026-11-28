<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SyncGradesToSiakadJob;
use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\CourseSession;
use App\Models\GradeSyncLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AcademicMonitoringController extends Controller
{
    /**
     * Tampilkan panel monitoring perkuliahan institusional (Bagian Akademik / BAAK & Superadmin).
     */
    public function index(Request $request): Response
    {
        $departmentFilter = $request->query('department', 'all');
        $search = $request->query('search', '');

        $query = Course::with(['lecturer'])
            ->withCount([
                'enrollments as active_students_count' => fn ($q) => $q->where('status', 'active'),
                'sessions as total_sessions',
                'assignments as total_assignments',
            ]);

        if ($departmentFilter !== 'all') {
            $query->where('department', $departmentFilter);
        }

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('class_code', 'like', "%{$search}%")
                    ->orWhereHas('lecturer', fn ($lq) => $lq->where('name', 'like', "%{$search}%"));
            });
        }

        $courses = $query->orderBy('code')->paginate(12)->withQueryString();

        // Hitung metrik akademik menyeluruh
        $totalCourses = Course::count();
        $totalSessionsCreated = CourseSession::count();
        $expectedSessions = $totalCourses * 16;
        $sessionCompletionRate = $expectedSessions > 0 ? (int) round(($totalSessionsCreated / $expectedSessions) * 100) : 0;

        $coursesWithLockedGrades = Course::where('grade_status', 'locked')->count();
        $coursesWithSyncedGrades = Course::whereNotNull('grade_synced_at')->count();

        $stats = [
            'total_courses' => $totalCourses,
            'total_lecturers' => User::whereIn('role', ['dosen', 'lecturer'])->count(),
            'total_materials' => CourseMaterial::count(),
            'total_sessions_created' => $totalSessionsCreated,
            'expected_sessions' => $expectedSessions,
            'session_completion_rate' => $sessionCompletionRate,
            'courses_with_locked_grades' => $coursesWithLockedGrades,
            'courses_with_synced_grades' => $coursesWithSyncedGrades,
            'total_sync_logs' => GradeSyncLog::count(),
        ];

        $departments = Course::select('department')->distinct()->pluck('department')->filter()->values();

        return Inertia::render('Admin/Monitoring/Index', [
            'courses' => $courses,
            'stats' => $stats,
            'departments' => $departments,
            'filters' => [
                'department' => $departmentFilter,
                'search' => $search,
            ],
        ]);
    }

    /**
     * Setujui dan Validasi Rekapitulasi Nilai Akhir (BAAK & Superadmin).
     */
    public function approveGrades(Request $request, Course $course): RedirectResponse
    {
        abort_unless($request->user()->isAcademic() || $request->user()->isSuperAdmin(), 403, 'Hanya Bagian Akademik (BAAK) atau Super Administrator yang berhak memvalidasi nilai.');

        $course->update([
            'grade_status' => 'approved',
            'grade_approved_at' => now(),
            'grade_rejection_notes' => null,
        ]);

        return back()->with('success', "Nilai akhir mata kuliah {$course->code} - {$course->name} ({$course->class_code}) telah disetujui BAAK dan siap disinkronkan ke SIAKAD.");
    }

    /**
     * Kembalikan Nilai ke Dosen Pengampu untuk Perbaikan / Revisi.
     */
    public function rejectGrades(Request $request, Course $course): RedirectResponse
    {
        abort_unless($request->user()->isAcademic() || $request->user()->isSuperAdmin(), 403, 'Hanya Bagian Akademik (BAAK) atau Super Administrator yang berhak mengembalikan nilai.');

        $validated = $request->validate([
            'notes' => ['required', 'string', 'max:500'],
        ], [
            'notes.required' => 'Catatan alasan perbaikan nilai wajib disertakan untuk dosen pengampu.',
        ]);

        $course->update([
            'grade_status' => 'rejected',
            'grade_rejection_notes' => $validated['notes'],
        ]);

        return back()->with('success', "Nilai mata kuliah {$course->code} berhasil dikembalikan ke Dosen Pengampu dengan catatan perbaikan.");
    }

    /**
     * Sinkronisasikan Nilai yang telah Disetujui BAAK ke Gateway SIAKAD.
     */
    public function syncGrades(Request $request, Course $course): RedirectResponse
    {
        abort_unless($request->user()->isAcademic() || $request->user()->isSuperAdmin(), 403, 'Hanya Bagian Akademik (BAAK) atau Super Administrator yang berhak menyinkronkan nilai ke SIAKAD.');

        SyncGradesToSiakadJob::dispatchSync($course->id, $request->user()->id);

        return back()->with('success', "Rekapitulasi nilai mata kuliah {$course->code} berhasil disinkronkan ke gateway SIAKAD.");
    }
}
