<?php

namespace App\Http\Middleware;

use App\Services\NotificationService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user,
            ],
            'lecturer_courses' => $user && method_exists($user, 'isLecturer') && $user->isLecturer()
                ? $user->teachingCourses()->select('id', 'code', 'name', 'class_code', 'credits')->orderBy('code')->get()
                : [],
            'student_courses' => $user && method_exists($user, 'isStudent') && $user->isStudent()
                ? $user->enrolledCourses()->wherePivot('status', 'active')->select('courses.id', 'courses.code', 'courses.name', 'courses.class_code', 'courses.credits')->orderBy('courses.code')->get()
                : [],
            'notifications' => fn () => $user
                ? app(NotificationService::class)->forUser($user)
                : [
                    'items' => [],
                    'unread_count' => 0,
                    'footer_text' => '',
                    'empty_text' => '',
                ],
        ];
    }
}
