<?php

namespace App\Http\Controllers;

use App\Charts\MomentsByCategory;
use App\Comments;
use App\Connection;
use App\Post;
use App\PostCategory;
use App\Services\Google\GoogleGeocodeService;
use App\Social;
use App\User;
use App\UserCategoryInput;
use App\UserData;
use App\ViewPost;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image;

/**
 * Handles the core user feed, profile, and post-related functionalities.
 *
 * This controller is responsible for displaying user timelines, profiles, activity feeds,
 * and maps. It also manages the creation, updating, and deletion of posts,
 * and provides numerous API endpoints to support these features dynamically.
 */
class FeedController extends Controller
{
    /**
     * FeedController constructor.
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Display the main timeline page for the authenticated user.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function timeline(): View
    {
        $this->getBasicData();
        $data = $this->data;
        $user = Auth::user();
        $data['user'] = $user;
        $data['user_data'] = $user->data_list;
        $data['user_socials'] = Social::where('user_id', $user->id)->first();
        return view('timeline', $data);
    }

    /**
     * API endpoint to get the timeline for a specific user.
     *
     * @param \App\User $user The user whose timeline is being requested.
     * @param \Illuminate\Http\Request $request The incoming request, may contain filters.
     * @return \Illuminate\Http\JsonResponse
     */
    public function apiTimeline(User $user, Request $request): JsonResponse
    {
        $location = DB::table('posts')->select('location', DB::raw('count(*) as total'))->where('user_id', $user->id)->groupBy('location')->get();
        $query = Post::with('comments.user', 'kudos.user', 'user')
            ->where('user_id', '=', $user->id)
            ->orderBy('date', 'desc');

        $query = $this->timelineScope($query, $request);

        $posts = $query
            ->get(['id', 'content', 'title', 'location', 'date', 'user_id', 'image', 'lat', 'lng', 'youtube_url'])
            ->sortByDesc('date')
            ->values();

        $selectedCategory = null;
        if ($request->has('specially_requested_category')) {
            $posts = Post::where('post_category_id', $request->specially_requested_category)
                ->where('user_id', $user->id)
                ->with('comments.user', 'kudos.user', 'user', 'postCategory')
                ->get();
            $selectedCategory = PostCategory::find($request->specially_requested_category);
        }

        return response()->json([
            'status' => 'success',
            'message' => '',
            'data' => $posts,
            'location' => $location,
            'selectedCategory' => $selectedCategory
        ]);
    }

    /**
     * Display the authenticated user's profile page.
     *
     * Gathers all necessary data for the profile, including user details,
     * posts, comments, categories, and data for a "Moments by Category" chart.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function profile(): View
    {
        $this->getBasicData();
        $data = $this->data;
        $user = Auth::user();
        $posts = $user->posts()->orderBy('updated_at', 'DESC')->get();

        $data['user'] = $user;
        $data['user_socials'] = Social::where('user_id', $user->id)->first();
        $data['user_data'] = $user->data_list;
        $data['posts'] = $posts;

        foreach ($posts as $post) {
            $data['comments'][$post->id] = $post->comments()->with('user')->get();
        }

        // Prepare data for the chart
        $allCategories = PostCategory::all();
        $chartLabels = $allCategories->pluck('title');
        $chartValues = $allCategories->map(function ($category) use ($posts) {
            return $posts->where('post_category_id', $category->id)->count();
        });
        $borderColors = $allCategories->pluck('color_code');
        $categoryData = $allCategories->map(function ($category) {
            $category->input = UserCategoryInput::where('user_id', Auth::id())
                ->where('post_category_id', $category->id)->value('input');
            return $category;
        });

        $momentsByCategory = new MomentsByCategory();
        $momentsByCategory->minimalist(true)->height(250)->labels($chartLabels);
        $momentsByCategory->dataset('Moments By Category', 'doughnut', $chartValues)
            ->color($borderColors)->backgroundcolor($borderColors);

        $data['chart'] = $momentsByCategory;
        $data['categoryInputs'] = $categoryData;
        $data['categoryColors'] = $borderColors;
        $data['chartImage'] = $user->avatar;

        return view('user.profile.index', $data);
    }

    /**
     * Create a new post (moment).
     *
     * Validates input, uses a geocoding service to find coordinates for a location,
     * stores the post and an optional image, and creates a notification.
     *
     * @param \Illuminate\Http\Request $request
     * @param \App\Services\Google\GoogleGeocodeService $geocodeService
     * @return \Illuminate\Http\JsonResponse
     */
    public function post(Request $request, GoogleGeocodeService $geocodeService): JsonResponse
    {
        $user_id = Auth::id();
        $image = $request->get('image');
        $image_path = null;

        try {
            $coords = $geocodeService->find($request->get('location'));
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => "We could not find location '{$request->get('location')}' on the map. Be more precise.",
            ], 422);
        }

        try {
            if ($image) {
                $image_path = $this->storePostImage($image);
            }

            $post = Post::create([
                'user_id' => $user_id,
                'title' => $request->get('title'),
                'youtube_url' => $request->get('youtube_url'),
                'content' => $request->get('content'),
                'location' => $coords['location'],
                'date' => Carbon::createFromFormat('Y-m-d', $request->get('date')),
                'lat' => $coords['lat'],
                'lng' => $coords['lng'],
                'post_category_id' => $request->get('category'),
                'image' => $image_path ? "/storage/{$image_path}" : null
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Make sure you fill all required fields!',
                'data' => $e->getMessage()
            ], 422);
        }
        $this->createNotification(Auth::user(), $post, $user_id, 'add', $post->id);

        $post->load('user');
        $post->date = $post->date->format('Y-m-d H:i:s');

        return response()->json([
            'status' => 'success',
            'message' => 'Moment was added to your timeline!',
            'data' => $post
        ], 201);
    }

    /**
     * Update an existing post.
     *
     * @param \App\Post $post The post to update.
     * @param \Illuminate\Http\Request $request
     * @param \App\Services\Google\GoogleGeocodeService $geocodeService
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Post $post, Request $request, GoogleGeocodeService $geocodeService): JsonResponse
    {
        if ($request->user()->id !== $post->user_id) {
            return response()->json(['status' => 'error', 'message' => "You are not allowed to do this."], 403);
        }
        $image = $request->get('image');
        $image_path = null;
        $oldImagePath = $post->image;

        try {
            $coords = $geocodeService->find($request->get('location'));
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => "We can not find location '{$request->get('location')}' on the map. Be more precise."], 422);
        }

        try {
            if ($image && !str_contains($image, '/storage/')) {
                $image_path = $this->storePostImage($image);
            }

            $post->fill([
                'title' => $request->get('title'),
                'youtube_url' => $request->get('youtube_url'),
                'content' => $request->get('content'),
                'location' => $coords['location'],
                'date' => Carbon::createFromFormat('Y-m-d', $request->get('date')),
                'lat' => $coords['lat'],
                'lng' => $coords['lng'],
                'image' => $image_path ? "/storage/{$image_path}" : $oldImagePath,
                'post_category_id' => $request->get('category')
            ]);
            $post->save();

        } catch (\Illuminate\Database\QueryException $e) {
            return response()->json(['status' => 'error', 'message' => 'Make sure you fill required fields!', 'data' => $e->getMessage()], 422);
        }

        if ($image_path && $oldImagePath) {
            Storage::disk('public')->delete(str_replace('/storage/', '', $oldImagePath));
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Moment was updated!',
            'data' => Post::with(['user', 'comments.user'])->find($post->id)
        ], 200);
    }

    /**
     * Store a new post image.
     *
     * @param string $image The base64 encoded image string.
     * @return string The path to the stored image.
     */
    private function storePostImage(string $image): string
    {
        $user_id = Auth::id();
        $fileName = time() . ".png";
        $image_path = "images/posts/{$user_id}/{$fileName}";

        $file = Image::make($image);
        $file->resize(null, 1200, function ($constraint) {
            $constraint->aspectRatio();
            $constraint->upsize();
        });

        Storage::disk('public')->put($image_path, (string)$file->encode());
        return $image_path;
    }

    /**
     * Remove a post.
     *
     * @param \App\Post $post The post to be removed.
     * @return \Illuminate\Http\JsonResponse
     */
    public function remove(Post $post): JsonResponse
    {
        if (Auth::id() === $post->user_id) {
            $post->delete();
        } else {
            return response()->json(['status' => 'error', 'message' => 'You are not authorized to delete this post.'], 403);
        }
        return response()->json(['status' => 'success', 'message' => 'Moment was removed!', 'data' => $post], 200);
    }

    /**
     * API endpoint for the main user feed.
     *
     * Gathers posts from the user and their connections, sorts them by date,
     * filters out viewed posts, and returns the result as JSON.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function apiFeed(Request $request): JsonResponse
    {
        $user = $request->user();
        $location = DB::table('posts')->select('location', DB::raw('count(*) as total'))->where('user_id', '!=', $user->id)->groupBy('location')->get();

        // Fetch posts from connections
        $postsIds = Connection::allConnectedTo($user)->pluck('posts')->flatten()->pluck('id');
        $query = Post::whereIn('id', $postsIds)->with('postCategory', 'comments.user', 'kudos.user', 'user');
        $contactPosts = $this->timelineScope($query, $request)->get();

        // Fetch user's own posts
        $query = $user->posts()->with('postCategory', 'comments.user', 'kudos.user', 'user');
        $userPosts = $this->timelineScope($query, $request)->get();

        // Merge, sort, and filter
        $posts = $userPosts->merge($contactPosts)->sortByDesc('date');
        $viewedPostIds = ViewPost::where('user_id', $user->id)->pluck('post_id');
        $posts = $posts->whereNotIn('id', $viewedPostIds)->values();

        if ($request->has('limit')) {
            $posts = $posts->take($request->get('limit'));
        }

        $posts->each(function ($post) {
            $post->isOwn = $post->user_id === Auth::id();
        });

        return response()->json([
            'status' => 'success',
            'message' => '',
            'data' => $posts,
            'location' => $location,
            'selectedCategory' => null // This logic seems to be overridden below in the original code, simplifying
        ]);
    }

    /**
     * Display the map for the user's profile.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Contracts\View\View
     */
    public function profileMap(Request $request): View
    {
        return view('user.profile.map', ['user' => $request->user()]);
    }

    /**
     * Apply common timeline query scopes.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query The query builder instance.
     * @param \Illuminate\Http\Request $request The incoming request.
     * @return \Illuminate\Database\Eloquent\Builder
     */
    private function timelineScope(Builder $query, Request $request): Builder
    {
        if ($request->has(['ne', 'sw'])) {
            $ne = explode(',', $request->get('ne'));
            $sw = explode(',', $request->get('sw'));
            $query->whereBetween('lat', [$sw[0], $ne[0]])->whereBetween('lng', [$sw[1], $ne[1]]);
        }
        if ($request->has('limit')) {
            $query->take($request->get('limit'));
        }
        return $query;
    }

    /**
     * Mark a single post as viewed.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function markAsViewed(): JsonResponse
    {
        try {
            ViewPost::create([
                'post_id' => request('id'),
                'user_id' => Auth::id()
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            return response()->json(['status' => 'error', 'message' => 'Post not marked as viewed!', 'data' => $e->getMessage()], 422);
        }
        return response()->json(['status' => 'success', 'message' => 'Post marked as viewed!', 'data' => ['viewed' => true]], 200);
    }

    /**
     * Mark all posts by a specific user as viewed.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function markAllAsViewed(): JsonResponse
    {
        $user_id = Auth::id();
        $userToMark = User::where('username', request('name'))->first();
        if (!$userToMark) {
            return response()->json(['status' => 'error', 'message' => 'Incorrect user name!'], 422);
        }

        try {
            $viewedPostIds = ViewPost::where('user_id', $user_id)->pluck('post_id');
            $user_posts = Post::where('user_id', $userToMark->id)->whereNotIn('id', $viewedPostIds)->get();

            $newViews = $user_posts->map(function ($post) use ($user_id) {
                return ['post_id' => $post->id, 'user_id' => $user_id, 'created_at' => now(), 'updated_at' => now()];
            });

            if ($newViews->isNotEmpty()) {
                ViewPost::insert($newViews->toArray());
            }
        } catch (\Illuminate\Database\QueryException $e) {
            return response()->json(['status' => 'error', 'message' => 'All posts were not marked as viewed!', 'data' => $e->getMessage()], 422);
        }
        return response()->json(['status' => 'success', 'message' => 'All posts are marked as viewed!', 'data' => $user_posts], 200);
    }
}
