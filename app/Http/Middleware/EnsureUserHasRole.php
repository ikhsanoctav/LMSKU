<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        // Support 'admin' alias for 'superadmin'
        $normalizedRoles = $roles;
        if (in_array('superadmin', $roles, true) && ! in_array('admin', $roles, true)) {
            $normalizedRoles[] = 'admin';
        }

        if (! in_array($user->role, $normalizedRoles, true)) {
            abort(403, 'Anda tidak memiliki hak akses (Role) untuk membuka halaman ini.');
        }

        return $next($request);
    }
}
