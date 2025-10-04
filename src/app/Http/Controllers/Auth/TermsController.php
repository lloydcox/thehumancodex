<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

/**
 * Handles the Terms and Conditions agreement step in the user setup process.
 */
class TermsController extends Controller
{
    /**
     * Display the terms and conditions form.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function showTermsForm(): View
    {
        return view('auth.terms', ['user' => Auth::user()]);
    }

    /**
     * Display the form shown when a user declines the terms.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function showDeclineForm(): View
    {
        return view('auth.decline', ['user' => Auth::user()]);
    }

    /**
     * Mark the user's terms as accepted and proceed to the next step.
     *
     * This method activates the user's account and redirects them to the
     * cookie consent step, passing along the verification token.
     *
     * @param string $token The user's email verification token.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function accept(string $token): RedirectResponse
    {
        $user = Auth::user();
        $user->active = 1;
        $user->save();

        return redirect('/register/cookies/' . $token);
    }

    /**
     * Handle the user declining the terms.
     *
     * This method deletes the user's account and redirects them away.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function decline(): RedirectResponse
    {
        $user = Auth::user();

        if ($user) {
            $user->delete();
        }

        // Redirect to the home page after deleting the user.
        return redirect('/');
    }
}
