<?php

namespace App\Http\Controllers;

use App\Social;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Manages the social media links for a user.
 *
 * This is a resource controller, but currently only implements the update
 * functionality to create or update a user's social media profile links.
 */
class SocialController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return void
     */
    public function index()
    {
        // Not implemented.
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return void
     */
    public function create()
    {
        // Not implemented.
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @return void
     */
    public function store(Request $request)
    {
        // Not implemented.
    }

    /**
     * Display the specified resource.
     *
     * @param \App\Social $social
     * @return void
     */
    public function show(Social $social)
    {
        // Not implemented.
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param \App\Social $social
     * @return void
     */
    public function edit(Social $social)
    {
        // Not implemented.
    }

    /**
     * Update the authenticated user's social media links in storage.
     *
     * This method uses `updateOrCreate` to either create a new social record
     * for the user or update their existing one with the data from the request.
     *
     * @param \Illuminate\Http\Request $request The incoming request containing the social media URLs.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request): RedirectResponse
    {
        $user_id = Auth::id();
        $socialData = $request->only([
            'user-twitter', 'user-facebook', 'user-google+',
            'user-linkedin', 'user-instagram', 'user-youtube'
        ]);

        Social::updateOrCreate(
            ['user_id' => $user_id],
            [
                'twitter' => $socialData['user-twitter'] ?? null,
                'facebook' => $socialData['user-facebook'] ?? null,
                'google' => $socialData['user-google+'] ?? null,
                'linkedin' => $socialData['user-linkedin'] ?? null,
                'instagram' => $socialData['user-instagram'] ?? null,
                'youtube' => $socialData['user-youtube'] ?? null,
            ]
        );

        return redirect("/settings/")->with('status', 'Socials updated!');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param \App\Social $social
     * @return void
     */
    public function destroy(Social $social)
    {
        // Not implemented.
    }
}
