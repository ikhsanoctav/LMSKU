<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SyncGradesToSiakadJob;
use App\Models\GradeSyncLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SyncLogController extends Controller
{
    /**
     * Tampilkan tabel audit log sinkronisasi nilai ke SIAKAD (/admin/sync-logs).
     */
    public function index(Request $request): Response
    {
        $status = $request->query('status', 'all');
        $search = $request->query('search', '');

        $query = GradeSyncLog::with(['course', 'user'])->latest('synced_at');

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('course', function ($cq) use ($search) {
                    $cq->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhere('siakad_class_id', 'like', "%{$search}%");
                })->orWhereHas('user', function ($uq) use ($search) {
                    $uq->where('name', 'like', "%{$search}%")
                        ->orWhere('nip', 'like', "%{$search}%");
                });
            });
        }

        $logs = $query->paginate(20)->withQueryString();

        $formattedLogs = $logs->through(function ($log) {
            $payload = $log->payload ?: [];
            $response = $log->response ?: [];
            $statusCode = $response['status_code'] ?? ($log->status === 'success' ? 200 : 500);

            return [
                'id' => $log->id,
                'course_id' => $log->course_id,
                'course_code' => $log->course?->code ?? '-',
                'course_name' => $log->course?->name ?? 'Mata Kuliah',
                'class_code' => $log->course?->class_code ?? '-',
                'siakad_class_id' => $log->course?->siakad_class_id ?? ($payload['siakad_class_id'] ?? '-'),
                'academic_year' => $log->course?->academic_year ?? ($payload['academic_year'] ?? '2025/2026'),
                'semester' => $log->course?->semester_type ?? ($payload['semester'] ?? 'Genap'),
                'lecturer_name' => $log->user?->name ?? 'Dosen Pengampu',
                'lecturer_nip' => $log->user?->nip ?? '-',
                'total_students' => $payload['total_students'] ?? (isset($payload['grades']) ? count($payload['grades']) : 0),
                'status' => $log->status,
                'status_code' => $statusCode,
                'reference_number' => $response['reference_number'] ?? '-',
                'error_message' => $log->error_message,
                'payload' => $payload,
                'response' => $response,
                'synced_at' => $log->synced_at ? $log->synced_at->format('d M Y, H:i:s') : '-',
                'synced_at_human' => $log->synced_at ? $log->synced_at->diffForHumans() : '-',
            ];
        });

        // Ringkasan metrik log
        $stats = [
            'total' => GradeSyncLog::count(),
            'success' => GradeSyncLog::where('status', 'success')->count(),
            'failed' => GradeSyncLog::where('status', 'failed')->count(),
        ];

        return Inertia::render('Admin/SyncLogs/Index', [
            'logs' => $formattedLogs,
            'filters' => [
                'status' => $status,
                'search' => $search,
            ],
            'stats' => $stats,
        ]);
    }

    /**
     * Tombol Force Re-sync: Pemicu manual bagi admin jika terjadi kegagalan transmisi data.
     */
    public function forceResync(Request $request, GradeSyncLog $log): RedirectResponse
    {
        // Jalankan pengiriman ulang melalui Job Queue Worker
        SyncGradesToSiakadJob::dispatchSync($log->course_id, $request->user()->id);

        return back()->with('success', "Proses Force Re-sync untuk kelas {$log->course?->code} berhasil diproses dan dikirim ke SIAKAD.");
    }
}
