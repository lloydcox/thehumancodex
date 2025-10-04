<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\PasswordReset;
use App\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Handles the "forgot password" functionality.
 *
 * This controller manages the process of sending a temporary password
 * to a user who has forgotten their original password.
 */
class ForgotPasswordController extends Controller
{
    /**
     * The URI to redirect users to after a password reset request.
     *
     * @var string
     */
    protected $redirectTo = '/passwords/email/info';

    /**
     * Create a new controller instance.
     *
     * The 'guest' middleware is applied to prevent authenticated users
     * from accessing these routes.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest');
    }

    /**
     * Display the form to request a password reset link.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function showLinkRequestForm(): View
    {
        return view('auth.passwords.email');
    }

    /**
     * Send a temporary password to the given user.
     *
     * This method validates the email, generates a random temporary password,
     * emails it to the user, updates the user's password in the database,
     * and returns a JSON response indicating success.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function sendResetLinkEmail(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:users,email',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first('email')], 422);
        }

        $user = User::where('email', $request->email)->first();
        $temporaryPassword = Str::random(18);

        Mail::to($user)->send(new PasswordReset($temporaryPassword));

        $user->password = Hash::make($temporaryPassword);
        $user->save();

        return response()->json(['redirect' => $this->redirectTo], 200);
    }

    /**
     * Display a page informing the user to check their email.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function showResetInfo(): View
    {
        return view('auth.passwords.info');
    }
}
