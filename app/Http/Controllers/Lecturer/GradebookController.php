<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Jobs\SyncGradesToSiakadJob;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GradebookController extends Controller
{
    /**
     * Tampilkan Buku Nilai dengan kalkulasi otomatis dan status sinkronisasi SIAKAD.
     */
    public function show(Request $request, Course $course): Response
    {
        abort_unless($request->user()->canManageCourse($course), 403, 'Anda tidak memiliki hak akses untuk mengelola mata kuliah ini.');

        $course->load([
            'lecturer',
            'students',
            'assignments.submissions',
            'syncLogs.user',
        ]);

        $assignments = $course->assignments;
        $totalWeight = $assignments->sum('weight_percentage');

        // Kalkulasi rekapitulasi nilai tiap mahasiswa
        $gradebookRows = $course->students->map(function ($student) use ($assignments, $totalWeight) {
            $studentAssignments = [];
            $totalWeightedScore = 0;

            foreach ($assignments as $asg) {
                $sub = $asg->submissions->firstWhere('student_id', $student->id);
                $score = $sub && $sub->score !== null ? (float) $sub->score : null;
                $weight = (float) $asg->weight_percentage;

                if ($score !== null) {
                    $totalWeightedScore += ($score * ($weight / 100));
                }

                $studentAssignments[] = [
                    'assignment_id' => $asg->id,
                    'title' => $asg->title,
                    'weight' => $weight,
                    'score' => $score,
                    'has_submitted' => $sub !== null,
                    'status' => $sub ? $sub->status : 'missing',
                ];
            }

            // Normalisasi nilai akhir (0-100)
            $finalScore = $totalWeight > 0 ? round(($totalWeightedScore / ($totalWeight / 100)), 2) : 0;

            // Penentuan Predikat / Grade Huruf
            if ($finalScore >= 85) {
                $letterGrade = 'A';
                $gradePoint = 4.0;
            } elseif ($finalScore >= 80) {
                $letterGrade = 'A-';
                $gradePoint = 3.7;
            } elseif ($finalScore >= 75) {
                $letterGrade = 'B+';
                $gradePoint = 3.3;
            } elseif ($finalScore >= 70) {
                $letterGrade = 'B';
                $gradePoint = 3.0;
            } elseif ($finalScore >= 65) {
                $letterGrade = 'B-';
                $gradePoint = 2.7;
            } elseif ($finalScore >= 60) {
                $letterGrade = 'C+';
                $gradePoint = 2.3;
            } elseif ($finalScore >= 55) {
                $letterGrade = 'C';
                $gradePoint = 2.0;
            } elseif ($finalScore >= 40) {
                $letterGrade = 'D';
                $gradePoint = 1.0;
            } else {
                $letterGrade = 'E';
                $gradePoint = 0.0;
            }

            return [
                'student_id' => $student->id,
                'npm' => $student->npm ?? '-',
                'name' => $student->name,
                'email' => $student->email,
                'assignments' => $studentAssignments,
                'final_score' => $finalScore,
                'letter_grade' => $letterGrade,
                'grade_point' => $gradePoint,
            ];
        });

        return Inertia::render('Lecturer/Gradebook/Show', [
            'course' => $course,
            'assignments' => $assignments,
            'gradebookRows' => $gradebookRows,
            'totalWeight' => $totalWeight,
            'syncLogs' => $course->syncLogs,
        ]);
    }

    /**
     * Ajukan Rekapitulasi Nilai Akhir ke Bagian Akademik (BAAK) untuk Diverifikasi.
     */
    public function submitForApproval(Request $request, Course $course): RedirectResponse
    {
        abort_unless($request->user()->canManageCourse($course), 403, 'Anda tidak memiliki hak akses untuk mengelola mata kuliah ini.');

        if ($course->grade_status === 'synced') {
            return back()->with('error', 'Nilai yang telah disinkronkan ke SIAKAD tidak dapat diajukan ulang tanpa izin BAAK.');
        }

        $course->update([
            'grade_status' => 'submitted',
            'grade_submitted_at' => now(),
            'grade_rejection_notes' => null,
        ]);

        return back()->with('success', 'Rekapitulasi nilai akhir berhasil diajukan ke Bagian Akademik (BAAK) untuk diverifikasi dan disetujui.');
    }

    /**
     * Kunci / Buka Kunci Nilai (Read-Only sebelum dikirim ke SIAKAD).
     */
    public function toggleLock(Request $request, Course $course): RedirectResponse
    {
        abort_unless($request->user()->canManageCourse($course), 403, 'Anda tidak memiliki hak akses untuk mengelola mata kuliah ini.');

        if ($course->grade_status === 'synced') {
            return back()->with('error', 'Nilai yang telah disinkronkan ke SIAKAD tidak dapat diubah tanpa izin BAAK.');
        }

        $newStatus = ($course->grade_status === 'locked') ? 'draft' : 'locked';
        $course->update(['grade_status' => $newStatus]);

        $message = ($newStatus === 'locked')
            ? 'Buku nilai berhasil dikunci (Status Read-Only) dan siap disinkronisasi ke SIAKAD.'
            : 'Buku nilai dibuka kembali ke status Draf.';

        return back()->with('success', $message);
    }

    /**
     * Kirim Rekap Nilai ke SIAKAD Sekali Klik.
     */
    public function syncToSiakad(Request $request, Course $course): RedirectResponse
    {
        abort_unless($request->user()->canManageCourse($course), 403, 'Anda tidak memiliki hak akses untuk mengelola mata kuliah ini.');

        // Jalankan background job sinkronisasi nilai ke SIAKAD
        SyncGradesToSiakadJob::dispatchSync($course->id, $request->user()->id);

        return back()->with('success', 'Rekapitulasi nilai berhasil disinkronisasi ke SIAKAD dengan nomor referensi unik.');
    }
}
