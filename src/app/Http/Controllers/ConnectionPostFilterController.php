<?php

namespace App\Http\Controllers;

use App\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Handles filtering of posts based on user connections.
 *
 * This controller provides functionality to retrieve posts and location data
 * belonging to a specified list of users (connections).
 */
class ConnectionPostFilterController extends Controller
{
    /**
     * Filter posts and locations based on a list of user IDs.
     *
     * Retrieves all posts and a count of posts per location for each user ID
     * provided in the 'usernames' request parameter.
     *
     * @param \Illuminate\Http\Request $request The incoming request, expected to contain a 'usernames' parameter as a comma-separated string of user IDs.
     * @return \Illuminate\Http\JsonResponse A JSON response containing the filtered posts, location data, and the original list of usernames.
     */
    public function filterPostsByConnections(Request $request): JsonResponse
    {
        if ($request->has('usernames')) {
            $userIds = explode(',', $request->input('usernames'));
        } else {
            $userIds = [];
        }
        $posts = [];
        $locations = [];

        if (count($userIds) !== 0) {
            foreach ($userIds as $key => $userId) {
                $location = DB::table('posts')->select('location', DB::raw('count(*) as total'))->where('user_id', $userId)->groupBy('location')->get();
                $locations[] = $location;

                $query = Post::with('comments.user', 'kudos.user', 'user')
                    ->where('user_id', '=', $userId)
                    ->orderBy('date', 'desc');

                $postsOfThisUser = $query
                    ->get(['id', 'content', 'title', 'location', 'date', 'user_id', 'image', 'lat', 'lng']);

                $postsOfThisUser = $postsOfThisUser->sortByDesc('date')->values();
                foreach ($postsOfThisUser as $key => $postOfThisUser) {
                    $posts[] = $postOfThisUser;
                }
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => '',
            'data' => $posts,
            'location' => $locations,
            'usernames' => $userIds
        ]);
    }
}
