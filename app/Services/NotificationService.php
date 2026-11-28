<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\CourseMaterial;
use App\Models\CourseSession;
use App\Models\GradeSyncLog;
use App\Models\NotificationRead;
use App\Models\SessionAttendance;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class NotificationService
{
    /**
     * Susun daftar notifikasi real-time yang terisolasi sesuai peran dan akun pengguna.
     *
     * @return array{
     *     items: list<array{
     *         id: string,
     *         type: string,
     *         title: string,
     *         message: string,
     *         time: string,
     *         read: bool,
     *         url: string,
     *         badge: string,
     *         badgeColor: string,
     *         icon: string
     *     }>,
     *     unread_count: int,
     *     footer_text: string,
     *     empty_text: string
     * }
     */
    public function forUser(User $user): array
    {
        if ($user->isSuperAdmin()) {
            $rawItems = $this->buildSuperAdminNotifications($user);
            $footerText = "Monitoring 5 role, pengguna, & gateway SIAKAD — {$user->name}";
            $emptyText = 'Semua antrean sistem, pengguna, dan log SIAKAD telah Anda pantau.';
        } elseif ($user->isAcademic()) {
            $rawItems = $this->buildAcademicNotifications($user);
            $footerText = "Verifikasi nilai & monitoring akademik BAAK — {$user->name}";
            $emptyText = 'Semua pengajuan nilai dan monitoring kelas BAAK telah Anda pantau.';
        } elseif ($user->isTU()) {
            $rawItems = $this->buildTuNotifications($user);
            $footerText = "Administrasi jadwal kuliah & roster kelas TU — {$user->name}";
            $emptyText = 'Semua penjadwalan kelas dan pembaruan roster mahasiswa telah Anda pantau.';
        } elseif ($user->isLecturer()) {
            $rawItems = $this->buildLecturerNotifications($user);
            $footerText = "Aktivitas pengajaran & penilaian akun {$user->name}";
            $emptyText = 'Semua submisi tugas dan status nilai kelas Anda telah Anda pantau.';
        } else {
            $rawItems = $this->buildStudentNotifications($user);
            $footerText = "Notifikasi akademik & tugas akun {$user->name}";
            $emptyText = 'Semua materi kuliah, presensi, dan tugas Anda telah Anda pantau.';
        }

        $readKeys = NotificationRead::where('user_id', $user->id)
            ->pluck('notification_key')
            ->flip();

        $sortedItems = collect($rawItems)
            ->sortByDesc('sort_at')
            ->take(10)
            ->values()
            ->map(function (array $item) use ($readKeys): array {
                unset($item['sort_at']);
                $item['read'] = $readKeys->has($item['id']);

                return $item;
            })
            ->all();

        $unreadCount = collect($sortedItems)->where('read', false)->count();

        return [
            'items' => $sortedItems,
            'unread_count' => $unreadCount,
            'footer_text' => $footerText,
            'empty_text' => $emptyText,
        ];
    }

    /**
     * Notifikasi khusus akun Super Admin.
     *
     * @return list<array<string, mixed>>
     */
    protected function buildSuperAdminNotifications(User $user): array
    {
        $items = [];

        $failedLogs = GradeSyncLog::with(['course:id,code,name,class_code', 'user:id,name'])
            ->where('status', 'failed')
            ->latest('synced_at')
            ->take(2)
            ->get();

        foreach ($failedLogs as $log) {
            $timestamp = $log->synced_at ?? $log->created_at ?? now();
            $courseCode = $log->course?->code ?? 'Kelas';
            $classCode = $log->course?->class_code ?? '-';
            $lecturerName = $log->user?->name ?? 'Dosen Pengampu';
            $errorDetail = Str::limit((string) ($log->error_message ?: 'Terjadi kendala respons gateway'), 80);

            $items[] = $this->formatItem(
                id: "adm-sync-fail-{$log->id}-{$timestamp->timestamp}",
                type: 'sync_failed',
                title: "Sync SIAKAD Gagal: {$courseCode}",
                message: "Transmisi nilai {$courseCode} ({$classCode}) oleh {$lecturerName} gagal: {$errorDetail}",
                timestamp: $timestamp,
                url: route('admin.sync-logs'),
                badge: 'Perlu Retry',
                badgeColor: 'bg-red-50 text-red-700 border-red-200',
                icon: '⚠️',
                priorityOffset: 500000,
            );
        }

        $submittedCourses = Course::with('lecturer:id,name')
            ->where('grade_status', 'submitted')
            ->latest('grade_submitted_at')
            ->take(2)
            ->get(['id', 'code', 'name', 'class_code', 'lecturer_id', 'grade_submitted_at', 'updated_at']);

        foreach ($submittedCourses as $course) {
            $timestamp = $course->grade_submitted_at ?? $course->updated_at ?? now();
            $items[] = $this->formatItem(
                id: "adm-grade-sub-{$course->id}-{$timestamp->timestamp}",
                type: 'grade_approval',
                title: "Nilai Menunggu BAAK: {$course->code}",
                message: ($course->lecturer?->name ?? 'Dosen')." mengajukan nilai akhir {$course->code} ({$course->class_code}) untuk verifikasi.",
                timestamp: $timestamp,
                url: route('admin.monitoring.index'),
                badge: 'Approval Nilai',
                badgeColor: 'bg-amber-50 text-amber-700 border-amber-200',
                icon: '📋',
                priorityOffset: 300000,
            );
        }

        $latestSuccessLog = GradeSyncLog::with(['course:id,code,class_code', 'user:id,name'])
            ->where('status', 'success')
            ->latest('synced_at')
            ->first();

        if ($latestSuccessLog) {
            $timestamp = $latestSuccessLog->synced_at ?? $latestSuccessLog->created_at ?? now();
            $courseCode = $latestSuccessLog->course?->code ?? 'Kelas';
            $classCode = $latestSuccessLog->course?->class_code ?? '-';
            $ref = $latestSuccessLog->response['reference_number'] ?? 'SIAKAD-OK';

            $items[] = $this->formatItem(
                id: "adm-sync-ok-{$latestSuccessLog->id}-{$timestamp->timestamp}",
                type: 'sync_success',
                title: "Transmisi SIAKAD Sukses: {$courseCode}",
                message: "Rekap nilai {$courseCode} ({$classCode}) telah dikonfirmasi gateway SIAKAD (Ref: {$ref}).",
                timestamp: $timestamp,
                url: route('admin.sync-logs'),
                badge: 'Queue Normal',
                badgeColor: 'bg-emerald-50 text-emerald-700 border-emerald-200',
                icon: '🔄',
            );
        }

        $roleCounts = User::selectRaw('role, count(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        $totalUsers = (int) $roleCounts->sum();
        $superAdminCount = (int) ($roleCounts->get('superadmin', 0) + $roleCounts->get('admin', 0));
        $akademikCount = (int) $roleCounts->get('akademik', 0);
        $tuCount = (int) $roleCounts->get('tu', 0);
        $dosenCount = (int) ($roleCounts->get('dosen', 0) + $roleCounts->get('lecturer', 0));
        $mhsCount = (int) $roleCounts->get('mahasiswa', 0);

        $latestUserUpdate = User::latest('updated_at')->value('updated_at') ?? now();
        $items[] = $this->formatItem(
            id: "adm-roles-{$totalUsers}-{$superAdminCount}-{$akademikCount}-{$tuCount}-{$dosenCount}-{$mhsCount}",
            type: 'roles',
            title: "Tata Kelola 5 Role ({$totalUsers} Pengguna)",
            message: "Akun aktif: {$superAdminCount} Super Admin, {$akademikCount} BAAK, {$tuCount} TU, {$dosenCount} Dosen, dan {$mhsCount} Mahasiswa.",
            timestamp: $latestUserUpdate,
            url: route('admin.users.index'),
            badge: '5 Role Aktif',
            badgeColor: 'bg-purple-50 text-purple-700 border-purple-200',
            icon: '🛡️',
            priorityOffset: -100000,
        );

        $totalCourses = Course::count();
        $activeEnrollments = CourseEnrollment::where('status', 'active')->count();
        $latestCourseTime = Course::latest('updated_at')->value('updated_at') ?? now();

        $items[] = $this->formatItem(
            id: "adm-prov-{$totalCourses}-{$activeEnrollments}",
            type: 'provisioning',
            title: 'Ringkasan Provisioning Kelas & KRS',
            message: "Sistem mengelola {$totalCourses} kelas perkuliahan aktif dan {$activeEnrollments} enrollment mahasiswa KRS.",
            timestamp: $latestCourseTime,
            url: route('admin.provisioning'),
            badge: 'Provisioning',
            badgeColor: 'bg-indigo-50 text-indigo-700 border-indigo-200',
            icon: '⚡',
            priorityOffset: -200000,
        );

        return $items;
    }

    /**
     * Notifikasi khusus akun Bagian Akademik (BAAK).
     *
     * @return list<array<string, mixed>>
     */
    protected function buildAcademicNotifications(User $user): array
    {
        $items = [];

        $submittedCourses = Course::with('lecturer:id,name')
            ->where('grade_status', 'submitted')
            ->latest('grade_submitted_at')
            ->take(3)
            ->get(['id', 'code', 'name', 'class_code', 'lecturer_id', 'grade_submitted_at', 'updated_at']);

        foreach ($submittedCourses as $course) {
            $timestamp = $course->grade_submitted_at ?? $course->updated_at ?? now();
            $items[] = $this->formatItem(
                id: "akd-submitted-{$course->id}-{$timestamp->timestamp}",
                type: 'grade_submitted',
                title: "Pengajuan Nilai: {$course->code} ({$course->class_code})",
                message: ($course->lecturer?->name ?? 'Dosen')." mengajukan nilai {$course->name} untuk persetujuan BAAK.",
                timestamp: $timestamp,
                url: route('admin.monitoring.index'),
                badge: 'Perlu Persetujuan',
                badgeColor: 'bg-red-50 text-red-700 border-red-200',
                icon: '📋',
                priorityOffset: 500000,
            );
        }

        $approvedCourses = Course::with('lecturer:id,name')
            ->where('grade_status', 'approved')
            ->latest('grade_approved_at')
            ->take(2)
            ->get(['id', 'code', 'name', 'class_code', 'lecturer_id', 'grade_approved_at', 'updated_at']);

        foreach ($approvedCourses as $course) {
            $timestamp = $course->grade_approved_at ?? $course->updated_at ?? now();
            $items[] = $this->formatItem(
                id: "akd-approved-{$course->id}-{$timestamp->timestamp}",
                type: 'grade_approved',
                title: "Siap Sinkron SIAKAD: {$course->code}",
                message: "Nilai {$course->name} ({$course->class_code}) telah disetujui BAAK dan menunggu transmisi SIAKAD.",
                timestamp: $timestamp,
                url: route('admin.monitoring.index'),
                badge: 'Disetujui BAAK',
                badgeColor: 'bg-emerald-50 text-emerald-700 border-emerald-200',
                icon: '✅',
                priorityOffset: 200000,
            );
        }

        $recentLogs = GradeSyncLog::with(['course:id,code,class_code', 'user:id,name'])
            ->orderByRaw("CASE WHEN status = 'failed' THEN 0 ELSE 1 END")
            ->latest('synced_at')
            ->take(2)
            ->get();

        foreach ($recentLogs as $log) {
            $timestamp = $log->synced_at ?? $log->created_at ?? now();
            $courseCode = $log->course?->code ?? 'Kelas';
            $classCode = $log->course?->class_code ?? '-';
            $isFailed = $log->status === 'failed';

            $items[] = $this->formatItem(
                id: "akd-log-{$log->id}-{$log->status}-{$timestamp->timestamp}",
                type: 'sync_log',
                title: $isFailed ? "Sync Nilai Gagal: {$courseCode}" : "Nilai Tersinkron: {$courseCode}",
                message: $isFailed
                    ? "Sinkronisasi {$courseCode} ({$classCode}) gagal diproses. Periksa log integrasi SIAKAD."
                    : "Rekap nilai {$courseCode} ({$classCode}) oleh ".($log->user?->name ?? 'Dosen').' berhasil dikirim ke SIAKAD.',
                timestamp: $timestamp,
                url: route('admin.sync-logs'),
                badge: $isFailed ? 'Sync Gagal' : 'Nilai Masuk',
                badgeColor: $isFailed ? 'bg-red-50 text-red-700 border-red-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200',
                icon: $isFailed ? '⚠️' : '📊',
            );
        }

        $totalCourses = Course::count();
        $totalSessions = CourseSession::count();
        $expectedSessions = $totalCourses * 16;
        $completionRate = $expectedSessions > 0 ? (int) round(($totalSessions / $expectedSessions) * 100) : 0;
        $activeKrs = CourseEnrollment::where('status', 'active')->count();
        $droppedKrs = CourseEnrollment::where('status', 'dropped')->count();

        $items[] = $this->formatItem(
            id: "akd-mon-{$totalCourses}-{$totalSessions}-{$activeKrs}-{$droppedKrs}",
            type: 'monitoring',
            title: "Monitoring 16 Pertemuan ({$completionRate}%)",
            message: "Tercatat {$totalSessions}/{$expectedSessions} sesi pada {$totalCourses} kelas dengan {$activeKrs} KRS aktif & {$droppedKrs} batal-tambah.",
            timestamp: CourseSession::latest('updated_at')->value('updated_at') ?? now(),
            url: route('admin.monitoring.index'),
            badge: 'Monitoring BAAK',
            badgeColor: 'bg-sky-50 text-sky-700 border-sky-200',
            icon: '🏛️',
            priorityOffset: -100000,
        );

        return $items;
    }

    /**
     * Notifikasi khusus akun Tata Usaha (TU) dengan rute khusus wewenang TU.
     *
     * @return list<array<string, mixed>>
     */
    protected function buildTuNotifications(User $user): array
    {
        $items = [];

        $incompleteScheduleCourses = Course::where(function ($query) {
            $query->whereNull('room')
                ->orWhere('room', '')
                ->orWhereNull('schedule_day')
                ->orWhere('schedule_day', '')
                ->orWhereNull('schedule_time')
                ->orWhere('schedule_time', '');
        })
            ->take(2)
            ->get(['id', 'code', 'name', 'class_code', 'updated_at']);

        foreach ($incompleteScheduleCourses as $course) {
            $timestamp = $course->updated_at ?? now();
            $items[] = $this->formatItem(
                id: "tu-unsched-{$course->id}-{$timestamp->timestamp}",
                type: 'schedule_missing',
                title: "Lengkapi Jadwal / Ruang: {$course->code}",
                message: "Kelas {$course->name} ({$course->class_code}) belum memiliki hari, jam, atau ruangan lengkap.",
                timestamp: $timestamp,
                url: route('admin.schedules.index', ['search' => $course->code]),
                badge: 'Perlu Jadwal',
                badgeColor: 'bg-amber-50 text-amber-700 border-amber-200',
                icon: '🗓️',
                priorityOffset: 400000,
            );
        }

        $droppedEnrollments = CourseEnrollment::with(['course:id,code,name,class_code', 'student:id,name,npm'])
            ->where('status', 'dropped')
            ->latest('updated_at')
            ->take(2)
            ->get();

        foreach ($droppedEnrollments as $enrollment) {
            $timestamp = $enrollment->updated_at ?? $enrollment->created_at ?? now();
            $courseCode = $enrollment->course?->code ?? 'Kelas';
            $classCode = $enrollment->course?->class_code ?? '-';
            $studentName = $enrollment->student?->name ?? 'Mahasiswa';
            $studentNpm = $enrollment->student?->npm ?? '-';

            $items[] = $this->formatItem(
                id: "tu-drop-{$enrollment->id}-{$timestamp->timestamp}",
                type: 'roster_dropped',
                title: "Perubahan KRS (Dropped): {$courseCode}",
                message: "{$studentName} ({$studentNpm}) berstatus dropped/batal-tambah pada kelas {$classCode}.",
                timestamp: $timestamp,
                url: route('admin.rosters.show', $enrollment->course_id),
                badge: 'Batal Tambah',
                badgeColor: 'bg-amber-50 text-amber-700 border-amber-200',
                icon: '🧾',
                priorityOffset: 200000,
            );
        }

        $latestActiveEnrollment = CourseEnrollment::with(['course:id,code,class_code', 'student:id,name,npm'])
            ->where('status', 'active')
            ->latest('created_at')
            ->first();

        if ($latestActiveEnrollment) {
            $timestamp = $latestActiveEnrollment->created_at ?? now();
            $courseCode = $latestActiveEnrollment->course?->code ?? 'Kelas';
            $classCode = $latestActiveEnrollment->course?->class_code ?? '-';

            $items[] = $this->formatItem(
                id: "tu-enroll-{$latestActiveEnrollment->id}-{$timestamp->timestamp}",
                type: 'roster_active',
                title: "Pendaftaran Roster Kelas: {$courseCode}",
                message: ($latestActiveEnrollment->student?->name ?? 'Mahasiswa').' ('.($latestActiveEnrollment->student?->npm ?? '-').") terdaftar aktif di kelas {$classCode}.",
                timestamp: $timestamp,
                url: route('admin.rosters.show', $latestActiveEnrollment->course_id),
                badge: 'Roster Aktif',
                badgeColor: 'bg-emerald-50 text-emerald-700 border-emerald-200',
                icon: '👥',
            );
        }

        $totalCourses = Course::count();
        $scheduledCourses = Course::whereNotNull('schedule_day')
            ->whereNotNull('schedule_time')
            ->whereNotNull('room')
            ->count();
        $totalAttendanceRecords = SessionAttendance::count();

        $items[] = $this->formatItem(
            id: "tu-recap-{$totalCourses}-{$scheduledCourses}-{$totalAttendanceRecords}",
            type: 'tu_summary',
            title: 'Rekap Jadwal & Presensi Kuliah',
            message: "{$scheduledCourses} dari {$totalCourses} kelas telah terjadwal dengan {$totalAttendanceRecords} catatan presensi siap cetak.",
            timestamp: Course::latest('updated_at')->value('updated_at') ?? now(),
            url: route('admin.schedules.index'),
            badge: 'Jadwal & Absen',
            badgeColor: 'bg-sky-50 text-sky-700 border-sky-200',
            icon: '📋',
            priorityOffset: -100000,
        );

        return $items;
    }

    /**
     * Notifikasi khusus akun Dosen Pengampu berdasarkan kelas yang diampunya sendiri.
     *
     * @return list<array<string, mixed>>
     */
    protected function buildLecturerNotifications(User $user): array
    {
        $courses = $user->teachingCourses()
            ->select([
                'id',
                'code',
                'name',
                'class_code',
                'lecturer_id',
                'grade_status',
                'grade_submitted_at',
                'grade_approved_at',
                'grade_rejection_notes',
                'updated_at',
            ])
            ->withCount(['enrollments as active_students_count' => fn ($q) => $q->where('status', 'active')])
            ->orderBy('code')
            ->get()
            ->keyBy('id');

        if ($courses->isEmpty()) {
            return [
                $this->formatItem(
                    id: "dsn-empty-{$user->id}",
                    type: 'account_info',
                    title: 'Belum Ada Kelas Diampu',
                    message: "Akun {$user->name} belum memiliki penugasan kelas semester ini. Hubungi Tata Usaha (TU) atau BAAK.",
                    timestamp: $user->updated_at ?? now(),
                    url: route('lecturer.dashboard'),
                    badge: 'Info Akun',
                    badgeColor: 'bg-slate-100 text-slate-700 border-slate-200',
                    icon: 'ℹ️',
                ),
            ];
        }

        $items = [];
        $courseIds = $courses->keys();

        // 1. Peringatan Nilai Dikembalikan (Rejected) & Info Persetujuan (Approved) milik dosen ini
        foreach ($courses as $course) {
            if ($course->grade_status === 'rejected') {
                $timestamp = $course->updated_at ?? now();
                $notes = Str::limit((string) ($course->grade_rejection_notes ?: 'Periksa kembali kelengkapan nilai akhir.'), 90);
                $items[] = $this->formatItem(
                    id: "dsn-rej-{$course->id}-".md5((string) $course->grade_rejection_notes),
                    type: 'grade_rejected',
                    title: "Revisi Nilai BAAK: {$course->code}",
                    message: "Nilai {$course->code} ({$course->class_code}) dikembalikan BAAK: {$notes}",
                    timestamp: $timestamp,
                    url: route('lecturer.courses.gradebook', $course->id),
                    badge: 'Perlu Revisi',
                    badgeColor: 'bg-red-50 text-red-700 border-red-200',
                    icon: '⚠️',
                    priorityOffset: 600000,
                );
            } elseif ($course->grade_status === 'approved') {
                $timestamp = $course->grade_approved_at ?? $course->updated_at ?? now();
                $items[] = $this->formatItem(
                    id: "dsn-app-{$course->id}-{$timestamp->timestamp}",
                    type: 'grade_approved',
                    title: "Nilai Disetujui BAAK: {$course->code}",
                    message: "Nilai akhir {$course->name} ({$course->class_code}) disetujui BAAK dan siap disinkronkan ke SIAKAD.",
                    timestamp: $timestamp,
                    url: route('lecturer.courses.gradebook', $course->id),
                    badge: 'Disetujui BAAK',
                    badgeColor: 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    icon: '✅',
                    priorityOffset: 300000,
                );
            }
        }

        // 2. Sesi Presensi Mandiri (OTP) yang sedang aktif dibuka oleh dosen ini
        $activeOtpSessions = CourseSession::whereIn('course_id', $courseIds)
            ->where('is_attendance_open', true)
            ->where('attendance_open_until', '>', now())
            ->orderBy('attendance_open_until')
            ->take(2)
            ->get(['id', 'course_id', 'session_number', 'title', 'attendance_token', 'attendance_open_until', 'updated_at']);

        foreach ($activeOtpSessions as $session) {
            $course = $courses->get($session->course_id);
            $timestamp = $session->updated_at ?? now();
            $items[] = $this->formatItem(
                id: "dsn-otp-{$session->id}-{$session->attendance_token}",
                type: 'attendance_otp',
                title: 'Presensi OTP Aktif: '.($course?->code ?? 'Kelas')." P{$session->session_number}",
                message: "Token {$session->attendance_token} dibuka hingga ".$session->attendance_open_until->format('H:i')." WIB pada {$session->title}.",
                timestamp: $timestamp,
                url: route('lecturer.courses.show', $session->course_id),
                badge: 'OTP Aktif',
                badgeColor: 'bg-emerald-50 text-emerald-700 border-emerald-200',
                icon: '🔑',
                priorityOffset: 450000,
            );
        }

        // 3. Submisi tugas mahasiswa yang belum dinilai pada kelas yang diampu dosen ini
        $pendingSubmissions = AssignmentSubmission::whereHas('assignment', function ($query) use ($courseIds) {
            $query->whereIn('course_id', $courseIds);
        })
            ->whereNull('score')
            ->with(['student:id,name,npm', 'assignment:id,course_id,title'])
            ->latest('submitted_at')
            ->take(4)
            ->get();

        foreach ($pendingSubmissions as $sub) {
            $course = $courses->get($sub->assignment?->course_id);
            if (! $course) {
                continue;
            }

            $timestamp = $sub->submitted_at ?? $sub->created_at ?? now();
            $isLate = $sub->status === 'late';
            $studentLabel = ($sub->student?->name ?? 'Mahasiswa').($sub->student?->npm ? " ({$sub->student->npm})" : '');

            $items[] = $this->formatItem(
                id: "dsn-sub-{$sub->id}-{$timestamp->timestamp}",
                type: $isLate ? 'late_submission' : 'submission',
                title: $isLate ? "Submisi Terlambat: {$course->code}" : "Submisi Baru Masuk: {$course->code}",
                message: "{$studentLabel} mengumpulkan {$sub->assignment->title} ({$course->class_code}).",
                timestamp: $timestamp,
                url: route('lecturer.assignments.grade', $sub->assignment_id),
                badge: $isLate ? 'Terlambat' : 'Menunggu Nilai',
                badgeColor: $isLate ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200',
                icon: $isLate ? '⚠️' : '📝',
                priorityOffset: 200000,
            );
        }

        // 4. Riwayat Sinkronisasi SIAKAD untuk kelas milik dosen ini
        $syncLogs = GradeSyncLog::whereIn('course_id', $courseIds)
            ->latest('synced_at')
            ->take(2)
            ->get();

        foreach ($syncLogs as $log) {
            $course = $courses->get($log->course_id);
            if (! $course) {
                continue;
            }

            $timestamp = $log->synced_at ?? $log->created_at ?? now();
            $isSuccess = $log->status === 'success';
            $items[] = $this->formatItem(
                id: "dsn-sync-{$log->id}-{$log->status}-{$timestamp->timestamp}",
                type: 'siakad_sync',
                title: $isSuccess ? "Sync SIAKAD Sukses: {$course->code}" : "Sync SIAKAD Gagal: {$course->code}",
                message: $isSuccess
                    ? "Rekap nilai {$course->code} ({$course->class_code}) berhasil diproses oleh gateway SIAKAD."
                    : "Pengiriman nilai {$course->code} ({$course->class_code}) gagal: ".($log->error_message ?: 'Silakan kirim ulang.'),
                timestamp: $timestamp,
                url: route('lecturer.courses.gradebook', $course->id),
                badge: $isSuccess ? 'SIAKAD Sukses' : 'Sync Gagal',
                badgeColor: $isSuccess ? 'bg-indigo-50 text-indigo-700 border-indigo-200' : 'bg-red-50 text-red-700 border-red-200',
                icon: $isSuccess ? '🔄' : '⚠️',
            );
        }

        // 5. Fallback informatif real dari daftar kelas dosen (bila notifikasi masih sedikit)
        if (count($items) < 3) {
            $firstCourse = $courses->first();
            $courseCodes = $courses->pluck('code')->implode(', ');
            $totalStudents = (int) $courses->sum('active_students_count');

            $items[] = $this->formatItem(
                id: "dsn-summary-{$user->id}-{$courses->count()}-{$totalStudents}",
                type: 'course_summary',
                title: "Pengampu {$courses->count()} Kelas ({$courseCodes})",
                message: "Total {$totalStudents} mahasiswa aktif terdaftar di kelas yang Anda ampu semester ini.",
                timestamp: $firstCourse->updated_at ?? now(),
                url: route('lecturer.courses.show', $firstCourse->id),
                badge: 'Kelas Aktif',
                badgeColor: 'bg-slate-100 text-slate-700 border-slate-200',
                icon: '📚',
                priorityOffset: -100000,
            );
        }

        return $items;
    }

    /**
     * Notifikasi khusus akun Mahasiswa berdasarkan KRS, tugas, nilai, dan presensinya sendiri.
     *
     * @return list<array<string, mixed>>
     */
    protected function buildStudentNotifications(User $user): array
    {
        $enrolledCourses = $user->enrolledCourses()
            ->wherePivot('status', 'active')
            ->with('lecturer:id,name')
            ->select(['courses.id', 'courses.code', 'courses.name', 'courses.class_code', 'courses.lecturer_id', 'courses.credits'])
            ->orderBy('courses.code')
            ->get()
            ->keyBy('id');

        $droppedEnrollments = CourseEnrollment::with('course:id,code,name,class_code')
            ->where('student_id', $user->id)
            ->where('status', 'dropped')
            ->latest('updated_at')
            ->take(2)
            ->get();

        $items = [];

        foreach ($droppedEnrollments as $dropped) {
            $timestamp = $dropped->updated_at ?? $dropped->created_at ?? now();
            $items[] = $this->formatItem(
                id: "mhs-drop-{$user->id}-{$dropped->course_id}-{$timestamp->timestamp}",
                type: 'krs_dropped',
                title: 'Status KRS Dropped: '.($dropped->course?->code ?? 'Kelas'),
                message: 'Kepesertaan Anda pada kelas '.($dropped->course?->name ?? 'Mata Kuliah').' berstatus batal-tambah (dropped).',
                timestamp: $timestamp,
                url: route('student.dashboard'),
                badge: 'KRS Dropped',
                badgeColor: 'bg-amber-50 text-amber-700 border-amber-200',
                icon: '🧾',
            );
        }

        if ($enrolledCourses->isEmpty()) {
            $items[] = $this->formatItem(
                id: "mhs-empty-krs-{$user->id}",
                type: 'krs_empty',
                title: 'Belum Ada Mata Kuliah KRS Aktif',
                message: "Akun {$user->name} belum terdaftar ke kelas aktif mana pun. Hubungi Tata Usaha (TU) atau BAAK.",
                timestamp: $user->updated_at ?? now(),
                url: route('student.dashboard'),
                badge: 'Menunggu KRS',
                badgeColor: 'bg-amber-50 text-amber-700 border-amber-200',
                icon: '🎓',
            );

            return $items;
        }

        $courseIds = $enrolledCourses->keys();

        // 1. Sesi Presensi Mandiri (OTP) aktif yang belum di-check-in mahasiswa ini
        $activeOtpSessions = CourseSession::whereIn('course_id', $courseIds)
            ->where('is_attendance_open', true)
            ->where('attendance_open_until', '>', now())
            ->orderBy('attendance_open_until')
            ->get(['id', 'course_id', 'session_number', 'title', 'attendance_token', 'attendance_open_until', 'updated_at']);

        if ($activeOtpSessions->isNotEmpty()) {
            $checkedSessionIds = SessionAttendance::where('student_id', $user->id)
                ->whereIn('course_session_id', $activeOtpSessions->pluck('id'))
                ->where('status', 'hadir')
                ->pluck('course_session_id')
                ->flip();

            foreach ($activeOtpSessions as $session) {
                if ($checkedSessionIds->has($session->id)) {
                    continue;
                }

                $course = $enrolledCourses->get($session->course_id);
                $timestamp = $session->updated_at ?? now();
                $items[] = $this->formatItem(
                    id: "mhs-otp-{$session->id}-{$session->attendance_token}",
                    type: 'attendance_otp',
                    title: 'Presensi OTP Dibuka: '.($course?->code ?? 'Kelas'),
                    message: "Pertemuan {$session->session_number} ({$course?->name}) membuka absen mandiri s.d. ".$session->attendance_open_until->format('H:i').' WIB.',
                    timestamp: $timestamp,
                    url: route('student.courses.show', $session->course_id),
                    badge: 'Presensi Aktif',
                    badgeColor: 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    icon: '🔑',
                    priorityOffset: 600000,
                );
            }
        }

        // 2. Nilai tugas yang sudah dikoreksi milik mahasiswa ini
        $gradedSubmissions = AssignmentSubmission::where('student_id', $user->id)
            ->whereNotNull('score')
            ->whereHas('assignment', fn ($q) => $q->whereIn('course_id', $courseIds))
            ->with(['assignment:id,course_id,title'])
            ->latest('graded_at')
            ->take(3)
            ->get();

        foreach ($gradedSubmissions as $sub) {
            $course = $enrolledCourses->get($sub->assignment?->course_id);
            if (! $course) {
                continue;
            }

            $timestamp = $sub->graded_at ?? $sub->updated_at ?? now();
            $scoreDisplay = rtrim(rtrim(number_format((float) $sub->score, 2, '.', ''), '0'), '.');
            $feedbackSnippet = $sub->feedback ? ' — "'.Str::limit($sub->feedback, 60).'"' : '';

            $items[] = $this->formatItem(
                id: "mhs-grade-{$sub->id}-{$timestamp->timestamp}",
                type: 'grade',
                title: "Nilai Keluar: {$course->code} ({$scoreDisplay}/100)",
                message: "{$sub->assignment->title} pada {$course->name} telah dinilai{$feedbackSnippet}.",
                timestamp: $timestamp,
                url: route('student.courses.show', $course->id),
                badge: "Skor {$scoreDisplay}",
                badgeColor: 'bg-emerald-50 text-emerald-700 border-emerald-200',
                icon: '🌟',
                priorityOffset: 300000,
            );
        }

        // 3. Peringatan kehadiran di bawah 75% (syarat kelayakan UAS) per kelas mahasiswa
        $attendanceByCourse = $this->computeAttendanceStatsByCourse($user->id, $courseIds);
        foreach ($attendanceByCourse as $courseId => $attStat) {
            if ($attStat['recorded'] > 0 && $attStat['rate'] < 75) {
                $course = $enrolledCourses->get($courseId);
                if (! $course) {
                    continue;
                }

                $items[] = $this->formatItem(
                    id: "mhs-attwarn-{$user->id}-{$courseId}-{$attStat['hadir']}-{$attStat['recorded']}",
                    type: 'attendance_warning',
                    title: "Kehadiran {$attStat['rate']}%: {$course->code}",
                    message: "Kehadiran Anda di {$course->name} ({$attStat['hadir']}/{$attStat['recorded']} sesi) di bawah syarat minimal 75% UAS.",
                    timestamp: $attStat['latest_at'] ?? now(),
                    url: route('student.courses.show', $courseId),
                    badge: 'Syarat UAS < 75%',
                    badgeColor: 'bg-amber-50 text-amber-700 border-amber-200',
                    icon: '⚠️',
                    priorityOffset: 400000,
                );
                break; // Tampilkan paling mendesak agar dropdown tetap ringkas
            }
        }

        // 4. Tugas aktif di kelas mahasiswa yang BELUM dikumpulkan oleh mahasiswa ini
        $pendingAssignments = Assignment::whereIn('course_id', $courseIds)
            ->where('is_active', true)
            ->whereDoesntHave('submissions', fn ($q) => $q->where('student_id', $user->id))
            ->orderBy('due_date')
            ->take(3)
            ->get(['id', 'course_id', 'title', 'due_date', 'updated_at']);

        foreach ($pendingAssignments as $asg) {
            $course = $enrolledCourses->get($asg->course_id);
            if (! $course) {
                continue;
            }

            $timestamp = $asg->updated_at ?? $asg->created_at ?? now();
            $dueDate = $asg->due_date;
            $isOverdue = $dueDate && now()->gt($dueDate);
            $hoursLeft = $dueDate ? now()->diffInHours($dueDate, false) : 999;
            $isUrgent = ! $isOverdue && $hoursLeft >= 0 && $hoursLeft <= 48;

            $badge = $isOverdue ? 'Terlewat' : ($isUrgent ? 'Deadline Dekat' : 'Tugas Aktif');
            $badgeColor = $isOverdue || $isUrgent
                ? 'bg-red-50 text-red-700 border-red-200'
                : 'bg-amber-50 text-amber-700 border-amber-200';

            $lecturerName = $course->lecturer?->name ?? 'Dosen Pengampu';
            $dueText = $dueDate ? $dueDate->copy()->locale('id')->translatedFormat('d M Y, H:i').' WIB' : 'Sesuai jadwal';

            $items[] = $this->formatItem(
                id: "mhs-todo-{$asg->id}-{$timestamp->timestamp}",
                type: 'assignment',
                title: $asg->title,
                message: "{$course->code} ({$course->name}) • {$lecturerName}. Batas kumpul: {$dueText}.",
                timestamp: $timestamp,
                url: route('student.courses.show', $course->id),
                badge: $badge,
                badgeColor: $badgeColor,
                icon: '📝',
                priorityOffset: $isUrgent ? 350000 : 150000,
            );
        }

        // 5. Submisi mahasiswa ini yang menunggu penilaian dosen
        $waitingSubmissions = AssignmentSubmission::where('student_id', $user->id)
            ->whereNull('score')
            ->whereHas('assignment', fn ($q) => $q->whereIn('course_id', $courseIds))
            ->with('assignment:id,course_id,title')
            ->latest('submitted_at')
            ->take(2)
            ->get();

        foreach ($waitingSubmissions as $sub) {
            $course = $enrolledCourses->get($sub->assignment?->course_id);
            if (! $course) {
                continue;
            }

            $timestamp = $sub->submitted_at ?? $sub->created_at ?? now();
            $isLate = $sub->status === 'late';
            $items[] = $this->formatItem(
                id: "mhs-wait-{$sub->id}-{$timestamp->timestamp}",
                type: 'submission_pending',
                title: "Terkumpul: {$course->code} - {$sub->assignment->title}",
                message: $isLate
                    ? 'Tugas dikumpulkan dengan status terlambat dan sedang menunggu koreksi dosen.'
                    : 'Tugas berhasil dikumpulkan tepat waktu dan sedang menunggu penilaian dosen.',
                timestamp: $timestamp,
                url: route('student.courses.show', $course->id),
                badge: $isLate ? 'Terkumpul Terlambat' : 'Menunggu Nilai',
                badgeColor: $isLate ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-blue-50 text-blue-700 border-blue-200',
                icon: '📤',
            );
        }

        // 6. Materi terbaru di kelas yang diikuti mahasiswa (jika masih ada ruang)
        if (count($items) < 6) {
            $latestMaterial = CourseMaterial::where('visibility', 'published')
                ->whereHas('session', fn ($q) => $q->whereIn('course_id', $courseIds))
                ->with('session:id,course_id,session_number,title')
                ->latest('created_at')
                ->first();

            if ($latestMaterial && $latestMaterial->session) {
                $course = $enrolledCourses->get($latestMaterial->session->course_id);
                if ($course) {
                    $timestamp = $latestMaterial->created_at ?? now();
                    $items[] = $this->formatItem(
                        id: "mhs-mat-{$latestMaterial->id}-{$timestamp->timestamp}",
                        type: 'material',
                        title: "Materi Pertemuan {$latestMaterial->session->session_number}: {$course->code}",
                        message: "{$latestMaterial->title} tersedia pada mata kuliah {$course->name}.",
                        timestamp: $timestamp,
                        url: route('student.courses.show', $course->id),
                        badge: 'Materi Kuliah',
                        badgeColor: 'bg-blue-50 text-blue-700 border-blue-200',
                        icon: '📚',
                        priorityOffset: -100000,
                    );
                }
            }
        }

        return $items;
    }

    /**
     * Hitung rasio kehadiran mahasiswa per mata kuliah secara efisien tanpa N+1 query.
     *
     * @param  Collection<int, int>  $courseIds
     * @return array<int, array{hadir: int, recorded: int, rate: int, latest_at: CarbonInterface|null}>
     */
    protected function computeAttendanceStatsByCourse(int $studentId, Collection $courseIds): array
    {
        $attendances = SessionAttendance::where('student_id', $studentId)
            ->whereHas('session', fn ($q) => $q->whereIn('course_id', $courseIds))
            ->with('session:id,course_id')
            ->get(['id', 'course_session_id', 'status', 'updated_at']);

        $grouped = [];
        foreach ($attendances as $att) {
            $courseId = $att->session?->course_id;
            if (! $courseId) {
                continue;
            }

            if (! isset($grouped[$courseId])) {
                $grouped[$courseId] = [
                    'hadir' => 0,
                    'recorded' => 0,
                    'rate' => 100,
                    'latest_at' => null,
                ];
            }

            $grouped[$courseId]['recorded']++;
            if ($att->status === 'hadir') {
                $grouped[$courseId]['hadir']++;
            }

            if (! $grouped[$courseId]['latest_at'] || ($att->updated_at && $att->updated_at->gt($grouped[$courseId]['latest_at']))) {
                $grouped[$courseId]['latest_at'] = $att->updated_at;
            }
        }

        foreach ($grouped as $courseId => $stat) {
            $grouped[$courseId]['rate'] = $stat['recorded'] > 0
                ? (int) round(($stat['hadir'] / $stat['recorded']) * 100)
                : 100;
        }

        return $grouped;
    }

    /**
     * Format struktur notifikasi standar untuk dikirim ke Inertia frontend.
     *
     * @return array<string, mixed>
     */
    protected function formatItem(
        string $id,
        string $type,
        string $title,
        string $message,
        mixed $timestamp,
        string $url,
        string $badge,
        string $badgeColor,
        string $icon,
        int $priorityOffset = 0
    ): array {
        $carbonTime = $this->asCarbon($timestamp);

        return [
            'id' => Str::limit($id, 120, ''),
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'time' => $carbonTime->copy()->locale('id')->diffForHumans(),
            'read' => false,
            'url' => $url,
            'badge' => $badge,
            'badgeColor' => $badgeColor,
            'icon' => $icon,
            'sort_at' => $carbonTime->timestamp + $priorityOffset,
        ];
    }

    /**
     * Pastikan nilai tanggal selalu berbentuk CarbonInterface.
     */
    protected function asCarbon(mixed $value): CarbonInterface
    {
        if ($value instanceof CarbonInterface) {
            return $value;
        }

        if ($value) {
            return Carbon::parse($value);
        }

        return now();
    }
}
