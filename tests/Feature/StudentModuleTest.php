<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\User;
use Database\Seeders\LecturerModuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StudentModuleTest extends TestCase
{
    use RefreshDatabase;

    protected User $student;

    protected User $lecturer;

    protected Course $course;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LecturerModuleSeeder::class);

        $this->student = User::where('role', 'mahasiswa')->first();
        $this->lecturer = User::where('role', 'dosen')->first();
        $this->course = Course::first();
    }

    public function test_student_can_view_student_dashboard(): void
    {
        $response = $this->actingAs($this->student)->get('/student/dashboard');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Student/Dashboard')
            ->has('courses')
            ->has('upcomingTasks')
            ->has('stats')
            ->where('stats.total_courses', 8)
        );
    }

    public function test_student_dashboard_calculates_credits_and_enrolled_courses(): void
    {
        $response = $this->actingAs($this->student)->get('/student/dashboard');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Student/Dashboard')
            ->where('stats.total_courses', 8)
            ->where('stats.total_credits', 24)
            ->has('courses.0', fn (Assert $c) => $c
                ->has('id')
                ->has('code')
                ->has('name')
                ->has('class_code')
                ->has('credits')
                ->has('lecturer')
                ->has('attendance_rate')
                ->has('task_progress')
                ->etc()
            )
        );
    }

    public function test_generic_dashboard_route_redirects_student_to_student_dashboard(): void
    {
        $response = $this->actingAs($this->student)->get('/dashboard');

        $response->assertRedirect('/student/dashboard');
    }

    public function test_generic_dashboard_route_redirects_lecturer_to_lecturer_dashboard(): void
    {
        $response = $this->actingAs($this->lecturer)->get('/dashboard');

        $response->assertRedirect('/lecturer/dashboard');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/student/dashboard');

        $response->assertRedirect('/login');
    }

    public function test_student_can_view_course_learning_room(): void
    {
        $response = $this->actingAs($this->student)->get("/student/courses/{$this->course->id}");

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Student/Courses/Show')
            ->has('course')
            ->has('sessions')
            ->has('stats')
            ->where('course.id', $this->course->id)
            ->where('stats.total_sessions', 16)
        );
    }

    public function test_student_can_submit_assignment_successfully(): void
    {
        Storage::fake('public');

        $assignment = Assignment::where('course_id', $this->course->id)->first();
        $this->assertNotNull($assignment);

        $file = UploadedFile::fake()->create('tugas_rekayasa_web.pdf', 500, 'application/pdf');

        $response = $this->actingAs($this->student)->post("/student/assignments/{$assignment->id}/submit", [
            'file' => $file,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('assignment_submissions', [
            'assignment_id' => $assignment->id,
            'student_id' => $this->student->id,
            'file_name' => 'tugas_rekayasa_web.pdf',
            'file_ext' => 'pdf',
        ]);
    }

    public function test_student_cannot_submit_with_unallowed_file_extension(): void
    {
        Storage::fake('public');

        $assignment = Assignment::where('course_id', $this->course->id)->first();
        $this->assertNotNull($assignment);

        $file = UploadedFile::fake()->create('script_berbahaya.exe', 100);

        $response = $this->actingAs($this->student)->post("/student/assignments/{$assignment->id}/submit", [
            'file' => $file,
        ]);

        $response->assertSessionHasErrors('file');
    }

    public function test_student_can_self_attend_with_valid_otp_token(): void
    {
        $session = $this->course->sessions()->first();
        $this->assertNotNull($session);

        // 1. Dosen membuka sesi presensi dengan token OTP
        $this->actingAs($this->lecturer)->post("/lecturer/courses/{$this->course->id}/sessions/{$session->id}/open-attendance", [
            'duration_minutes' => 30,
        ]);

        $session->refresh();
        $this->assertTrue($session->isAttendanceActive());
        $token = $session->attendance_token;
        $this->assertNotNull($token);

        // 2. Mahasiswa melakukan presensi mandiri dengan token yang tepat
        $response = $this->actingAs($this->student)->post("/student/courses/{$this->course->id}/sessions/{$session->id}/self-attend", [
            'token' => $token,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('session_attendances', [
            'course_session_id' => $session->id,
            'student_id' => $this->student->id,
            'status' => 'hadir',
        ]);
    }

    public function test_student_cannot_self_attend_with_invalid_or_expired_token(): void
    {
        $session = $this->course->sessions()->first();

        // Sesi presensi ditutup
        $session->update([
            'is_attendance_open' => false,
            'attendance_token' => null,
        ]);

        $response = $this->actingAs($this->student)->post("/student/courses/{$this->course->id}/sessions/{$session->id}/self-attend", [
            'token' => 'WRONG1',
        ]);

        $response->assertSessionHasErrors('token');
    }
}
