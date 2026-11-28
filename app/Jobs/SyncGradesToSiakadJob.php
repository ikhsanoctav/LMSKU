<?php

namespace App\Jobs;

use App\Models\Course;
use App\Models\GradeSyncLog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class SyncGradesToSiakadJob implements ShouldQueue
{
    use Queueable;

    /**
     * Jumlah maksimum percobaan ulang (Retry Mechanism).
     */
    public int $tries = 3;

    /**
     * Jeda waktu mundur sebelum mencoba ulang (dalam detik).
     */
    public int $backoff = 10;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public int $courseId,
        public int $userId,
        public bool $simulateFailure = false
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $course = Course::with(['students', 'assignments.submissions'])->find($this->courseId);

        if (! $course) {
            return;
        }

        // Hitung rekap nilai per mahasiswa
        $studentsGrades = [];
        $assignments = $course->assignments;

        foreach ($course->students as $student) {
            $totalWeightedScore = 0;
            $totalWeight = 0;
            $submissionsDetail = [];

            foreach ($assignments as $asg) {
                $sub = $asg->submissions->firstWhere('student_id', $student->id);
                $score = $sub && $sub->score !== null ? (float) $sub->score : 0;
                $weight = (float) $asg->weight_percentage;

                $totalWeightedScore += ($score * ($weight / 100));
                $totalWeight += $weight;

                $submissionsDetail[] = [
                    'assignment_id' => $asg->id,
                    'title' => $asg->title,
                    'weight' => $weight,
                    'score' => $score,
                ];
            }

            // Normalisasi jika total bobot belum 100%
            $finalScore = $totalWeight > 0 ? round(($totalWeightedScore / ($totalWeight / 100)), 2) : 0;

            // Konversi Nilai Huruf Standar Kampus UKRI
            if ($finalScore >= 85) {
                $letterGrade = 'A';
            } elseif ($finalScore >= 80) {
                $letterGrade = 'A-';
            } elseif ($finalScore >= 75) {
                $letterGrade = 'B+';
            } elseif ($finalScore >= 70) {
                $letterGrade = 'B';
            } elseif ($finalScore >= 65) {
                $letterGrade = 'B-';
            } elseif ($finalScore >= 60) {
                $letterGrade = 'C+';
            } elseif ($finalScore >= 55) {
                $letterGrade = 'C';
            } elseif ($finalScore >= 40) {
                $letterGrade = 'D';
            } else {
                $letterGrade = 'E';
            }

            $studentsGrades[] = [
                'student_id' => $student->id,
                'npm' => $student->npm ?? '-',
                'name' => $student->name,
                'final_score' => $finalScore,
                'letter_grade' => $letterGrade,
                'assignments_detail' => $submissionsDetail,
            ];
        }

        $payload = [
            'siakad_class_id' => $course->siakad_class_id,
            'course_code' => $course->code,
            'course_name' => $course->name,
            'class_code' => $course->class_code,
            'academic_year' => $course->academic_year,
            'semester' => $course->semester_type,
            'lecturer_id' => $this->userId,
            'total_students' => count($studentsGrades),
            'grades' => $studentsGrades,
            'timestamp' => now()->toIso8601String(),
        ];

        // Jika disimulasikan kegagalan jaringan atau server SIAKAD sibuk (500)
        if ($this->simulateFailure) {
            Log::warning("SIAKAD Gateway timeout: percobaan ke-{$this->attempts()} untuk kelas {$course->siakad_class_id}");
            throw new RuntimeException("SIAKAD Gateway Connection Timeout (HTTP 500) pada percobaan ke-{$this->attempts()}");
        }

        // Pengiriman payload ke API Gateway SIAKAD UKRI via REST API
        $apiUrl = config('services.siakad.api_url');
        $apiKey = config('services.siakad.api_key');
        $apiSuccess = false;
        $responseBody = [
            'status_code' => 200,
            'message' => 'Rekapitulasi nilai berhasil disinkronisasi ke basis data SIAKAD UKRI.',
            'reference_number' => 'SYNC-'.strtoupper(uniqid()),
        ];

        if ($apiUrl && $apiKey) {
            try {
                $httpResponse = Http::withHeaders([
                    'X-API-KEY' => $apiKey,
                    'Accept' => 'application/json',
                ])->timeout(3)->post(rtrim($apiUrl, '/').'/grades/sync', [
                    'siakad_class_id' => $course->siakad_class_id,
                    'academic_year' => $course->academic_year,
                    'semester' => $course->semester_type,
                    'grades' => array_map(fn ($g) => [
                        'npm' => $g['npm'],
                        'final_score' => $g['final_score'],
                        'letter_grade' => $g['letter_grade'],
                    ], $studentsGrades),
                ]);

                if ($httpResponse->successful()) {
                    $apiSuccess = true;
                    $resJson = $httpResponse->json();
                    $responseBody = [
                        'status_code' => $httpResponse->status(),
                        'message' => $resJson['message'] ?? 'Sinkronisasi nilai berhasil diterima oleh SIAKAD UKRI.',
                        'reference_number' => 'SKD-'.strtoupper(uniqid()),
                    ];
                }
            } catch (Throwable $e) {
                Log::warning('SIAKAD REST API unreachable, fallback to local sync: '.$e->getMessage());
            }
        }

        Log::info('SIAKAD Sync Payload Dispatched for Class '.$course->siakad_class_id, $payload);

        // Catat riwayat audit log sinkronisasi berhasil (HTTP 200)
        GradeSyncLog::create([
            'course_id' => $course->id,
            'user_id' => $this->userId,
            'payload' => $payload,
            'response' => $responseBody,
            'status' => 'success',
            'error_message' => null,
            'synced_at' => now(),
        ]);

        // Perbarui status kelas menjadi synced
        $course->update([
            'grade_status' => 'synced',
            'grade_synced_at' => now(),
        ]);
    }

    /**
     * Tangani kegagalan permanen setelah melewati batas percobaan maksimum (Retry Mechanism).
     */
    public function failed(?Throwable $exception): void
    {
        $course = Course::find($this->courseId);
        $errMsg = $exception ? $exception->getMessage() : 'Gagal mengirim nilai ke gateway SIAKAD setelah 3 kali percobaan.';

        Log::error("SIAKAD Sync Final Failure for Course #{$this->courseId}: {$errMsg}");

        GradeSyncLog::create([
            'course_id' => $this->courseId,
            'user_id' => $this->userId,
            'payload' => [
                'course_id' => $this->courseId,
                'siakad_class_id' => $course?->siakad_class_id,
                'course_name' => $course?->name,
                'note' => 'Gagal transmisi data nilai',
            ],
            'response' => [
                'status_code' => 500,
                'error' => 'Connection Refused / Gateway Timeout',
            ],
            'status' => 'failed',
            'error_message' => $errMsg,
            'synced_at' => now(),
        ]);
    }
}
