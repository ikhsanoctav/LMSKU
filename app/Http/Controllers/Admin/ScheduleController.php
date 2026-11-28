<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ScheduleController extends Controller
{
    /**
     * Tampilkan daftar jadwal perkuliahan seluruh kelas (Pengaturan Jadwal Sesuai SIAKAD).
     */
    public function index(Request $request): Response
    {
        $dayFilter = $request->query('day', 'all');
        $departmentFilter = $request->query('department', 'all');
        $search = $request->query('search', '');

        $query = Course::with(['lecturer'])
            ->withCount([
                'enrollments as active_students_count' => fn ($q) => $q->where('status', 'active'),
                'sessions as total_sessions',
            ]);

        if ($dayFilter !== 'all') {
            $query->where('schedule_day', $dayFilter);
        }

        if ($departmentFilter !== 'all') {
            $query->where('department', $departmentFilter);
        }

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('class_code', 'like', "%{$search}%")
                    ->orWhere('room', 'like', "%{$search}%")
                    ->orWhereHas('lecturer', fn ($lq) => $lq->where('name', 'like', "%{$search}%"));
            });
        }

        $courses = $query->orderBy('code')->paginate(12)->withQueryString();

        $lecturers = User::whereIn('role', ['dosen', 'lecturer'])
            ->select('id', 'name', 'nip', 'nidn')
            ->orderBy('name')
            ->get();

        $departments = Course::select('department')->distinct()->pluck('department')->filter()->values();

        $stats = [
            'total_classes' => Course::count(),
            'scheduled_classes' => Course::whereNotNull('schedule_day')->whereNotNull('schedule_time')->count(),
            'unscheduled_classes' => Course::whereNull('schedule_day')->orWhereNull('schedule_time')->count(),
            'total_rooms' => Course::distinct('room')->whereNotNull('room')->count(),
        ];

        return Inertia::render('Admin/Schedules/Index', [
            'courses' => $courses,
            'lecturers' => $lecturers,
            'departments' => $departments,
            'filters' => [
                'day' => $dayFilter,
                'department' => $departmentFilter,
                'search' => $search,
            ],
            'stats' => $stats,
            'daysList' => ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'],
        ]);
    }

    /**
     * Perbarui jadwal perkuliahan kelas sesuai sinkronisasi / penyesuaian SIAKAD.
     */
    public function update(Request $request, Course $course): RedirectResponse
    {
        $validated = $request->validate([
            'schedule_day' => ['required', 'string', 'in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu'],
            'schedule_time' => ['required', 'string', 'max:50'],
            'room' => ['required', 'string', 'max:100'],
            'class_code' => ['required', 'string', 'max:50'],
            'lecturer_id' => ['nullable', 'exists:users,id'],
            'siakad_class_id' => ['nullable', 'string', 'max:100'],
        ]);

        $course->update($validated);

        return back()->with('success', "Jadwal untuk kelas {$course->code} - {$course->name} ({$course->class_code}) berhasil diperbarui sesuai SIAKAD.");
    }
}
