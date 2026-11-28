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
        Schema::table('courses', function (Blueprint $table) {
            $table->timestamp('grade_submitted_at')->nullable()->after('grade_status');
            $table->timestamp('grade_approved_at')->nullable()->after('grade_submitted_at');
            $table->text('grade_rejection_notes')->nullable()->after('grade_synced_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn(['grade_submitted_at', 'grade_approved_at', 'grade_rejection_notes']);
        });
    }
};
