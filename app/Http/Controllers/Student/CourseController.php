<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\SessionAttendance;
use App\Services\SiakadSyncService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CourseController extends Controller
{
    /**
     * Tampilkan Ruang Belajar Mahasiswa dengan 16 pertemuan, materi, dan penugasan perkuliahan.
     */
    public function show(Request $request, Course $course, SiakadSyncService $syncService): Response
    {
        $student = $request->user();

        // Pastikan presensi dari gateway SIAKAD tersinkronisasi
        $syncService->autoSyncCourse($course);

        // Ambil data dosen dan informasi mata kuliah
        $course->loadMissing(['lecturer']);

        // Ambil seluruh 16 sesi dengan materi (hanya yang sudah dipublish) dan penugasan aktif
        $sessions = $course->sessions()
            ->with([
                'materials' => function ($q) {
                    $q->where('visibility', 'published')->orderBy('id');
                },
                'assignments' => function ($q) {
                    $q->where('is_active', true)->orderBy('due_date');
                },
            ])
            ->orderBy('session_number')
            ->get();

        $sessionIds = $sessions->pluck('id');

        // Ambil data presensi SIAKAD mahasiswa saat ini
        $attendances = SessionAttendance::where('student_id', $student->id)
            ->whereIn('course_session_id', $sessionIds)
            ->get()
            ->keyBy('course_session_id');

        // Ambil seluruh tugas di mata kuliah ini beserta submission mahasiswa saat ini
        $assignmentIds = $sessions->flatMap(fn ($s) => $s->assignments)->pluck('id');
        $submissions = AssignmentSubmission::where('student_id', $student->id)
            ->whereIn('assignment_id', $assignmentIds)
            ->get()
            ->keyBy('assignment_id');

        $now = Carbon::now();

        $resolveFileUrl = function (?string $path): ?string {
            if (! $path) {
                return null;
            }
            if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                return $path;
            }
            $cleanPath = ltrim($path, '/');
            if (str_starts_with($cleanPath, 'storage/')) {
                $cleanPath = substr($cleanPath, 8);
            }

            return '/storage/'.$cleanPath;
        };

        // Format data sesi beserta indikator kehadiran dan status penugasan
        $formattedSessions = $sessions->map(function ($session) use ($attendances, $submissions, $now, $resolveFileUrl) {
            $att = $attendances->get($session->id);

            // Format indikator presensi SIAKAD
            $attendanceData = [
                'status' => $att ? $att->status : 'belum_mulai',
                'status_label' => $att ? match ($att->status) {
                    'hadir' => 'Hadir di Kelas',
                    'sakit' => 'Sakit',
                    'izin' => 'Izin Dispensasi',
                    'alpa' => 'Tidak Hadir (Alpa)',
                    default => 'Belum Dimulai',
                } : 'Belum Terjadwal',
                'check_in_at' => $att && $att->check_in_at ? $att->check_in_at->format('H:i WIB') : null,
                'notes' => $att ? $att->notes : 'Belum ada presensi tercatat di SIAKAD',
            ];

            // Format tugas dan submisi mahasiswa
            $assignmentsData = $session->assignments->map(function ($assignment) use ($submissions, $now, $resolveFileUrl) {
                $sub = $submissions->get($assignment->id);
                $isPassed = $now->gt($assignment->due_date);

                return [
                    'id' => $assignment->id,
                    'title' => $assignment->title,
                    'description' => $assignment->description,
                    'due_date' => $assignment->due_date->format('d M Y, H:i'),
                    'due_date_iso' => $assignment->due_date->toIso8601String(),
                    'due_date_human' => $assignment->due_date->diffForHumans(),
                    'is_passed_deadline' => $isPassed,
                    'late_deadline' => $assignment->late_submission_deadline ? $assignment->late_submission_deadline->format('d M Y, H:i') : null,
                    'allowed_file_types' => $assignment->allowed_file_types,
                    'max_file_size_mb' => $assignment->max_file_size_mb,
                    'weight_percentage' => (float) $assignment->weight_percentage,
                    'submission' => $sub ? [
                        'id' => $sub->id,
                        'file_path' => $sub->file_path,
                        'file_url' => $resolveFileUrl($sub->file_path),
                        'file_name' => $sub->file_name,
                        'file_size_bytes' => $sub->file_size_bytes,
                        'file_ext' => $sub->file_ext,
                        'submitted_at' => $sub->submitted_at ? $sub->submitted_at->format('d M Y, H:i') : null,
                        'status' => $sub->status,
                        'status_label' => $sub->status === 'late' ? 'Terkumpul (Terlambat)' : 'Terkumpul Tepat Waktu',
                        'score' => $sub->score,
                        'feedback' => $sub->feedback,
                        'graded_at' => $sub->graded_at ? $sub->graded_at->format('d M Y, H:i') : null,
                    ] : null,
                ];
            });

            return [
                'id' => $session->id,
                'session_number' => $session->session_number,
                'title' => $session->title,
                'description' => $session->description,
                'scheduled_at' => $session->scheduled_at ? $session->scheduled_at->format('d M Y') : null,
                'is_uts' => $session->is_uts,
                'is_uas' => $session->is_uas,
                'is_attendance_open' => $session->isAttendanceActive(),
                'attendance_open_until' => $session->attendance_open_until ? $session->attendance_open_until->format('H:i WIB') : null,
                'attendance' => $attendanceData,
                'materials' => $session->materials->map(function ($material) use ($resolveFileUrl) {
                    return [
                        'id' => $material->id,
                        'title' => $material->title,
                        'description' => $material->description,
                        'type' => $material->type,
                        'file_path' => $material->file_path,
                        'file_url' => $resolveFileUrl($material->file_path),
                        'file_name' => $material->file_name,
                        'file_size_bytes' => $material->file_size_bytes,
                        'file_ext' => $material->file_ext,
                        'video_url' => $material->video_url,
                    ];
                }),
                'assignments' => $assignmentsData,
            ];
        });

        // Hitung statistik progres mahasiswa pada mata kuliah ini
        $totalRecorded = $attendances->count();
        $totalHadir = $attendances->where('status', 'hadir')->count();
        $attendanceRate = $totalRecorded > 0 ? (int) round(($totalHadir / $totalRecorded) * 100) : 100;

        $totalAssignments = $assignmentIds->count();
        $submittedCount = $submissions->count();
        $gradedCount = $submissions->whereNotNull('score')->count();
        $avgScore = $gradedCount > 0 ? round($submissions->whereNotNull('score')->avg('score'), 1) : null;

        return Inertia::render('Student/Courses/Show', [
            'course' => [
                'id' => $course->id,
                'code' => $course->code,
                'name' => $course->name,
                'class_code' => $course->class_code,
                'credits' => $course->credits,
                'academic_year' => $course->academic_year,
                'semester' => $course->semester,
                'schedule_day' => $course->schedule_day,
                'schedule_time' => $course->schedule_time,
                'room' => $course->room,
                'lecturer' => $course->lecturer ? [
                    'id' => $course->lecturer->id,
                    'name' => $course->lecturer->name,
                    'nip' => $course->lecturer->nip ?? '-',
                    'avatar_url' => $course->lecturer->avatar_url,
                ] : null,
            ],
            'sessions' => $formattedSessions,
            'stats' => [
                'total_sessions' => 16,
                'attendance_rate' => $attendanceRate,
                'is_uas_eligible' => $attendanceRate >= 75,
                'uas_eligibility_message' => $attendanceRate >= 75 ? 'Memenuhi Syarat Mengikuti UAS' : 'Peringatan: Kehadiran di bawah 75%, tidak memenuhi syarat UAS',
                'total_attended' => $totalHadir,
                'total_recorded_sessions' => $totalRecorded,
                'total_assignments' => $totalAssignments,
                'submitted_assignments' => $submittedCount,
                'graded_assignments' => $gradedCount,
                'average_score' => $avgScore,
            ],
        ]);
    }

    /**
     * Kirim & kumpulkan tugas mahasiswa (Unggah Berkas / Dokumen Tugas).
     */
    public function submitAssignment(Request $request, Assignment $assignment): RedirectResponse
    {
        $student = $request->user();

        // Validasi ekstensi dan batas ukuran file
        $maxSizeKb = ($assignment->max_file_size_mb ?: 10) * 1024;
        $allowedTypes = str_replace(' ', '', $assignment->allowed_file_types ?: 'pdf,docx,zip');

        $validated = $request->validate([
            'file' => [
                'required',
                'file',
                'max:'.$maxSizeKb,
                'mimes:'.$allowedTypes,
            ],
        ]);

        $now = Carbon::now();

        // Cek apakah pengumpulan terlambat atau melewati batas toleransi
        $isLate = $now->gt($assignment->due_date);

        if ($isLate && $assignment->late_submission_deadline && $now->gt($assignment->late_submission_deadline)) {
            return back()->withErrors([
                'file' => 'Batas waktu toleransi pengumpulan tugas telah berakhir.',
            ]);
        }

        $file = $request->file('file');
        $fileName = $file->getClientOriginalName();
        $fileExt = strtolower($file->getClientOriginalExtension());
        $fileSize = $file->getSize();

        // Simpan file tugas ke direktori submissions
        $filePath = $file->store('submissions', 'public');

        AssignmentSubmission::updateOrCreate(
            [
                'assignment_id' => $assignment->id,
                'student_id' => $student->id,
            ],
            [
                'file_path' => $filePath,
                'file_name' => $fileName,
                'file_size_bytes' => $fileSize,
                'file_ext' => $fileExt,
                'submitted_at' => $now,
                'status' => $isLate ? 'late' : 'on_time',
            ]
        );

        return back()->with('success', 'Tugas berhasil dikumpulkan.');
    }

    /**
     * Presensi mandiri mahasiswa dengan memasukkan kode token OTP dari dosen.
     */
    public function selfAttend(Request $request, Course $course, CourseSession $session): RedirectResponse
    {
        abort_unless((int) $session->course_id === (int) $course->id, 404);

        // Pastikan mahasiswa terdaftar aktif di kelas
        $isEnrolled = $course->enrollments()
            ->where('student_id', $request->user()->id)
            ->where('status', 'active')
            ->exists();

        abort_unless($isEnrolled, 403, 'Anda tidak terdaftar sebagai peserta aktif di mata kuliah ini.');

        $validated = $request->validate([
            'token' => ['required', 'string', 'max:10'],
        ], [
            'token.required' => 'Kode token presensi wajib diisi.',
        ]);

        if (! $session->isAttendanceActive()) {
            throw ValidationException::withMessages([
                'token' => 'Sesi presensi mandiri untuk pertemuan ini sedang ditutup atau waktu pengisian telah berakhir.',
            ]);
        }

        if (strtoupper(trim($validated['token'])) !== strtoupper((string) $session->attendance_token)) {
            throw ValidationException::withMessages([
                'token' => 'Kode token presensi tidak cocok. Silakan minta kode terbaru yang dibagikan oleh dosen di kelas.',
            ]);
        }

        SessionAttendance::updateOrCreate(
            ['course_session_id' => $session->id, 'student_id' => $request->user()->id],
            [
                'status' => 'hadir',
                'check_in_at' => now(),
                'notes' => 'Presensi Mandiri via Token OTP LMSKU',
                'synced_at' => now(),
            ]
        );

        return back()->with('success', "Presensi Pertemuan ke-{$session->session_number} berhasil diverifikasi. Status Anda: HADIR.");
    }
}
