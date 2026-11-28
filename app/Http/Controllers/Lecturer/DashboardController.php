<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\GradeSyncLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Tampilkan dasbor pengampu dengan kartu kelas otomatis hasil provisioning SIAKAD.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        // Ambil kelas yang diampu dosen
        $coursesQuery = Course::query();
        if ($user->isLecturer()) {
            $coursesQuery->where('lecturer_id', $user->id);
        }

        $courses = $coursesQuery
            ->with(['lecturer'])
            ->withCount([
                'enrollments as students_count',
                'assignments as assignments_count',
                'sessions as sessions_count',
            ])
            ->orderBy('code')
            ->get();

        // Hitung tugas menunggu penilaian per kelas
        $courseIds = $courses->pluck('id');

        $pendingGradingCount = $courseIds->isNotEmpty()
            ? AssignmentSubmission::whereHas('assignment', function ($q) use ($courseIds) {
                $q->whereIn('course_id', $courseIds);
            })->whereNull('score')->count()
            : 0;

        $totalSubmissions = $courseIds->isNotEmpty()
            ? AssignmentSubmission::whereHas('assignment', function ($q) use ($courseIds) {
                $q->whereIn('course_id', $courseIds);
            })->count()
            : 0;

        $totalStudents = $courseIds->isNotEmpty()
            ? CourseEnrollment::whereIn('course_id', $courseIds)->distinct('student_id')->count('student_id')
            : 0;

        // Tambahkan hitungan pending per kelas
        $coursesWithPending = $courses->map(function ($c) {
            $pending = AssignmentSubmission::whereHas('assignment', function ($q) use ($c) {
                $q->where('course_id', $c->id);
            })->whereNull('score')->count();

            $c->pending_grading_count = $pending;

            return $c;
        });

        // Ambil submisi pending terbaru untuk antrean koreksi cepat
        $pendingSubmissions = $courseIds->isNotEmpty()
            ? AssignmentSubmission::whereHas('assignment', function ($q) use ($courseIds) {
                $q->whereIn('course_id', $courseIds);
            })
                ->whereNull('score')
                ->with(['student', 'assignment.course'])
                ->latest('submitted_at')
                ->take(5)
                ->get()
            : collect();

        $recentSyncLogs = $courseIds->isNotEmpty()
            ? GradeSyncLog::whereIn('course_id', $courseIds)
                ->with(['course'])
                ->latest()
                ->take(3)
                ->get()
            : collect();

        return Inertia::render('Lecturer/Dashboard', [
            'courses' => $coursesWithPending,
            'pendingSubmissions' => $pendingSubmissions,
            'recentSyncLogs' => $recentSyncLogs,
            'stats' => [
                'total_courses' => $courses->count(),
                'total_students' => $totalStudents,
                'pending_grading' => $pendingGradingCount,
                'total_submissions' => $totalSubmissions,
                'academic_year' => '2025/2026',
                'semester_type' => 'Genap',
            ],
        ]);
    }
}
