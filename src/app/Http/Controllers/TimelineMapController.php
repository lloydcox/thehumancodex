<?php

namespace App\Http\Controllers;

use App\Connection;
use App\ConnectionCategory;
use App\Post;
use App\User;
use App\ViewPost;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

/**
 * Handles the generation of data for the timeline map.
 *
 * This controller is responsible for fetching posts belonging to the user and their
 * connections, grouping them by location, and providing the data to the map view.
 */
class TimelineMapController extends Controller
{
    /**
     * Display the main timeline map.
     *
     * Gathers posts from the authenticated user and their connections, groups them
     * by location, filters out posts that have already been viewed, and passes the
     * structured data to the main map view.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function index(): View
    {
        $user = Auth::user();
        $connectionIds = Connection::allConnectedTo($user)->pluck('id');
        $allUserIds = $connectionIds->push($user->id);

        $posts = Post::whereIn('user_id', $allUserIds)
            ->with('postCategory', 'comments.user', 'kudos.user', 'user')
            ->get();

        $viewedPostIds = ViewPost::where('user_id', $user->id)->pluck('post_id');

        $unviewedPosts = $posts->whereNotIn('id', $viewedPostIds);

        $result = $this->groupPostsByLocation($unviewedPosts);

        $connections = $user->connections()->with('user', 'groups.categories')->get();
        $connectionCategories = ConnectionCategory::all();

        return view('user.map', [
            'data' => json_encode($result),
            'connections' => $connections,
            'connectionCategories' => $connectionCategories
        ]);
    }

    /**
     * Get and format map data for a specific connected user's posts.
     *
     * @param int $connectionId The ID of the user whose posts are to be fetched.
     * @return \Illuminate\Http\JsonResponse
     */
    public function getConnectionPosts(int $connectionId): JsonResponse
    {
        $user = User::findOrFail($connectionId);
        $posts = $user->posts()->with('postCategory', 'comments.user', 'kudos.user', 'user')->get();
        
        // Note: Filters out posts viewed by the TARGET user, not the AUTH user.
        // This might be a bug, but documenting existing behavior.
        $viewedPostIds = ViewPost::where('user_id', $user->id)->pluck('post_id');
        $unviewedPosts = $posts->whereNotIn('id', $viewedPostIds);

        $result = $this->groupPostsByLocation($unviewedPosts);

        return response()->json([
            'status' => 'success',
            'message' => '',
            'data' => $result
        ]);
    }

    /**
     * Helper function to group a collection of posts by location.
     *
     * @param \Illuminate\Support\Collection $posts The collection of posts to group.
     * @return array The posts grouped by location.
     */
    private function groupPostsByLocation(\Illuminate\Support\Collection $posts): array
    {
        $result = [];
        $postsByLocation = $posts->groupBy('location');

        foreach ($postsByLocation as $locationName => $locationPosts) {
            if ($locationPosts->isNotEmpty()) {
                $firstPost = $locationPosts->first();
                $locationData = (object)[
                    'location' => $locationName,
                    'total' => $locationPosts->count(),
                    'lat' => $firstPost->lat,
                    'lng' => $firstPost->lng,
                ];

                $result[] = [
                    'location' => $locationData,
                    'posts' => $locationPosts->values()
                ];
            }
        }
        return $result;
    }
}
