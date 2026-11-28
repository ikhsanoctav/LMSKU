<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\GradeSyncLog;
use App\Models\SessionAttendance;
use App\Models\User;
use Database\Seeders\LecturerModuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LecturerModuleSeeder::class);
    }

    public function test_guests_cannot_mark_notifications_as_read(): void
    {
        $this->post('/notifications/read', ['id' => 'test-1'])
            ->assertRedirect('/login');

        $this->postJson('/notifications/read-all')
            ->assertStatus(401);
    }

    public function test_lecturer_notifications_are_isolated_per_account(): void
    {
        $fauzi = User::where('email', 'dosen@ukri.ac.id')->firstOrFail();
        $siti = User::where('email', 'dosen.siti@ukri.ac.id')->firstOrFail();
        $newLecturer = User::factory()->create(['role' => 'dosen', 'name' => 'Dosen Baru LMSKU']);

        $fauziCourse = Course::where('lecturer_id', $fauzi->id)->firstOrFail();
        $fauziCourse->update([
            'grade_status' => 'rejected',
            'grade_rejection_notes' => 'Lengkapi bobot komponen UAS.',
        ]);

        // 1. Akun Ahmad Fauzi hanya menerima notifikasi kelasnya sendiri (termasuk revisi nilai)
        $this->actingAs($fauzi)
            ->get('/lecturer/dashboard')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('notifications.items', function ($items) use ($fauziCourse, $fauzi) {
                    $list = collect($items);
                    $titles = $list->pluck('title')->implode(' | ');
                    $urls = $list->pluck('url')->implode(' | ');

                    $fauziAssignmentIds = Assignment::where('course_id', $fauziCourse->id)->pluck('id')->all();
                    $hasRejection = $list->contains(fn ($item) => str_contains($item['title'], 'Revisi Nilai') && str_contains($item['message'], 'Lengkapi bobot komponen UAS.'));
                    $hasOtherCourse = str_contains($titles, 'IF-402') || str_contains($titles, 'IF-405') || str_contains($titles, 'SI-201');
                    $hasValidUrl = $list->every(fn ($item) => str_starts_with($item['url'], route('lecturer.dashboard', absolute: false)) || str_contains($item['url'], '/lecturer/'));

                    return $hasRejection
                        && ! $hasOtherCourse
                        && $hasValidUrl
                        && $fauzi->teachingCourses()->count() > 0
                        && count($fauziAssignmentIds) > 0
                        && ! str_contains($urls, 'IF-402');
                })
            );

        // 2. Akun Siti Nurhaliza hanya menerima notifikasi IF-402/IF-308, tidak menerima IF-301 atau revisi Fauzi
        $sitiAssignmentIds = Assignment::whereHas('course', fn ($q) => $q->where('lecturer_id', $siti->id))
            ->pluck('id')
            ->map(fn ($id) => "/lecturer/assignments/{$id}/grade")
            ->all();

        $this->actingAs($siti)
            ->get('/lecturer/dashboard')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('notifications.items', function ($items) use ($sitiAssignmentIds) {
                    $list = collect($items);
                    $combinedText = $list->pluck('title')->merge($list->pluck('message'))->implode(' ');
                    $submissionItems = $list->where('type', 'submission');

                    $allUrlsBelongToSiti = $submissionItems->every(function ($item) use ($sitiAssignmentIds) {
                        foreach ($sitiAssignmentIds as $allowedUrl) {
                            if (str_contains($item['url'], $allowedUrl)) {
                                return true;
                            }
                        }

                        return false;
                    });

                    return ! str_contains($combinedText, 'IF-301')
                        && ! str_contains($combinedText, 'Lengkapi bobot komponen UAS')
                        && str_contains($combinedText, 'IF-402')
                        && $allUrlsBelongToSiti;
                })
            );

        // 3. Dosen baru tanpa kelas tidak melihat data dosen lain
        $this->actingAs($newLecturer)
            ->get('/lecturer/dashboard')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('notifications.items.0.title', 'Belum Ada Kelas Diampu')
                ->where('notifications.items.0.message', fn ($msg) => str_contains($msg, $newLecturer->name))
            );
    }

    public function test_student_notifications_reflect_individual_grades_attendance_and_enrollments(): void
    {
        $gradedStudent = User::where('email', 'mahasiswa@ukri.ac.id')->firstOrFail();
        $latePendingStudent = User::where('email', 'chairul.a@mhs.ukri.ac.id')->firstOrFail();
        $lowAttendanceStudent = User::where('email', 'farhan.r@mhs.ukri.ac.id')->firstOrFail();
        $unenrolledStudent = User::factory()->create(['role' => 'mahasiswa', 'name' => 'Mahasiswa Baru']);

        // 1. Mahasiswa dengan skor 92.5 melihat nilai pribadinya
        $this->actingAs($gradedStudent)
            ->get('/student/dashboard')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('notifications.items', fn ($items) => collect($items)->contains(fn ($i) => $i['type'] === 'grade' && str_contains($i['title'], '92.5/100')))
            );

        // 2. Chairul Anwar (terlambat & belum dinilai) tidak melihat nilai 92.5, melainkan status menunggu nilai miliknya
        $this->actingAs($latePendingStudent)
            ->get('/student/dashboard')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('notifications.items', function ($items) {
                    $list = collect($items);
                    $hasOtherScore = $list->contains(fn ($i) => str_contains($i['title'], '92.5'));
                    $hasOwnPending = $list->contains(fn ($i) => $i['type'] === 'submission_pending' && $i['badge'] === 'Terkumpul Terlambat');

                    return ! $hasOtherScore && $hasOwnPending;
                })
            );

        // 3. Farhan Ramadhan (alpa di pertemuan 1 & 2) mendapat peringatan syarat UAS < 75%
        $this->actingAs($lowAttendanceStudent)
            ->get('/student/dashboard')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('notifications.items', fn ($items) => collect($items)->contains(fn ($i) => $i['type'] === 'attendance_warning' && $i['badge'] === 'Syarat UAS < 75%'))
            );

        // 4. Mahasiswa baru tanpa KRS tidak menerima notifikasi kelas milik mahasiswa lain
        $this->actingAs($unenrolledStudent)
            ->get('/student/dashboard')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('notifications.items.0.type', 'krs_empty')
                ->where('notifications.items.0.message', fn ($msg) => str_contains($msg, $unenrolledStudent->name))
            );
    }

    public function test_student_receives_active_otp_notification_and_clears_after_checkin(): void
    {
        $lecturer = User::where('email', 'dosen@ukri.ac.id')->firstOrFail();
        $student = User::where('email', 'mahasiswa@ukri.ac.id')->firstOrFail();
        $course = Course::where('lecturer_id', $lecturer->id)->firstOrFail();
        $session = $course->sessions()->where('session_number', 3)->firstOrFail();

        $this->actingAs($lecturer)->post("/lecturer/courses/{$course->id}/sessions/{$session->id}/open-attendance", [
            'duration_minutes' => 30,
        ]);

        $session->refresh();

        // Sebelum check-in: notifikasi OTP muncul untuk mahasiswa peserta kelas
        $this->actingAs($student)
            ->get('/student/dashboard')
            ->assertInertia(fn (Assert $page) => $page
                ->where('notifications.items', fn ($items) => collect($items)->contains(fn ($i) => $i['type'] === 'attendance_otp' && str_contains($i['title'], $course->code)))
            );

        // Mahasiswa check-in OTP
        SessionAttendance::create([
            'course_session_id' => $session->id,
            'student_id' => $student->id,
            'status' => 'hadir',
            'check_in_at' => now(),
        ]);

        // Setelah check-in: notifikasi OTP untuk sesi tersebut tidak lagi muncul sebagai pending
        $this->actingAs($student)
            ->get('/student/dashboard')
            ->assertInertia(fn (Assert $page) => $page
                ->where('notifications.items', fn ($items) => ! collect($items)->contains(fn ($i) => $i['id'] === "mhs-otp-{$session->id}-{$session->attendance_token}"))
            );
    }

    public function test_tu_baak_and_superadmin_notifications_respect_role_boundaries(): void
    {
        $tu = User::where('role', 'tu')->firstOrFail();
        $baak = User::where('role', 'akademik')->firstOrFail();
        $superadmin = User::where('role', 'superadmin')->firstOrFail();

        $course = Course::firstOrFail();
        $course->update(['grade_status' => 'submitted', 'grade_submitted_at' => now()]);

        CourseEnrollment::where('course_id', $course->id)
            ->where('student_id', User::where('role', 'mahasiswa')->firstOrFail()->id)
            ->update(['status' => 'dropped']);

        GradeSyncLog::create([
            'course_id' => $course->id,
            'user_id' => $course->lecturer_id,
            'payload' => ['course_code' => $course->code],
            'response' => ['status_code' => 500],
            'status' => 'failed',
            'error_message' => 'Gateway Timeout',
            'synced_at' => now(),
        ]);

        // 1. TU hanya menerima link jadwal & roster (tidak pernah /admin/users, /admin/monitoring, /admin/provisioning)
        $this->actingAs($tu)
            ->get('/admin/dashboard')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('notifications.items', function ($items) {
                    $list = collect($items);

                    return $list->isNotEmpty() && $list->every(function ($item) {
                        $url = $item['url'];

                        return str_contains($url, '/admin/schedules') || str_contains($url, '/admin/rosters');
                    });
                })
            );

        // 2. BAAK menerima pengajuan approval nilai dan log sync, tidak pernah menerima /admin/users
        $this->actingAs($baak)
            ->get('/admin/dashboard')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('notifications.items', function ($items) use ($course) {
                    $list = collect($items);
                    $hasApproval = $list->contains(fn ($i) => $i['type'] === 'grade_submitted' && str_contains($i['title'], $course->code));
                    $hasNoUsersRoute = $list->every(fn ($i) => ! str_contains($i['url'], '/admin/users'));

                    return $hasApproval && $hasNoUsersRoute;
                })
            );

        // 3. SuperAdmin menerima info 5 role + failed sync log + monitoring
        $this->actingAs($superadmin)
            ->get('/admin/dashboard')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('notifications.items', function ($items) {
                    $list = collect($items);

                    return $list->contains(fn ($i) => $i['type'] === 'roles' && str_contains($i['url'], '/admin/users'))
                        && $list->contains(fn ($i) => $i['type'] === 'sync_failed');
                })
            );
    }

    public function test_notification_read_state_persists_per_user_and_validates_input(): void
    {
        $lecturer = User::where('email', 'dosen@ukri.ac.id')->firstOrFail();
        $otherLecturer = User::where('email', 'dosen.siti@ukri.ac.id')->firstOrFail();

        // Validasi payload kosong ditolak
        $this->actingAs($lecturer)
            ->postJson('/notifications/read', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('id');

        $initialPage = $this->actingAs($lecturer)->get('/lecturer/dashboard');
        $items = $initialPage->inertiaProps('notifications.items');
        $this->assertNotEmpty($items);
        $firstId = $items[0]['id'];
        $initialUnread = $initialPage->inertiaProps('notifications.unread_count');

        // Tandai 1 notifikasi dibaca
        $this->actingAs($lecturer)
            ->postJson('/notifications/read', ['id' => $firstId])
            ->assertStatus(200)
            ->assertJson(['status' => 'ok']);

        $this->assertDatabaseHas('notification_reads', [
            'user_id' => $lecturer->id,
            'notification_key' => $firstId,
        ]);

        // Unread count akun bersangkutan berkurang
        $afterSingleRead = $this->actingAs($lecturer)->get('/lecturer/dashboard');
        $this->assertEquals($initialUnread - 1, $afterSingleRead->inertiaProps('notifications.unread_count'));

        // Akun lain tetap belum membaca notifikasinya sendiri
        $otherPage = $this->actingAs($otherLecturer)->get('/lecturer/dashboard');
        $this->assertGreaterThan(0, $otherPage->inertiaProps('notifications.unread_count'));

        // Tandai semua dibaca
        $this->actingAs($lecturer)
            ->postJson('/notifications/read-all')
            ->assertStatus(200);

        $afterAllRead = $this->actingAs($lecturer)->get('/lecturer/dashboard');
        $this->assertEquals(0, $afterAllRead->inertiaProps('notifications.unread_count'));
    }
}
