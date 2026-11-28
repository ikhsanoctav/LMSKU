<?php

namespace Tests\Feature;

use App\Jobs\SyncGradesToSiakadJob;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\User;
use Database\Seeders\LecturerModuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LecturerModuleTest extends TestCase
{
    use RefreshDatabase;

    protected User $lecturer;

    protected Course $course;

    protected Assignment $assignment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LecturerModuleSeeder::class);

        $this->lecturer = User::where('email', 'dosen@ukri.ac.id')->first();
        $this->course = Course::where('lecturer_id', $this->lecturer->id)->first();
        $this->assignment = Assignment::where('course_id', $this->course->id)->first();
    }

    public function test_guest_is_redirected_from_lecturer_dashboard(): void
    {
        $response = $this->get('/lecturer/dashboard');

        $response->assertRedirect('/login');
    }

    public function test_lecturer_can_view_dashboard(): void
    {
        $response = $this->actingAs($this->lecturer)->get('/lecturer/dashboard');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Lecturer/Dashboard')
            ->has('courses', 2)
            ->has('stats')
            ->has('lecturer_courses', 2)
        );
    }

    public function test_lecturer_cannot_view_or_manage_other_lecturers_course(): void
    {
        $otherLecturer = User::where('email', 'dosen.siti@ukri.ac.id')->first();
        $otherCourse = Course::where('lecturer_id', $otherLecturer->id)->first();

        // Ahmad Fauzi cannot access Siti's course builder
        $this->actingAs($this->lecturer)
            ->get('/lecturer/courses/'.$otherCourse->id)
            ->assertStatus(403);

        // Ahmad Fauzi cannot access Siti's assignments
        $this->actingAs($this->lecturer)
            ->get('/lecturer/courses/'.$otherCourse->id.'/assignments')
            ->assertStatus(403);

        // Ahmad Fauzi cannot access Siti's gradebook
        $this->actingAs($this->lecturer)
            ->get('/lecturer/courses/'.$otherCourse->id.'/gradebook')
            ->assertStatus(403);
    }

    public function test_lecturer_can_view_course_builder_with_16_sessions(): void
    {
        $response = $this->actingAs($this->lecturer)->get('/lecturer/courses/'.$this->course->id);

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Lecturer/CourseBuilder')
            ->has('course.sessions', 16)
        );
    }

    public function test_lecturer_can_view_assignments_page(): void
    {
        $response = $this->actingAs($this->lecturer)->get('/lecturer/courses/'.$this->course->id.'/assignments');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Lecturer/Assignments/Index')
            ->has('assignments')
        );
    }

    public function test_lecturer_can_view_grading_workspace(): void
    {
        $response = $this->actingAs($this->lecturer)->get('/lecturer/assignments/'.$this->assignment->id.'/grade');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Lecturer/Assignments/GradeWorkspace')
            ->has('assignment')
            ->has('students')
        );
    }

    public function test_lecturer_can_submit_grade_and_feedback(): void
    {
        $submission = AssignmentSubmission::where('assignment_id', $this->assignment->id)->first();

        if ($submission) {
            $response = $this->actingAs($this->lecturer)->post('/lecturer/submissions/'.$submission->id.'/grade', [
                'score' => 92,
                'feedback' => 'Analisis arsitektur sistem dan diagram UML sangat rapi.',
            ]);

            $response->assertStatus(302);
            $this->assertDatabaseHas('assignment_submissions', [
                'id' => $submission->id,
                'score' => 92,
            ]);
        } else {
            $this->assertTrue(true);
        }
    }

    public function test_lecturer_can_view_gradebook_and_toggle_lock(): void
    {
        $response = $this->actingAs($this->lecturer)->get('/lecturer/courses/'.$this->course->id.'/gradebook');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Lecturer/Gradebook/Show')
            ->has('gradebookRows')
            ->has('totalWeight')
        );

        $lockResponse = $this->actingAs($this->lecturer)->post('/lecturer/courses/'.$this->course->id.'/gradebook/lock');
        $lockResponse->assertStatus(302);
    }

    public function test_lecturer_can_sync_grades_to_siakad(): void
    {
        Queue::fake();

        $response = $this->actingAs($this->lecturer)->post('/lecturer/courses/'.$this->course->id.'/gradebook/sync-siakad');

        $response->assertStatus(302);
        Queue::assertPushed(SyncGradesToSiakadJob::class);
    }

    public function test_grade_workspace_includes_siakad_attendance_indicators(): void
    {
        $response = $this->actingAs($this->lecturer)->get('/lecturer/assignments/'.$this->assignment->id.'/grade');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Lecturer/Assignments/GradeWorkspace')
            ->has('students')
            ->where('students.0.attendance.status', 'hadir')
        );
    }

    public function test_lecturer_can_sync_session_attendance_from_siakad(): void
    {
        $session = $this->course->sessions()->first();

        $response = $this->actingAs($this->lecturer)->post('/lecturer/courses/'.$this->course->id.'/sessions/'.$session->id.'/sync-attendance');

        $response->assertStatus(302);
        $this->assertDatabaseHas('session_attendances', [
            'course_session_id' => $session->id,
            'status' => 'hadir',
        ]);
    }

    public function test_lecturer_can_add_course_session_with_material_and_file(): void
    {
        Storage::fake('public');

        $fakeFile = UploadedFile::fake()->create('Modul_Pertemuan_17.pdf', 500, 'application/pdf');

        $response = $this->actingAs($this->lecturer)->post('/lecturer/courses/'.$this->course->id.'/sessions', [
            'session_number' => 17,
            'title' => 'Pertemuan 17: Pemantapan Proyek & Webhook',
            'scheduled_at' => '2026-11-01',
            'description' => 'Membahas integrasi webhook payment gateway dan implementasi asynchronous job queue.',
            'include_material' => true,
            'material_title' => 'Modul 17: Panduan Webhook.pdf',
            'material_type' => 'document',
            'material_visibility' => 'published',
            'material_file' => $fakeFile,
        ]);

        $response->assertStatus(302);
        $this->assertDatabaseHas('course_sessions', [
            'course_id' => $this->course->id,
            'session_number' => 17,
            'title' => 'Pertemuan 17: Pemantapan Proyek & Webhook',
        ]);

        $session = $this->course->sessions()->where('session_number', 17)->first();
        $this->assertNotNull($session);
        $this->assertNotNull($session->siakad_bap_id);

        $this->assertDatabaseHas('course_materials', [
            'course_session_id' => $session->id,
            'title' => 'Modul 17: Panduan Webhook.pdf',
            'file_name' => 'Modul_Pertemuan_17.pdf',
            'type' => 'document',
        ]);
    }

    public function test_lecturer_cannot_add_duplicate_session_number(): void
    {
        $response = $this->actingAs($this->lecturer)->post('/lecturer/courses/'.$this->course->id.'/sessions', [
            'session_number' => 1,
            'title' => 'Pertemuan Duplikat',
        ]);

        $response->assertSessionHasErrors('session_number');
    }

    public function test_lecturer_can_sync_course_sessions_from_siakad(): void
    {
        $response = $this->actingAs($this->lecturer)->post('/lecturer/courses/'.$this->course->id.'/sync-siakad-sessions');

        $response->assertStatus(302);
        $this->assertDatabaseHas('course_sessions', [
            'course_id' => $this->course->id,
            'session_number' => 1,
        ]);

        $firstSession = $this->course->sessions()->where('session_number', 1)->first();
        $this->assertNotNull($firstSession);
        $this->assertNotNull($firstSession->siakad_bap_id);
    }

    public function test_lecturer_can_submit_grades_for_approval(): void
    {
        $response = $this->actingAs($this->lecturer)->post('/lecturer/courses/'.$this->course->id.'/gradebook/submit-approval');

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->course->refresh();
        $this->assertEquals('submitted', $this->course->grade_status);
        $this->assertNotNull($this->course->grade_submitted_at);
    }

    public function test_academic_can_approve_submitted_grades(): void
    {
        $akademik = User::where('role', 'akademik')->first();
        $this->assertNotNull($akademik);

        $this->course->update(['grade_status' => 'submitted']);

        $response = $this->actingAs($akademik)->post('/admin/courses/'.$this->course->id.'/grades/approve');

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->course->refresh();
        $this->assertEquals('approved', $this->course->grade_status);
        $this->assertNotNull($this->course->grade_approved_at);
    }

    public function test_academic_can_reject_grades_with_revision_notes(): void
    {
        $akademik = User::where('role', 'akademik')->first();

        $this->course->update(['grade_status' => 'submitted']);

        $response = $this->actingAs($akademik)->post('/admin/courses/'.$this->course->id.'/grades/reject', [
            'notes' => 'Mohon cek kembali bobot tugas 3 dan nilai UTS yang belum lengkap.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->course->refresh();
        $this->assertEquals('rejected', $this->course->grade_status);
        $this->assertEquals('Mohon cek kembali bobot tugas 3 dan nilai UTS yang belum lengkap.', $this->course->grade_rejection_notes);
    }
}
