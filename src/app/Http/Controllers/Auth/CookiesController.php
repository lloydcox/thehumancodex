<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\User;
use App\UserCookieApproval;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Handles the cookie consent step during the user authentication/setup process.
 */
class CookiesController extends Controller
{
    /**
     * Display the cookie consent form.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function showCookiesForm(): View
    {
        return view('auth.cookies', ['user' => Auth::user()]);
    }

    /**
     * Process the user's acceptance of cookies.
     *
     * This method activates the user's account, records their cookie approval,
     * and then redirects them to the setup process.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function acceptCookies(Request $request): RedirectResponse
    {
        $user = Auth::user();

        // Activate the user account
        $user->active = 1;
        $user->save();

        // Record the cookie approval
        UserCookieApproval::updateOrCreate(
            ['user_id' => $user->id],
            [
                'client_ip' => $request->ip(),
                'status' => 'Agreed'
            ]
        );

        return redirect('/setup');
    }
}
