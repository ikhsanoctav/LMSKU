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
            $table->string('siakad_bap_id')->nullable()->after('is_uas');
            $table->timestamp('siakad_synced_at')->nullable()->after('siakad_bap_id');
            $table->string('sync_source')->default('lms')->after('siakad_synced_at'); // 'lms' or 'siakad'
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('course_sessions', function (Blueprint $table) {
            $table->dropColumn(['siakad_bap_id', 'siakad_synced_at', 'sync_source']);
        });
    }
};
