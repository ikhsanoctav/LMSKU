<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\SessionAttendance;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Tampilkan dasbor mahasiswa dengan daftar mata kuliah hasil sinkronisasi KRS SIAKAD.
     */
    public function index(Request $request): Response
    {
        $student = $request->user();

        // 1. Ambil daftar mata kuliah KRS mahasiswa yang berstatus aktif
        $enrolledQuery = $student->enrolledCourses()
            ->wherePivot('status', 'active')
            ->with(['lecturer'])
            ->withCount([
                'sessions as sessions_count',
                'assignments as assignments_count',
            ])
            ->orderBy('code');

        $courses = $enrolledQuery->get();

        // Jika mahasiswa belum terdaftar pada kelas (misal demo akun baru), ambil seluruh kelas aktif
        if ($courses->isEmpty()) {
            $courses = Course::with(['lecturer'])
                ->withCount([
                    'sessions as sessions_count',
                    'assignments as assignments_count',
                ])
                ->orderBy('code')
                ->get();
        }

        $courseIds = $courses->pluck('id');

        // 2. Kalkulasi statistik kehadiran SIAKAD & progres tugas per kelas
        $totalSessionsAttended = 0;
        $totalSessionsRecorded = 0;

        $coursesWithMetrics = $courses->map(function ($course) use ($student, &$totalSessionsAttended, &$totalSessionsRecorded) {
            // Ambil data presensi SIAKAD mahasiswa untuk mata kuliah ini
            $sessionIds = $course->sessions()->pluck('id');
            $attendances = SessionAttendance::where('student_id', $student->id)
                ->whereIn('course_session_id', $sessionIds)
                ->get();

            $recordedCount = $attendances->count();
            $hadirCount = $attendances->where('status', 'hadir')->count();

            if ($recordedCount > 0) {
                $totalSessionsRecorded += $recordedCount;
                $totalSessionsAttended += $hadirCount;
                $attendanceRate = (int) round(($hadirCount / $recordedCount) * 100);
            } else {
                $attendanceRate = 100; // Default status jika belum ada presensi yang diisi
            }

            // Hitung tugas yang telah dikumpulkan mahasiswa pada kelas ini
            $assignmentIds = Assignment::where('course_id', $course->id)->pluck('id');
            $submittedCount = AssignmentSubmission::where('student_id', $student->id)
                ->whereIn('assignment_id', $assignmentIds)
                ->count();

            $totalAssignments = $assignmentIds->count();
            $taskProgress = $totalAssignments > 0 ? (int) round(($submittedCount / $totalAssignments) * 100) : 100;

            $course->attendance_rate = $attendanceRate;
            $course->submitted_assignments_count = $submittedCount;
            $course->task_progress = $taskProgress;

            return $course;
        });

        // 3. Ambil daftar tugas perkuliahan terdekat (Upcoming Deadlines)
        $assignments = Assignment::whereIn('course_id', $courseIds)
            ->with(['course.lecturer'])
            ->orderBy('due_date', 'asc')
            ->get();

        $submissions = AssignmentSubmission::where('student_id', $student->id)
            ->whereIn('assignment_id', $assignments->pluck('id'))
            ->get()
            ->keyBy('assignment_id');

        $now = Carbon::now();

        $upcomingTasks = $assignments->map(function ($assignment) use ($submissions, $now) {
            $sub = $submissions->get($assignment->id);
            $isSubmitted = (bool) $sub;
            $score = $sub?->score;
            $dueDate = $assignment->due_date ? Carbon::parse($assignment->due_date) : null;

            $isOverdue = $dueDate && $now->gt($dueDate);
            $hoursLeft = $dueDate ? $now->diffInHours($dueDate, false) : 999;
            $isUrgent = ! $isSubmitted && $hoursLeft >= 0 && $hoursLeft <= 48;

            if ($score !== null) {
                $statusLabel = 'Sudah Dinilai';
                $statusClass = 'bg-emerald-100 text-emerald-800 border-emerald-300';
            } elseif ($isSubmitted) {
                $statusLabel = $sub->is_late ? 'Terkumpul Terlambat' : 'Sudah Dikumpulkan';
                $statusClass = 'bg-blue-100 text-blue-800 border-blue-300';
            } elseif ($isOverdue) {
                $statusLabel = 'Terlewat Tenggat';
                $statusClass = 'bg-red-100 text-red-800 border-red-300';
            } else {
                $statusLabel = 'Belum Dikumpulkan';
                $statusClass = 'bg-amber-100 text-amber-800 border-amber-300';
            }

            return [
                'id' => $assignment->id,
                'course_id' => $assignment->course_id,
                'course_code' => $assignment->course->code,
                'course_name' => $assignment->course->name,
                'lecturer_name' => $assignment->course->lecturer?->name ?? 'Dosen Pengampu',
                'title' => $assignment->title,
                'due_date' => $assignment->due_date ? $assignment->due_date->toIso8601String() : null,
                'due_date_human' => $dueDate ? $dueDate->diffForHumans() : 'Tidak ada tenggat',
                'due_date_formatted' => $dueDate ? $dueDate->translatedFormat('d M Y, H:i').' WIB' : '-',
                'is_submitted' => $isSubmitted,
                'submission_id' => $sub?->id,
                'score' => $score,
                'is_late' => $sub?->is_late ?? false,
                'is_urgent' => $isUrgent,
                'status_label' => $statusLabel,
                'status_class' => $statusClass,
            ];
        });

        // 4. Hitung ringkasan statistik mahasiswa
        $totalCredits = $courses->sum('credits');
        $pendingTasksCount = $upcomingTasks->where('is_submitted', false)->where('status_label', '!=', 'Terlewat Tenggat')->count();
        $overallAttendanceRate = $totalSessionsRecorded > 0
            ? (int) round(($totalSessionsAttended / $totalSessionsRecorded) * 100)
            : 96;

        return Inertia::render('Student/Dashboard', [
            'courses' => $coursesWithMetrics,
            'upcomingTasks' => $upcomingTasks,
            'stats' => [
                'total_credits' => $totalCredits,
                'total_courses' => $courses->count(),
                'pending_tasks_count' => $pendingTasksCount,
                'overall_attendance_rate' => $overallAttendanceRate,
                'academic_year' => '2025/2026',
                'semester_type' => 'Genap',
            ],
        ]);
    }
}
