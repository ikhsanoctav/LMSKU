<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class RosterEnrollmentController extends Controller
{
    /**
     * Tampilkan daftar kelas perkuliahan untuk pengelolaan roster mahasiswa (TU & BAAK).
     */
    public function index(Request $request): Response
    {
        $search = $request->query('search', '');
        $departmentFilter = $request->query('department', 'all');

        $query = Course::with(['lecturer'])
            ->withCount([
                'enrollments as active_students_count' => fn ($q) => $q->where('status', 'active'),
                'enrollments as dropped_students_count' => fn ($q) => $q->where('status', 'dropped'),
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

        $stats = [
            'total_courses' => Course::count(),
            'total_active_students' => CourseEnrollment::where('status', 'active')->count(),
            'total_students_in_system' => User::where('role', User::ROLE_MAHASISWA)->count(),
        ];

        $departments = Course::select('department')->distinct()->pluck('department')->filter()->values();

        return Inertia::render('Admin/Rosters/Index', [
            'courses' => $courses,
            'stats' => $stats,
            'departments' => $departments,
            'filters' => [
                'search' => $search,
                'department' => $departmentFilter,
            ],
        ]);
    }

    /**
     * Tampilkan detail roster mahasiswa pada kelas perkuliahan tertentu.
     */
    public function show(Course $course): Response
    {
        $course->load(['lecturer']);

        $enrollments = CourseEnrollment::with(['student'])
            ->where('course_id', $course->id)
            ->get()
            ->map(function ($enrollment) {
                return [
                    'id' => $enrollment->id,
                    'student_id' => $enrollment->student_id,
                    'name' => $enrollment->student?->name ?? 'Mahasiswa',
                    'npm' => $enrollment->student?->npm ?? '-',
                    'email' => $enrollment->student?->email ?? '-',
                    'faculty' => $enrollment->student?->faculty ?? '-',
                    'department' => $enrollment->student?->department ?? '-',
                    'status' => $enrollment->status,
                    'siakad_krs_id' => $enrollment->siakad_krs_id ?? 'INPUT-MANUAL-TU',
                    'enrolled_at' => $enrollment->created_at->format('d M Y, H:i'),
                ];
            });

        // Mahasiswa yang ada di sistem namun belum terdaftar di kelas ini
        $enrolledStudentIds = $course->enrollments()->pluck('student_id')->toArray();
        $availableStudents = User::where('role', User::ROLE_MAHASISWA)
            ->whereNotIn('id', $enrolledStudentIds)
            ->select('id', 'name', 'npm', 'email', 'department')
            ->orderBy('name')
            ->get();

        return Inertia::render('Admin/Rosters/Show', [
            'course' => $course,
            'enrollments' => $enrollments,
            'availableStudents' => $availableStudents,
        ]);
    }

    /**
     * Daftarkan mahasiswa yang sudah ada di sistem ke kelas tertentu.
     */
    public function enrollExisting(Request $request, Course $course): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'exists:users,id'],
        ]);

        $student = User::findOrFail($validated['student_id']);

        $enrollment = CourseEnrollment::updateOrCreate(
            [
                'course_id' => $course->id,
                'student_id' => $student->id,
            ],
            [
                'status' => 'active',
                'siakad_krs_id' => 'TU-MANUAL-'.strtoupper(uniqid()),
            ]
        );

        return back()->with('success', "Mahasiswa {$student->name} (NPM: {$student->npm}) berhasil dimasukkan ke kelas {$course->code} - {$course->name}.");
    }

    /**
     * Masukkan mahasiswa baru yang belum terdaftar di sistem sekaligus ke kelas perkuliahan.
     */
    public function storeStudentAndEnroll(Request $request, Course $course): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'npm' => ['required', 'string', 'max:50', 'unique:users,npm'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'faculty' => ['nullable', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $student = User::create([
            'name' => $validated['name'],
            'npm' => $validated['npm'],
            'email' => $validated['email'],
            'role' => User::ROLE_MAHASISWA,
            'faculty' => $validated['faculty'] ?? $course->faculty ?? 'Fakultas Sains dan Terapan',
            'department' => $validated['department'] ?? $course->department ?? 'Teknik Informatika',
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password'] ?: 'password'),
            'siakad_status' => 'Input Manual TU (Terverifikasi)',
        ]);

        // Langsung daftarkan ke kelas
        CourseEnrollment::create([
            'course_id' => $course->id,
            'student_id' => $student->id,
            'status' => 'active',
            'siakad_krs_id' => 'TU-NEW-'.strtoupper(uniqid()),
        ]);

        return back()->with('success', "Mahasiswa baru {$student->name} (NPM: {$student->npm}) berhasil didaftarkan ke sistem dan dimasukkan ke kelas.");
    }

    /**
     * Hapus / batalkan pendaftaran mahasiswa dari kelas.
     */
    public function unenroll(Course $course, User $student): RedirectResponse
    {
        CourseEnrollment::where('course_id', $course->id)
            ->where('student_id', $student->id)
            ->delete();

        return back()->with('success', "Mahasiswa {$student->name} berhasil dikeluarkan dari kelas {$course->code}.");
    }
}
