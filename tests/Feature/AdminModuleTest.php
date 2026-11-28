<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\GradeSyncLog;
use App\Models\User;
use Database\Seeders\LecturerModuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminModuleTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $lecturer;

    protected User $student;

    protected Course $course;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LecturerModuleSeeder::class);

        $this->admin = User::where('role', 'admin')->first();
        $this->lecturer = User::where('role', 'dosen')->first();
        $this->student = User::where('role', 'mahasiswa')->first();
        $this->course = Course::first();
    }

    public function test_admin_can_view_admin_dashboard(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/dashboard');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dashboard')
            ->has('stats')
            ->has('recentLogs')
            ->has('gatewayStatus')
            ->where('gatewayStatus.status', 'operational')
        );
    }

    public function test_admin_can_view_sync_logs(): void
    {
        // Pastikan ada log
        GradeSyncLog::create([
            'course_id' => $this->course->id,
            'user_id' => $this->lecturer->id,
            'payload' => ['course_code' => $this->course->code, 'total_students' => 5],
            'response' => ['status_code' => 200, 'reference_number' => 'SYNC-TEST01'],
            'status' => 'success',
            'synced_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->get('/admin/sync-logs');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Admin/SyncLogs/Index')
            ->has('logs.data')
            ->has('stats')
            ->has('filters')
        );
    }

    public function test_admin_can_force_resync_grade(): void
    {
        $log = GradeSyncLog::create([
            'course_id' => $this->course->id,
            'user_id' => $this->lecturer->id,
            'payload' => ['course_code' => $this->course->code, 'total_students' => 5],
            'response' => ['status_code' => 500, 'error' => 'Gateway Timeout'],
            'status' => 'failed',
            'error_message' => 'Simulated Gateway Timeout',
            'synced_at' => now()->subHours(2),
        ]);

        $response = $this->actingAs($this->admin)->post("/admin/sync-logs/{$log->id}/resync");

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Memastikan log baru dengan status success terbuat dari eksekusi force re-sync
        $this->assertDatabaseHas('grade_sync_logs', [
            'course_id' => $this->course->id,
            'status' => 'success',
        ]);
    }

    public function test_admin_can_view_provisioning_panel(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/provisioning');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Provisioning/Index')
            ->has('courses')
            ->has('stats')
        );
    }

    public function test_admin_can_trigger_automated_provisioning(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/provisioning/trigger');

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Pastikan kelas dan roster tersinkronisasi
        $this->assertDatabaseHas('courses', [
            'siakad_class_id' => 'SKD-20252-IF301A',
        ]);

        // Pastikan penanganan status dropped (batal tambah) tersimpan
        $this->assertDatabaseHas('course_enrollments', [
            'status' => 'dropped',
        ]);
    }

    public function test_dashboard_redirects_admin_to_admin_dashboard(): void
    {
        $response = $this->actingAs($this->admin)->get('/dashboard');

        $response->assertRedirect('/admin/dashboard');
    }

    public function test_schedule_update_prevents_room_conflict(): void
    {
        $courses = Course::take(2)->get();
        $course1 = $courses[0];
        $course2 = $courses[1];

        $course1->update([
            'schedule_day' => 'Senin',
            'schedule_time' => '08:00 - 10:30 WIB',
            'room' => 'Lab Komputer 301',
        ]);

        $response = $this->actingAs($this->admin)->put("/admin/schedules/{$course2->id}", [
            'schedule_day' => 'Senin',
            'schedule_time' => '09:00 - 11:30 WIB',
            'room' => 'Lab Komputer 301',
            'class_code' => $course2->class_code,
            'lecturer_id' => $course2->lecturer_id,
        ]);

        $response->assertSessionHasErrors(['room']);
    }

    public function test_schedule_update_prevents_lecturer_conflict(): void
    {
        $courses = Course::take(2)->get();
        $course1 = $courses[0];
        $course2 = $courses[1];

        $course1->update([
            'schedule_day' => 'Senin',
            'schedule_time' => '08:00 - 10:30 WIB',
            'room' => 'Lab Komputer 301',
            'lecturer_id' => $this->lecturer->id,
        ]);

        $response = $this->actingAs($this->admin)->put("/admin/schedules/{$course2->id}", [
            'schedule_day' => 'Senin',
            'schedule_time' => '10:00 - 12:30 WIB',
            'room' => 'Ruang Teori 101',
            'class_code' => $course2->class_code,
            'lecturer_id' => $this->lecturer->id,
        ]);

        $response->assertSessionHasErrors(['lecturer_id']);
    }
}
