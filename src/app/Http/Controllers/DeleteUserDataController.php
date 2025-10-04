<?php

namespace App\Http\Controllers;

use App\Connection;
use App\Notification;
use App\Post;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

/**
 * Handles the process of user account deletion.
 *
 * This controller provides methods for users to permanently delete their
 * account and all associated data, in compliance with GDPR's "right to be forgotten".
 */
class DeleteUserDataController extends Controller
{
    /**
     * Display the initial account deletion page.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function show(): View
    {
        return view('user.gdpr.delete_account');
    }

    /**
     * Display the final confirmation page for account deletion.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function showConfirmation(): View
    {
        return view('user.gdpr.delete_account_confirmation');
    }

    /**
     * Permanently delete the authenticated user's account and all their data.
     *
     * This method first validates the user's password. If the password is correct,
     * it proceeds to delete all data associated with the user, including comments,
     * kudos, connections, notifications, posts, and personal data, before finally
     * deleting the user record itself.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function delete(): RedirectResponse
    {
        $validator = Validator::make(request()->all(), [
            'password' => 'required|string|max:250',
        ]);

        $user = Auth::user();
        $inputPassword = request('password');
        $isMatched = Hash::check($inputPassword, $user->password);

        if ($validator->fails() || !$isMatched) {
            $validator->getMessageBag()->add('password', 'Password you entered is wrong!');
        } else {
            // Delete all user-related data
            $user->comments()->delete();
            $user->kudos()->delete();
            $user->connections()->delete();
            $user->data()->delete();
            $user->categoryInputs()->delete();
            $user->notifications()->delete();

            // Delete connections where the user is the connected user
            Connection::where('connected_user_id', $user->id)->delete();

            // Delete notifications where the user is the notifying user
            Notification::where('notifyUser_id', $user->id)->delete();

            // Delete kudos and comments on the user's posts
            $posts = $user->posts()->get();
            foreach ($posts as $post) {
                $post->kudos()->delete();
                $post->comments()->delete();
            }

            $user->posts()->delete();
            $user->delete();

            // On successful deletion, redirect to the home page or a confirmation page
            // For this implementation, it redirects back with errors if failed.
            // A successful deletion would log the user out and redirect.
            // Let's assume a successful deletion should redirect to the landing page.
            Auth::logout();
            return redirect('/')->with('message', 'Your account has been successfully deleted.');
        }

        return redirect()->back()->withErrors($validator);
    }
}
