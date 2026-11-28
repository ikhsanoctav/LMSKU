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
        Schema::table('users', function (Blueprint $table) {
            $table->string('nidn')->nullable()->after('nip');
            $table->string('phone')->nullable()->after('email');
            $table->string('faculty')->default('Fakultas Sains dan Terapan')->after('role');
            $table->string('department')->default('Teknik Informatika')->after('faculty');
            $table->string('academic_title')->nullable()->default('Lektor Kepala')->after('department');
            $table->string('gender')->nullable()->default('Laki-laki')->after('academic_title');
            $table->string('birth_place')->nullable()->default('Bandung')->after('gender');
            $table->date('birth_date')->nullable()->after('birth_place');
            $table->text('address')->nullable()->after('birth_date');
            $table->text('bio')->nullable()->after('address');
            $table->string('siakad_status')->default('Terverifikasi Aktif (SSO)')->after('bio');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'nidn',
                'phone',
                'faculty',
                'department',
                'academic_title',
                'gender',
                'birth_place',
                'birth_date',
                'address',
                'bio',
                'siakad_status',
            ]);
        });
    }
};
