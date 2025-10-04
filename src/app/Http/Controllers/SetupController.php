<?php

namespace App\Http\Controllers;

use App\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Handles the multi-step user setup and onboarding process.
 *
 * This controller guides new users through various setup stages, such as
 * finding contacts, creating their first post (moment), and searching for other users.
 */
class SetupController extends Controller
{
    /**
     * Display the initial setup page.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function index(): View
    {
        return view('user.setup.index');
    }

    /**
     * Display the contacts setup page.
     *
     * Fetches a list of nearby users and generates a sharing link for the
     * authenticated user to invite others.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Contracts\View\View
     */
    public function contacts(Request $request): View
    {
        $user = $request->user();
        $usersNearby = User::take(10)->get();
        $sharingLink = url("/register?connect_with={$user->id}");

        return view('user.setup.contacts', compact('user', 'usersNearby', 'sharingLink'));
    }

    /**
     * Display the page for creating the first "moment" (post).
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Contracts\View\View
     */
    public function moment(Request $request): View
    {
        $user = $request->user();
        return view('user.setup.moment', compact('user'));
    }

    /**
     * Display the contact search page within the setup process.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Contracts\View\View
     */
    public function contactsSearch(Request $request): View
    {
        $user = $request->user();
        return view('user.setup.search', compact('user'));
    }

    /**
     * Display a list of contact search results.
     *
     * Note: This method currently fetches a random set of users and
     * randomly nullifies their IDs, likely for placeholder or testing purposes.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function contactsResults(): View
    {
        $users = User::take(30)->get();
        $results = collect();

        foreach ($users as $user) {
            if (rand(0, 1)) {
                // This logic seems intended for placeholder/testing purposes.
                $user->id = null;
            }
            $results->push($user);
        }

        return view('user.setup.results', compact('results'));
    }
}
