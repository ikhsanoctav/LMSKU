<?php

namespace App\Http\Controllers;

use App\Models\NotificationRead;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(public NotificationService $notificationService) {}

    /**
     * Tandai satu notifikasi sebagai sudah dibaca untuk akun saat ini.
     */
    public function markAsRead(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'string', 'max:120'],
        ]);

        NotificationRead::firstOrCreate(
            [
                'user_id' => $request->user()->id,
                'notification_key' => $validated['id'],
            ],
            [
                'read_at' => now(),
            ]
        );

        if ($request->expectsJson()) {
            return response()->json(['status' => 'ok']);
        }

        return back();
    }

    /**
     * Tandai seluruh notifikasi aktif milik akun saat ini sebagai sudah dibaca.
     */
    public function markAllAsRead(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'ids' => ['nullable', 'array', 'max:50'],
            'ids.*' => ['string', 'max:120'],
        ]);

        $keys = ! empty($validated['ids'])
            ? collect($validated['ids'])
            : collect($this->notificationService->forUser($user)['items'])->pluck('id');

        if ($keys->isNotEmpty()) {
            $existingKeys = NotificationRead::where('user_id', $user->id)
                ->whereIn('notification_key', $keys)
                ->pluck('notification_key');

            $now = now();
            $rows = $keys->diff($existingKeys)
                ->unique()
                ->map(fn (string $key): array => [
                    'user_id' => $user->id,
                    'notification_key' => $key,
                    'read_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])
                ->values()
                ->all();

            if (! empty($rows)) {
                NotificationRead::insert($rows);
            }
        }

        if ($request->expectsJson()) {
            return response()->json(['status' => 'ok']);
        }

        return back();
    }
}
