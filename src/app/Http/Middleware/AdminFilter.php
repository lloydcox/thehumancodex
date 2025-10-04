<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Ensures that the user accessing a route is an administrator.
 */
class AdminFilter
{
    /**
     * Handle an incoming request.
     *
     * Checks if the authenticated user has the 'ADMIN' user type.
     * If the user is not authenticated or is not an admin, they are
     * redirected to the admin login page.
     *
     * @param  \Illuminate\Http\Request  $request The incoming HTTP request.
     * @param  \Closure  $next The next middleware in the pipeline.
     * @return \Illuminate\Http\RedirectResponse|mixed
     */
    public function handle(Request $request, Closure $next): mixed
    {
        $loggedInUser = Auth::user();
        if (!$loggedInUser || $loggedInUser->type !== config('constance.user_types.ADMIN')) {
            return redirect('admin/login');
        }
        return $next($request);
    }
}
