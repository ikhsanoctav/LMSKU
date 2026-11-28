<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Services\SiakadSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProvisioningController extends Controller
{
    /**
     * Tampilkan panel Automated Course & Roster Provisioning (/admin/provisioning).
     */
    public function index(): Response
    {
        $courses = Course::with(['lecturer'])
            ->withCount([
                'enrollments as active_students_count' => fn ($q) => $q->where('status', 'active'),
                'enrollments as dropped_students_count' => fn ($q) => $q->where('status', 'dropped'),
                'sessions as total_sessions',
            ])
            ->orderBy('code')
            ->get();

        $stats = [
            'total_courses' => $courses->count(),
            'total_active_students' => CourseEnrollment::where('status', 'active')->count(),
            'total_dropped_students' => CourseEnrollment::where('status', 'dropped')->count(),
            'academic_year' => '2025/2026',
            'semester' => 'Genap',
        ];

        return Inertia::render('Admin/Provisioning/Index', [
            'courses' => $courses,
            'stats' => $stats,
        ]);
    }

    /**
     * Pemicu manual Automated Provisioning SIAKAD -> LMS.
     */
    public function trigger(Request $request, SiakadSyncService $syncService): RedirectResponse
    {
        $result = $syncService->provisionCoursesAndRostersFromSiakad();

        $message = "Automated Provisioning Berhasil: {$result['synced_courses_count']} kelas aktif diperbarui, {$result['active_enrollments_count']} mahasiswa aktif, {$result['dropped_enrollments_count']} dropped (batal tambah).";

        return back()->with('success', $message);
    }
}
