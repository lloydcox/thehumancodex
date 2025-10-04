<?php

namespace App\Http\Controllers;

use App\ViewPost;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Handles the display of the user's personal map.
 *
 * This controller gathers all of a user's posts, groups them by location,
 * filters out posts that have already been marked as viewed, and then
 * passes this structured data to the personal map view.
 */
class PersonalMapController extends Controller
{
    /**
     * Show the personal map for the authenticated user.
     *
     * Fetches the user's posts, groups them by location, and filters out
     * any posts that the user has already viewed. The resulting data,
     * structured by location with associated posts, is then passed to the
     * 'personal-map' view as a JSON string.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function index(): View
    {
        $user = Auth::user();

        $ownPostLocations = DB::table('posts')
            ->select('location', DB::raw('count(*) as total'))
            ->where('user_id', $user->id)
            ->groupBy('location')
            ->get();

        $userPosts = $user->posts()->with('postCategory', 'comments.user', 'kudos.user', 'user')->get();

        $viewedPostIds = ViewPost::where('user_id', $user->id)->pluck('post_id')->all();

        $result = [];

        foreach ($ownPostLocations as $location) {
            $unviewedPosts = $userPosts->where('location', $location->location)
                ->whereNotIn('id', $viewedPostIds)
                ->values();

            if ($unviewedPosts->isNotEmpty()) {
                $firstPost = $unviewedPosts->first();
                $location->lat = $firstPost->lat;
                $location->lng = $firstPost->lng;
                $location->total = $unviewedPosts->count();

                $result[] = [
                    'location' => $location,
                    'posts' => $unviewedPosts
                ];
            }
        }

        return view('user.profile.personal-map', [
            'data' => json_encode($result)
        ]);
    }
}
