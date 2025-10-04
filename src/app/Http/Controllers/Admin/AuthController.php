<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Contracts\View\View;

/**
 * Handles authentication for the admin panel.
 *
 * This controller manages the login and logout functionality specifically
 * for users with administrative privileges.
 */
class AuthController extends Controller
{
    /**
     * Display the admin login page or redirect if already logged in.
     *
     * If an authenticated admin user is already present, they are redirected
     * to the admin dashboard. Otherwise, the login view is displayed.
     *
     * @return \Illuminate\Contracts\View\View|\Illuminate\Http\RedirectResponse
     */
    public function show(): View|RedirectResponse
    {
        return Auth::check() && (Auth::user()->type === config('constance.user_types.ADMIN'))
            ? redirect('admin/post-categories')
            : view('admin.pages.login');
    }

    /**
     * Handle an authentication attempt for the admin panel.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function authenticate(): RedirectResponse
    {
        $credentials = request(['email', 'password']);

        if (Auth::attempt($credentials)) {
            $user = Auth::user();
            if ($user->type === config('constance.user_types.ADMIN')) {
                return redirect()->intended('admin/post-categories');
            } else {
                Auth::logout(); // Log out non-admin users immediately.
                return redirect()->back()->with('error', 'You do not have administrative privileges.');
            }
        } else {
            return redirect()->back()->with('error', 'Invalid credentials!');
        }
    }

    /**
     * Log the admin user out of the application.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function logout(): RedirectResponse
    {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();
        return redirect('/admin/login');
    }
}
