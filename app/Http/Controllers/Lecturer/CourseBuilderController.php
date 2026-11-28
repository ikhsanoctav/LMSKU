<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\CourseSession;
use App\Services\SiakadSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CourseBuilderController extends Controller
{
    /**
     * Tampilkan Course Builder dengan struktur 16 pertemuan silabus akademik.
     */
    public function show(Request $request, Course $course, SiakadSyncService $syncService): Response
    {
        abort_unless($request->user()->canManageCourse($course), 403, 'Anda tidak memiliki hak akses untuk mengelola mata kuliah ini.');

        // Otomatis sinkronkan presensi perkuliahan dari gateway SIAKAD
        $syncService->autoSyncCourse($course);

        $course->load([
            'lecturer',
            'students',
            'sessions.materials',
            'sessions.assignments',
            'sessions.attendances.student',
        ]);

        $course->loadCount(['enrollments as students_count', 'assignments as assignments_count']);

        return Inertia::render('Lecturer/CourseBuilder', [
            'course' => $course,
            'sessions' => $course->sessions,
            'students' => $course->students,
        ]);
    }

    /**
     * Tambah pertemuan baru ke dalam silabus mata kuliah beserta berkas materi pendukung.
     */
    public function storeSession(Request $request, Course $course, SiakadSyncService $syncService): RedirectResponse
    {
        abort_unless($request->user()->canManageCourse($course), 403, 'Anda tidak memiliki hak akses untuk mengelola mata kuliah ini.');

        $validated = $request->validate([
            'session_number' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('course_sessions')->where(fn ($query) => $query->where('course_id', $course->id)),
            ],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'scheduled_at' => ['nullable', 'date'],
            'is_uts' => ['nullable', 'boolean'],
            'is_uas' => ['nullable', 'boolean'],
            'sync_with_siakad' => ['nullable', 'boolean'],
            'include_material' => ['nullable', 'boolean'],
            'material_title' => ['nullable', 'string', 'max:255'],
            'material_description' => ['nullable', 'string'],
            'material_type' => ['nullable', 'in:slide,document,video,link'],
            'material_visibility' => ['nullable', 'in:draft,published,scheduled'],
            'material_video_url' => ['nullable', 'url'],
            'material_file' => ['nullable', 'file', 'max:25600', 'mimes:pdf,docx,doc,pptx,ppt,zip'],
        ]);

        $session = CourseSession::create([
            'course_id' => $course->id,
            'session_number' => $validated['session_number'],
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'scheduled_at' => $validated['scheduled_at'] ?? null,
            'is_uts' => (bool) ($validated['is_uts'] ?? false),
            'is_uas' => (bool) ($validated['is_uas'] ?? false),
            'sync_source' => 'lms',
        ]);

        // Otomatis sinkronkan pertemuan ini ke portal SIAKAD jika diminta
        if ($request->boolean('sync_with_siakad', true)) {
            $syncService->syncSessionToSiakad($session);
        }

        $hasMaterial = ! empty($validated['include_material']) || $request->hasFile('material_file') || ! empty($validated['material_video_url']) || ! empty($validated['material_title']);

        if ($hasMaterial) {
            $filePath = null;
            $fileName = null;
            $fileSize = null;
            $fileExt = null;

            if ($request->hasFile('material_file')) {
                $file = $request->file('material_file');
                $fileName = $file->getClientOriginalName();
                $fileExt = strtolower($file->getClientOriginalExtension());
                $fileSize = $file->getSize();
                $storedPath = $file->store('materials', 'public');
                $filePath = '/storage/'.$storedPath;
            }

            $materialTitle = ! empty($validated['material_title'])
                ? $validated['material_title']
                : ($fileName ? pathinfo($fileName, PATHINFO_FILENAME) : 'Materi '.$session->title);

            $materialType = $validated['material_type'] ?? ($filePath ? 'document' : (! empty($validated['material_video_url']) ? 'video' : 'document'));

            CourseMaterial::create([
                'course_session_id' => $session->id,
                'title' => $materialTitle,
                'description' => $validated['material_description'] ?? null,
                'type' => $materialType,
                'file_path' => $filePath,
                'file_name' => $fileName,
                'file_size_bytes' => $fileSize,
                'file_ext' => $fileExt,
                'video_url' => $validated['material_video_url'] ?? null,
                'visibility' => $validated['material_visibility'] ?? 'published',
                'scheduled_at' => null,
            ]);
        }

        $siakadMsg = $session->siakad_bap_id ? ' dan tersinkron ke SIAKAD ('.$session->siakad_bap_id.').' : '.';

        return back()->with('success', 'Pertemuan '.$session->session_number.': '.$session->title.' berhasil disimpan'.$siakadMsg);
    }

    /**
     * Tarik dan sinkronkan silabus, materi, dan pertemuan kelas dari gateway SIAKAD UKRI.
     */
    public function syncSessionsFromSiakad(Request $request, Course $course, SiakadSyncService $syncService): RedirectResponse
    {
        abort_unless($request->user()->canManageCourse($course), 403, 'Anda tidak memiliki hak akses untuk mengelola mata kuliah ini.');

        $result = $syncService->syncCourseSessionsFromSiakad($course);

        return back()->with('success', 'Berhasil menyinkronkan '.$result['synced_count'].' pertemuan dan silabus materi dari gateway SIAKAD UKRI.');
    }

    /**
     * Perbarui judul/deskripsi sesi pertemuan.
     */
    public function updateSession(Request $request, Course $course, CourseSession $session): RedirectResponse
    {
        abort_unless($request->user()->canManageCourse($course), 403, 'Anda tidak memiliki hak akses untuk mengelola mata kuliah ini.');
        abort_if($session->course_id !== $course->id, 404);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'scheduled_at' => ['nullable', 'date'],
        ]);

        $session->update($validated);

        return back()->with('success', 'Rincian Pertemuan '.$session->session_number.' berhasil diperbarui.');
    }

    /**
     * Tambah konten materi baru (Slide, Dokumen, Video Pembelajaran, atau Tautan).
     */
    public function storeMaterial(Request $request, Course $course, CourseSession $session): RedirectResponse
    {
        abort_unless($request->user()->canManageCourse($course), 403, 'Anda tidak memiliki hak akses untuk mengelola mata kuliah ini.');
        abort_if($session->course_id !== $course->id, 404);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'type' => ['required', 'in:slide,document,video,link'],
            'visibility' => ['required', 'in:draft,published,scheduled'],
            'scheduled_at' => ['nullable', 'date'],
            'video_url' => ['nullable', 'url'],
            'file' => ['nullable', 'file', 'max:25600', 'mimes:pdf,docx,doc,pptx,ppt,zip'],
        ]);

        $filePath = null;
        $fileName = null;
        $fileSize = null;
        $fileExt = null;

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $fileName = $file->getClientOriginalName();
            $fileExt = strtolower($file->getClientOriginalExtension());
            $fileSize = $file->getSize();
            $storedPath = $file->store('materials', 'public');
            $filePath = '/storage/'.$storedPath;
        }

        CourseMaterial::create([
            'course_session_id' => $session->id,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'type' => $validated['type'],
            'file_path' => $filePath,
            'file_name' => $fileName,
            'file_size_bytes' => $fileSize,
            'file_ext' => $fileExt,
            'video_url' => $validated['video_url'] ?? null,
            'visibility' => $validated['visibility'],
            'scheduled_at' => $validated['scheduled_at'] ?? null,
        ]);

        return back()->with('success', 'Materi perkuliahan berhasil ditambahkan.');
    }

    /**
     * Ubah status visibilitas materi (Draf, Diterbitkan, Terjadwal).
     */
    public function updateVisibility(Request $request, CourseMaterial $material): RedirectResponse
    {
        $course = $material->session->course;
        abort_unless($request->user()->canManageCourse($course), 403, 'Anda tidak memiliki hak akses untuk mengelola mata kuliah ini.');

        $validated = $request->validate([
            'visibility' => ['required', 'in:draft,published,scheduled'],
        ]);

        $material->update($validated);

        return back()->with('success', 'Status visibilitas materi diperbarui.');
    }

    /**
     * Hapus materi perkuliahan.
     */
    public function destroyMaterial(Request $request, CourseMaterial $material): RedirectResponse
    {
        $course = $material->session->course;
        abort_unless($request->user()->canManageCourse($course), 403, 'Anda tidak memiliki hak akses untuk mengelola mata kuliah ini.');

        if ($material->file_path && str_starts_with($material->file_path, '/storage/')) {
            $diskPath = str_replace('/storage/', '', $material->file_path);
            if (Storage::disk('public')->exists($diskPath)) {
                Storage::disk('public')->delete($diskPath);
            }
        }

        $material->delete();

        return back()->with('success', 'Materi perkuliahan berhasil dihapus.');
    }

    /**
     * Sinkronkan riwayat presensi mahasiswa pertemuan ini dari gateway SIAKAD.
     */
    public function syncSessionAttendance(Request $request, Course $course, CourseSession $session, SiakadSyncService $syncService): RedirectResponse
    {
        abort_unless($request->user()->canManageCourse($course), 403, 'Anda tidak memiliki hak akses untuk mengelola mata kuliah ini.');

        $syncService->syncSessionAttendance($session, force: true);

        return back()->with('success', 'Data presensi Pertemuan '.$session->session_number.' berhasil disinkronkan dari SIAKAD.');
    }

    /**
     * Buka sesi presensi mandiri dengan token OTP 6 digit.
     */
    public function openAttendance(Request $request, Course $course, CourseSession $session): RedirectResponse
    {
        abort_unless($request->user()->canManageCourse($course), 403, 'Anda tidak memiliki hak akses untuk mengelola mata kuliah ini.');
        abort_unless((int) $session->course_id === (int) $course->id, 404);

        $duration = (int) $request->input('duration_minutes', 15);
        if ($duration < 5 || $duration > 180) {
            $duration = 15;
        }

        $token = strtoupper(substr(str_shuffle('23456789ABCDEFGHJKLMNPQRSTUVWXYZ'), 0, 6));

        $session->update([
            'attendance_token' => $token,
            'attendance_open_until' => now()->addMinutes($duration),
            'is_attendance_open' => true,
        ]);

        return back()->with('success', "Presensi Pertemuan ke-{$session->session_number} berhasil dibuka. Kode Token OTP: [{$token}] aktif selama {$duration} menit.");
    }

    /**
     * Tutup sesi presensi mandiri.
     */
    public function closeAttendance(Request $request, Course $course, CourseSession $session): RedirectResponse
    {
        abort_unless($request->user()->canManageCourse($course), 403, 'Anda tidak memiliki hak akses untuk mengelola mata kuliah ini.');
        abort_unless((int) $session->course_id === (int) $course->id, 404);

        $session->update([
            'is_attendance_open' => false,
            'attendance_token' => null,
            'attendance_open_until' => now(),
        ]);

        return back()->with('success', "Sesi presensi Pertemuan ke-{$session->session_number} telah ditutup.");
    }
}
