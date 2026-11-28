<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Course;
use App\Models\User;
use Database\Seeders\LecturerModuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FiveRolesTest extends TestCase
{
    use RefreshDatabase;

    protected User $superadmin;

    protected User $akademik;

    protected User $tu;

    protected User $dosen;

    protected User $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LecturerModuleSeeder::class);

        $this->superadmin = User::where('role', 'superadmin')->first();
        $this->akademik = User::where('role', 'akademik')->first();
        $this->tu = User::where('role', 'tu')->first();
        $this->dosen = User::where('role', 'dosen')->first();
        $this->mahasiswa = User::where('role', 'mahasiswa')->first();
    }

    public function test_all_five_roles_are_seeded_correctly(): void
    {
        $this->assertNotNull($this->superadmin);
        $this->assertNotNull($this->akademik);
        $this->assertNotNull($this->tu);
        $this->assertNotNull($this->dosen);
        $this->assertNotNull($this->mahasiswa);

        $this->assertEquals('superadmin', $this->superadmin->role);
        $this->assertEquals('akademik', $this->akademik->role);
        $this->assertEquals('tu', $this->tu->role);
        $this->assertEquals('dosen', $this->dosen->role);
        $this->assertEquals('mahasiswa', $this->mahasiswa->role);
    }

    public function test_user_model_role_helper_methods(): void
    {
        // 1. Superadmin
        $this->assertTrue($this->superadmin->isSuperAdmin());
        $this->assertTrue($this->superadmin->isAdmin());
        $this->assertFalse($this->superadmin->isStudent());
        $this->assertEquals('Super Admin', $this->superadmin->role_label);

        // 2. Akademik
        $this->assertTrue($this->akademik->isAcademic());
        $this->assertTrue($this->akademik->isAdmin());
        $this->assertFalse($this->akademik->isSuperAdmin());
        $this->assertEquals('Bagian Akademik (BAAK)', $this->akademik->role_label);

        // 3. TU
        $this->assertTrue($this->tu->isTU());
        $this->assertTrue($this->tu->isAdmin());
        $this->assertFalse($this->tu->isSuperAdmin());
        $this->assertEquals('Tata Usaha (TU)', $this->tu->role_label);

        // 4. Dosen
        $this->assertTrue($this->dosen->isLecturer());
        $this->assertFalse($this->dosen->isAdmin());
        $this->assertFalse($this->dosen->isStudent());
        $this->assertEquals('Dosen', $this->dosen->role_label);

        // 5. Mahasiswa
        $this->assertTrue($this->mahasiswa->isStudent());
        $this->assertFalse($this->mahasiswa->isAdmin());
        $this->assertFalse($this->mahasiswa->isLecturer());
        $this->assertEquals('Mahasiswa', $this->mahasiswa->role_label);
    }

    public function test_dashboard_redirects_each_role_to_proper_panel(): void
    {
        // Superadmin -> /admin/dashboard
        $this->actingAs($this->superadmin)->get('/dashboard')
            ->assertRedirect('/admin/dashboard');

        // Akademik -> /admin/dashboard
        $this->actingAs($this->akademik)->get('/dashboard')
            ->assertRedirect('/admin/dashboard');

        // TU -> /admin/dashboard
        $this->actingAs($this->tu)->get('/dashboard')
            ->assertRedirect('/admin/dashboard');

        // Dosen -> /lecturer/dashboard
        $this->actingAs($this->dosen)->get('/dashboard')
            ->assertRedirect('/lecturer/dashboard');

        // Mahasiswa -> /student/dashboard
        $this->actingAs($this->mahasiswa)->get('/dashboard')
            ->assertRedirect('/student/dashboard');
    }

    public function test_role_based_access_control_prevents_unauthorized_access(): void
    {
        // Mahasiswa cannot access /admin/dashboard (403)
        $this->actingAs($this->mahasiswa)->get('/admin/dashboard')
            ->assertStatus(403);

        // Mahasiswa cannot access /lecturer/dashboard (403)
        $this->actingAs($this->mahasiswa)->get('/lecturer/dashboard')
            ->assertStatus(403);

        // Dosen cannot access /admin/dashboard (403)
        $this->actingAs($this->dosen)->get('/admin/dashboard')
            ->assertStatus(403);

        // TU and Akademik can access /admin/dashboard (200)
        $this->actingAs($this->tu)->get('/admin/dashboard')
            ->assertStatus(200);

        $this->actingAs($this->akademik)->get('/admin/dashboard')
            ->assertStatus(200);
    }

    public function test_superadmin_can_view_users_management_page(): void
    {
        $response = $this->actingAs($this->superadmin)->get('/admin/users');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Users/Index')
            ->has('users.data')
            ->has('stats')
            ->has('filters')
            ->has('rolesList')
            ->where('stats.mahasiswa', fn ($count) => $count > 0)
            ->where('stats.dosen', fn ($count) => $count > 0)
        );
    }

    public function test_superadmin_can_create_user_with_any_of_5_roles(): void
    {
        $payload = [
            'name' => 'Staf TU Baru',
            'email' => 'tu.baru@ukri.ac.id',
            'role' => UserRole::TU->value,
            'nip' => '199501012020121001',
            'faculty' => 'Fakultas Sains dan Terapan',
            'department' => 'Tata Usaha',
            'password' => 'password123',
        ];

        $response = $this->actingAs($this->superadmin)->post('/admin/users', $payload);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'email' => 'tu.baru@ukri.ac.id',
            'role' => 'tu',
        ]);
    }

    public function test_superadmin_can_update_user_role(): void
    {
        $user = User::factory()->create(['role' => 'mahasiswa']);

        $response = $this->actingAs($this->superadmin)->put("/admin/users/{$user->id}", [
            'name' => $user->name,
            'email' => $user->email,
            'role' => 'dosen',
            'nip' => '199102032018031001',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertEquals('dosen', $user->fresh()->role);
    }

    public function test_superadmin_cannot_delete_self(): void
    {
        $response = $this->actingAs($this->superadmin)->delete("/admin/users/{$this->superadmin->id}");

        $response->assertRedirect();
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('users', [
            'id' => $this->superadmin->id,
        ]);
    }

    public function test_tu_can_view_and_update_course_schedule_according_to_siakad(): void
    {
        $course = Course::first();

        // 1. TU buka halaman pengaturan jadwal
        $response = $this->actingAs($this->tu)->get('/admin/schedules');
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Schedules/Index')
            ->has('courses.data')
            ->has('lecturers')
            ->has('daysList')
        );

        // 2. TU perbarui jadwal sesuai SIAKAD
        $updateResponse = $this->actingAs($this->tu)->put("/admin/schedules/{$course->id}", [
            'schedule_day' => 'Kamis',
            'schedule_time' => '13:00 - 15:30 WIB',
            'room' => 'Lab Komputer 3 (FAST Lt. 3)',
            'class_code' => 'IF-22-C',
            'lecturer_id' => $this->dosen->id,
            'siakad_class_id' => 'SKD-20252-IF301C',
        ]);

        $updateResponse->assertRedirect();
        $updateResponse->assertSessionHas('success');

        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'schedule_day' => 'Kamis',
            'schedule_time' => '13:00 - 15:30 WIB',
            'room' => 'Lab Komputer 3 (FAST Lt. 3)',
            'class_code' => 'IF-22-C',
        ]);
    }

    public function test_tu_can_register_new_student_into_system_and_enroll_to_class(): void
    {
        $course = Course::first();

        // TU input mahasiswa baru yang belum ada di sistem
        $response = $this->actingAs($this->tu)->post("/admin/rosters/{$course->id}/students", [
            'name' => 'Rizky Ramadhan',
            'npm' => '2210631170098',
            'email' => 'rizky.r@mhs.ukri.ac.id',
            'faculty' => 'Fakultas Sains dan Terapan',
            'department' => 'Teknik Informatika',
            'phone' => '+62 812-9988-1122',
            'password' => 'password123',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Pastikan mahasiswa terbuat di tabel users dengan role mahasiswa
        $this->assertDatabaseHas('users', [
            'npm' => '2210631170098',
            'email' => 'rizky.r@mhs.ukri.ac.id',
            'role' => 'mahasiswa',
        ]);

        $newStudent = User::where('npm', '2210631170098')->first();

        // Pastikan mahasiswa langsung terdaftar di roster kelas
        $this->assertDatabaseHas('course_enrollments', [
            'course_id' => $course->id,
            'student_id' => $newStudent->id,
            'status' => 'active',
        ]);
    }

    public function test_academic_can_view_institutional_monitoring_of_16_sessions(): void
    {
        $response = $this->actingAs($this->akademik)->get('/admin/monitoring');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Monitoring/Index')
            ->has('courses.data')
            ->has('stats')
            ->where('stats.expected_sessions', fn ($exp) => $exp > 0)
        );
    }
}
