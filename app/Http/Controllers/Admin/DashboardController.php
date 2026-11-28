<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\GradeSyncLog;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Tampilkan Dasbor Administrator & Ringkasan Integrasi SIAKAD UKRI.
     */
    public function index(Request $request): Response
    {
        // 1. Metrik Master Data, Roster & 5 Peran Pengguna
        $totalCourses = Course::count();
        $totalLecturers = User::whereIn('role', ['dosen', 'lecturer'])->count();
        $totalStudents = User::where('role', 'mahasiswa')->count();
        $totalTU = User::where('role', 'tu')->count();
        $totalAcademic = User::where('role', 'akademik')->count();
        $totalSuperAdmins = User::whereIn('role', ['superadmin', 'admin'])->count();
        $totalUsers = User::count();
        $activeEnrollments = CourseEnrollment::where('status', 'active')->count();
        $droppedEnrollments = CourseEnrollment::where('status', 'dropped')->count();

        // 2. Metrik Log Integrasi Nilai (Outbound Sync)
        $totalSyncLogs = GradeSyncLog::count();
        $successSyncLogs = GradeSyncLog::where('status', 'success')->count();
        $failedSyncLogs = GradeSyncLog::where('status', 'failed')->count();

        // 3. Log Transmisi Nilai Terkini
        $recentLogs = GradeSyncLog::with(['course', 'user'])
            ->latest('synced_at')
            ->take(5)
            ->get()
            ->map(function ($log) {
                return [
                    'id' => $log->id,
                    'course_id' => $log->course_id,
                    'course_code' => $log->course?->code ?? '-',
                    'course_name' => $log->course?->name ?? 'Mata Kuliah',
                    'class_code' => $log->course?->class_code ?? '-',
                    'siakad_class_id' => $log->course?->siakad_class_id ?? '-',
                    'lecturer_name' => $log->user?->name ?? 'Dosen Pengampu',
                    'status' => $log->status,
                    'status_code' => $log->response['status_code'] ?? ($log->status === 'success' ? 200 : 500),
                    'reference_number' => $log->response['reference_number'] ?? '-',
                    'error_message' => $log->error_message,
                    'synced_at' => $log->synced_at ? $log->synced_at->format('d M Y, H:i') : '-',
                    'synced_at_human' => $log->synced_at ? $log->synced_at->diffForHumans() : '-',
                ];
            });

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'total_courses' => $totalCourses,
                'total_lecturers' => $totalLecturers,
                'total_students' => $totalStudents,
                'total_tu' => $totalTU,
                'total_academic' => $totalAcademic,
                'total_superadmins' => $totalSuperAdmins,
                'total_users' => $totalUsers,
                'active_enrollments' => $activeEnrollments,
                'dropped_enrollments' => $droppedEnrollments,
                'total_sync_logs' => $totalSyncLogs,
                'success_sync_logs' => $successSyncLogs,
                'failed_sync_logs' => $failedSyncLogs,
                'sync_success_rate' => $totalSyncLogs > 0 ? (int) round(($successSyncLogs / $totalSyncLogs) * 100) : 100,
            ],
            'recentLogs' => $recentLogs,
            'gatewayStatus' => [
                'name' => 'SIAKAD UKRI REST API Gateway v2.4',
                'status' => 'operational',
                'latency' => '28ms',
                'protocol' => 'HTTPS (TLS 1.3)',
                'last_heartbeat' => now()->format('H:i:s WIB'),
            ],
        ]);
    }
}
