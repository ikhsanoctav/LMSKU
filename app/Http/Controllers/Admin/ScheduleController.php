<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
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

        $newTimeRange = $this->parseTimeRange($validated['schedule_time']);

        if ($newTimeRange) {
            // 1. Deteksi Bentrok Ruangan (Room Clash) pada hari yang sama
            $roomConflicts = Course::where('id', '!=', $course->id)
                ->where('schedule_day', $validated['schedule_day'])
                ->where('room', $validated['room'])
                ->get();

            foreach ($roomConflicts as $conflict) {
                $conflictRange = $this->parseTimeRange($conflict->schedule_time);
                if ($conflictRange && $this->isOverlapping($newTimeRange, $conflictRange)) {
                    throw ValidationException::withMessages([
                        'room' => "Bentrok Ruangan! Ruang \"{$validated['room']}\" sudah digunakan oleh kelas {$conflict->code} - {$conflict->name} ({$conflict->class_code}) pada hari {$validated['schedule_day']} pukul {$conflict->schedule_time}.",
                    ]);
                }
            }

            // 2. Deteksi Bentrok Dosen (Lecturer Clash) pada hari yang sama
            if (! empty($validated['lecturer_id'])) {
                $lecturerConflicts = Course::where('id', '!=', $course->id)
                    ->where('schedule_day', $validated['schedule_day'])
                    ->where('lecturer_id', $validated['lecturer_id'])
                    ->get();

                foreach ($lecturerConflicts as $conflict) {
                    $conflictRange = $this->parseTimeRange($conflict->schedule_time);
                    if ($conflictRange && $this->isOverlapping($newTimeRange, $conflictRange)) {
                        $lecturer = User::find($validated['lecturer_id']);
                        $lecturerName = $lecturer ? $lecturer->name : 'Dosen bersangkutan';
                        throw ValidationException::withMessages([
                            'lecturer_id' => "Bentrok Dosen! {$lecturerName} sudah memiliki jadwal mengajar kelas {$conflict->code} - {$conflict->name} ({$conflict->class_code}) pada hari {$validated['schedule_day']} pukul {$conflict->schedule_time}.",
                        ]);
                    }
                }
            }
        }

        $course->update($validated);

        return back()->with('success', "Jadwal untuk kelas {$course->code} - {$course->name} ({$course->class_code}) berhasil diperbarui dan divalidasi.");
    }

    /**
     * Parse rentang waktu "HH:mm - HH:mm" ke timestamp Unix referensi untuk deteksi irisan waktu.
     */
    protected function parseTimeRange(string $timeRange): ?array
    {
        if (preg_match('/(\d{1,2}:\d{2})\s*-\s*(\d{1,2}:\d{2})/', $timeRange, $matches)) {
            $start = strtotime('1970-01-01 '.$matches[1]);
            $end = strtotime('1970-01-01 '.$matches[2]);
            if ($start && $end && $start < $end) {
                return ['start' => $start, 'end' => $end];
            }
        }

        return null;
    }

    /**
     * Periksa apakah dua interval waktu saling beririsan (overlap).
     */
    protected function isOverlapping(array $rangeA, array $rangeB): bool
    {
        return ($rangeA['start'] < $rangeB['end']) && ($rangeA['end'] > $rangeB['start']);
    }
}
