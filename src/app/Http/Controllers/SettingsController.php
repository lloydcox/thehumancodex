<?php

namespace App\Http\Controllers;

use App\PostCategory;
use App\UserCategoryInput;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

/**
 * Handles the display of various user settings pages.
 *
 * This controller provides methods to return the views for different sections
 * of the user settings, such as profile, account, notifications, and password.
 */
class SettingsController extends Controller
{
    /**
     * Display the main settings page.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function index(): View
    {
        return view('user.settings.index');
    }

    /**
     * Display the profile settings page.
     *
     * Fetches all post categories and merges them with any specific inputs
     * the authenticated user has provided for those categories.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function profile(): View
    {
        $postCategoryInputs = UserCategoryInput::where('user_id', Auth::id())->get();
        $postCategories = PostCategory::all();

        foreach ($postCategories as $postCategory) {
            $userInput = $postCategoryInputs->firstWhere('post_category_id', $postCategory->id);
            $postCategory->input = $userInput ? $userInput->input : null;
        }

        return view('user.settings.profile', [
            'postCategories' => $postCategories
        ]);
    }

    /**
     * Display the account settings page.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function account(): View
    {
        return view('user.settings.account');
    }

    /**
     * Display the notification settings page.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function notification(): View
    {
        return view('user.settings.notification');
    }

    /**
     * Display the email settings page.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function email(): View
    {
        return view('user.settings.email');
    }

    /**
     * Display the password settings page.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function password(): View
    {
        return view('user.settings.password');
    }
}
