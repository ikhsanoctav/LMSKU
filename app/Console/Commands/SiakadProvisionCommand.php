<?php

namespace App\Console\Commands;

use App\Services\SiakadSyncService;
use Illuminate\Console\Command;

class SiakadProvisionCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'siakad:provision {--year=2025/2026 : Tahun Akademik} {--semester=Genap : Semester Ganjil/Genap}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Otomatis tarik dan sinkronkan data master kelas aktif dan daftar mahasiswa KRS dari SIAKAD UKRI ke LMS';

    /**
     * Execute the console command.
     */
    public function handle(SiakadSyncService $syncService): int
    {
        $year = (string) $this->option('year');
        $semester = (string) $this->option('semester');

        $this->info("Menghubungi API Gateway SIAKAD UKRI [T.A {$year} - {$semester}]...");

        $result = $syncService->provisionCoursesAndRostersFromSiakad($year, $semester);

        $this->table(
            ['Metrik Sinkronisasi', 'Jumlah'],
            [
                ['Mata Kuliah / Kelas Aktif', $result['synced_courses_count']],
                ['Dosen Pengampu', $result['synced_lecturers_count']],
                ['Mahasiswa Terdaftar', $result['synced_students_count']],
                ['Enrollment Aktif (KRS Disetujui)', $result['active_enrollments_count']],
                ['Enrollment Dropped (Batal Tambah)', $result['dropped_enrollments_count']],
                ['Waktu Eksekusi', $result['synced_at']],
            ]
        );

        $this->info('✓ Sinkronisasi data master SIAKAD berhasil diselesaikan tanpa duplikasi.');

        return Command::SUCCESS;
    }
}
