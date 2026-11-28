<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Classes / Courses (Provisioned from SIAKAD)
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('code'); // e.g. IF-301
            $table->string('name'); // e.g. Pemrograman Berbasis Web
            $table->string('class_code'); // e.g. IF-22-A
            $table->unsignedTinyInteger('credits')->default(3); // SKS
            $table->string('academic_year')->default('2025/2026');
            $table->string('semester_type')->default('Genap');
            $table->string('faculty')->default('Fakultas Sains dan Terapan');
            $table->string('department')->default('Teknik Informatika');
            $table->string('schedule_day')->default('Senin');
            $table->string('schedule_time')->default('08:00 - 10:30 WIB');
            $table->string('room')->default('Lab Komputer 302');
            $table->foreignId('lecturer_id')->constrained('users')->onDelete('cascade');
            $table->string('siakad_class_id')->unique(); // ID unik dari SIAKAD
            $table->string('grade_status')->default('draft'); // draft, locked, synced
            $table->timestamp('grade_synced_at')->nullable();
            $table->timestamps();
        });

        // 2. Student KRS Enrollments (Synced from SIAKAD)
        Schema::create('course_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->onDelete('cascade');
            $table->foreignId('student_id')->constrained('users')->onDelete('cascade');
            $table->string('siakad_krs_id')->nullable();
            $table->string('status')->default('active'); // active, dropped
            $table->timestamps();

            $table->unique(['course_id', 'student_id']);
        });

        // 3. 16 Course Sessions (Struktur 16 Pertemuan Silabus Akademik)
        Schema::create('course_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->onDelete('cascade');
            $table->unsignedSmallInteger('session_number'); // 1 to 16
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('scheduled_at')->nullable();
            $table->boolean('is_uts')->default(false);
            $table->boolean('is_uas')->default(false);
            $table->timestamps();

            $table->unique(['course_id', 'session_number']);
        });

        // 4. Multi-Format Course Materials
        Schema::create('course_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_session_id')->constrained('course_sessions')->onDelete('cascade');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('type')->default('document'); // slide, document, video, link
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->unsignedBigInteger('file_size_bytes')->nullable();
            $table->string('file_ext')->nullable(); // pdf, docx, pptx
            $table->string('video_url')->nullable(); // YouTube, Vimeo, MP4
            $table->string('visibility')->default('published'); // draft, published, scheduled
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamps();
        });

        // 5. Course Assignments (Tugas & Evaluasi)
        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->onDelete('cascade');
            $table->foreignId('course_session_id')->nullable()->constrained('course_sessions')->onDelete('set null');
            $table->string('title');
            $table->text('description')->nullable();
            $table->dateTime('due_date');
            $table->dateTime('late_submission_deadline')->nullable();
            $table->string('allowed_file_types')->default('pdf,zip,docx');
            $table->unsignedSmallInteger('max_file_size_mb')->default(10);
            $table->decimal('weight_percentage', 5, 2)->default(20.00);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 6. Assignment Submissions (Ruang Koreksi & Inline PDF Viewer)
        Schema::create('assignment_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained('assignments')->onDelete('cascade');
            $table->foreignId('student_id')->constrained('users')->onDelete('cascade');
            $table->string('file_path');
            $table->string('file_name');
            $table->unsignedBigInteger('file_size_bytes')->default(0);
            $table->string('file_ext')->default('pdf');
            $table->dateTime('submitted_at');
            $table->string('status')->default('on_time'); // on_time, late, missing
            $table->decimal('score', 5, 2)->nullable(); // 0 to 100
            $table->text('feedback')->nullable(); // Catatan koreksi dosen
            $table->dateTime('graded_at')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            $table->unique(['assignment_id', 'student_id']);
        });

        // 7. SIAKAD Sync Logs (Riwayat Pengiriman Rekap Nilai ke SIAKAD)
        Schema::create('grade_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->json('payload');
            $table->json('response')->nullable();
            $table->string('status')->default('success'); // pending, success, failed
            $table->text('error_message')->nullable();
            $table->dateTime('synced_at');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('grade_sync_logs');
        Schema::dropIfExists('assignment_submissions');
        Schema::dropIfExists('assignments');
        Schema::dropIfExists('course_materials');
        Schema::dropIfExists('course_sessions');
        Schema::dropIfExists('course_enrollments');
        Schema::dropIfExists('courses');
    }
};
