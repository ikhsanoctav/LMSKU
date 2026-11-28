<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\CourseSession;
use App\Models\GradeSyncLog;
use App\Models\User;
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
}
