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
        Schema::table('course_sessions', function (Blueprint $table) {
            $table->string('attendance_token', 10)->nullable()->after('is_uas');
            $table->timestamp('attendance_open_until')->nullable()->after('attendance_token');
            $table->boolean('is_attendance_open')->default(false)->after('attendance_open_until');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('course_sessions', function (Blueprint $table) {
            $table->dropColumn(['attendance_token', 'attendance_open_until', 'is_attendance_open']);
        });
    }
};
