<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\SessionAttendance;
use App\Services\SiakadSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AssignmentController extends Controller
{
    /**
     * Tampilkan daftar penugasan kelas dan ringkasan submisi.
     */
    public function index(Request $request, Course $course): Response
    {
        abort_unless($request->user()->canManageCourse($course), 403, 'Anda tidak memiliki hak akses untuk mengelola mata kuliah ini.');

        $course->loadCount(['enrollments as students_count']);

        $assignments = $course->assignments()
            ->with(['session'])
            ->withCount([
                'submissions as total_submissions',
                'submissions as graded_submissions' => function ($q) {
                    $q->whereNotNull('score');
                },
                'submissions as pending_submissions' => function ($q) {
                    $q->whereNull('score');
                },
            ])
            ->latest('due_date')
            ->get();

        return Inertia::render('Lecturer/Assignments/Index', [
            'course' => $course,
            'sessions' => $course->sessions()->select('id', 'session_number', 'title')->get(),
            'assignments' => $assignments,
        ]);
    }

    /**
     * Simpan penugasan baru (Pembuat Tugas).
     */
    public function store(Request $request, Course $course): RedirectResponse
    {
        abort_unless($request->user()->canManageCourse($course), 403, 'Anda tidak memiliki hak akses untuk mengelola mata kuliah ini.');

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'course_session_id' => ['nullable', 'exists:course_sessions,id'],
            'due_date' => ['required', 'date'],
            'late_submission_deadline' => ['nullable', 'date', 'after_or_equal:due_date'],
            'allowed_file_types' => ['required', 'string'],
            'max_file_size_mb' => ['required', 'integer', 'min:1', 'max:100'],
            'weight_percentage' => ['required', 'numeric', 'min:1', 'max:100'],
        ]);

        $course->assignments()->create($validated);

        return back()->with('success', 'Penugasan baru berhasil dibuat.');
    }

    /**
     * Perbarui data penugasan.
     */
    public function update(Request $request, Assignment $assignment): RedirectResponse
    {
        abort_unless($request->user()->canManageCourse($assignment->course), 403, 'Anda tidak memiliki hak akses untuk mengelola mata kuliah ini.');

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'course_session_id' => ['nullable', 'exists:course_sessions,id'],
            'due_date' => ['required', 'date'],
            'late_submission_deadline' => ['nullable', 'date', 'after_or_equal:due_date'],
            'allowed_file_types' => ['required', 'string'],
            'max_file_size_mb' => ['required', 'integer', 'min:1', 'max:100'],
            'weight_percentage' => ['required', 'numeric', 'min:1', 'max:100'],
        ]);

        $assignment->update($validated);

        return back()->with('success', 'Penugasan berhasil diperbarui.');
    }

    /**
     * Hapus penugasan.
     */
    public function destroy(Request $request, Assignment $assignment): RedirectResponse
    {
        abort_unless($request->user()->canManageCourse($assignment->course), 403, 'Anda tidak memiliki hak akses untuk mengelola mata kuliah ini.');

        $assignment->delete();

        return back()->with('success', 'Penugasan berhasil dihapus.');
    }

    /**
     * Ruang Koreksi Cepat (Grading Workspace) dengan Inline PDF Viewer dan form skor 0-100.
     */
    public function gradeWorkspace(Request $request, Assignment $assignment, SiakadSyncService $syncService): Response
    {
        abort_unless($request->user()->canManageCourse($assignment->course), 403, 'Anda tidak memiliki hak akses untuk mengelola mata kuliah ini.');

        $assignment->load(['course.students', 'session']);

        // Otomatis sinkronkan data presensi pertemuan dari gateway SIAKAD
        if ($assignment->session) {
            $syncService->syncSessionAttendance($assignment->session);
        }

        $submissions = $assignment->submissions()
            ->with(['student'])
            ->get();

        // Ambil data presensi SIAKAD untuk pertemuan penugasan ini
        $sessionId = $assignment->course_session_id;
        $sessionAttendances = $sessionId
            ? SessionAttendance::where('course_session_id', $sessionId)->get()->keyBy('student_id')
            : collect();

        // Gabungkan seluruh mahasiswa kelas (termasuk yang belum mengumpulkan)
        $studentsList = $assignment->course->students->map(function ($student) use ($submissions, $sessionAttendances) {
            $sub = $submissions->firstWhere('student_id', $student->id);
            $att = $sessionAttendances->get($student->id);

            return [
                'student_id' => $student->id,
                'name' => $student->name,
                'npm' => $student->npm ?? '-',
                'email' => $student->email,
                'attendance' => [
                    'status' => $att ? $att->status : 'alpa',
                    'status_label' => $att ? match ($att->status) {
                        'hadir' => 'Hadir di Kelas',
                        'sakit' => 'Sakit',
                        'izin' => 'Izin BAAK',
                        'alpa' => 'Tidak Hadir / Alpa',
                        default => 'Tidak Ada Data',
                    } : 'Tidak Hadir / Alpa',
                    'check_in_at' => $att && $att->check_in_at ? $att->check_in_at->format('H:i WIB') : null,
                    'notes' => $att ? $att->notes : 'Tidak tercatat hadir di SIAKAD',
                ],
                'submission' => $sub ? [
                    'id' => $sub->id,
                    'file_path' => $sub->file_path,
                    'file_name' => $sub->file_name,
                    'file_ext' => $sub->file_ext,
                    'file_size_bytes' => $sub->file_size_bytes,
                    'submitted_at' => $sub->submitted_at ? $sub->submitted_at->format('d M Y, H:i') : null,
                    'status' => $sub->status, // on_time, late
                    'score' => $sub->score,
                    'feedback' => $sub->feedback,
                    'graded_at' => $sub->graded_at ? $sub->graded_at->format('d M Y, H:i') : null,
                ] : null,
                'has_submitted' => $sub !== null,
                'status_label' => $sub ? ($sub->status === 'late' ? 'Terlambat' : 'Tepat Waktu') : 'Belum Kumpul',
            ];
        });

        // Submisi aktif terpilih (default: submisi pertama yang menunggu dinilai)
        $selectedStudentId = (int) $request->query('student_id');
        $selectedStudent = $studentsList->firstWhere('student_id', $selectedStudentId)
            ?? $studentsList->firstWhere('has_submitted', true)
            ?? $studentsList->first();

        return Inertia::render('Lecturer/Assignments/GradeWorkspace', [
            'assignment' => $assignment,
            'course' => $assignment->course,
            'students' => $studentsList,
            'selectedStudent' => $selectedStudent,
            'stats' => [
                'total_students' => $studentsList->count(),
                'submitted_count' => $studentsList->where('has_submitted', true)->count(),
                'graded_count' => $studentsList->whereNotNull('submission.score')->count(),
                'pending_count' => $studentsList->where('has_submitted', true)->whereNull('submission.score')->count(),
            ],
        ]);
    }

    /**
     * Simpan nilai (0–100) dan umpan balik koreksi dosen.
     */
    public function submitScore(Request $request, AssignmentSubmission $submission): RedirectResponse
    {
        abort_unless($request->user()->canManageCourse($submission->assignment->course), 403, 'Anda tidak memiliki hak akses untuk mengelola mata kuliah ini.');

        $validated = $request->validate([
            'score' => ['required', 'numeric', 'min:0', 'max:100'],
            'feedback' => ['nullable', 'string', 'max:2000'],
        ]);

        $submission->update([
            'score' => $validated['score'],
            'feedback' => $validated['feedback'] ?? null,
            'graded_at' => now(),
            'graded_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Nilai dan catatan koreksi berhasil disimpan.');
    }
}
