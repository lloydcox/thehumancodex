<?php

namespace App\Http\Controllers;

use App\Charts\MomentsByCategory;
use App\Connection;
use App\Post;
use App\PostCategory;
use App\Social;
use App\User;
use App\UserData;
use App\UserCategoryInput;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * Handles various user-centric actions and profile management.
 *
 * This controller is responsible for displaying user profiles (both self and others),
 * handling settings updates, managing user connections (requests, accepts, declines),
 * and providing API endpoints for user search and email validation.
 */
class UserController extends Controller
{
    /**
     * UserController constructor.
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Display the profile of a specific user.
     *
     * Gathers all necessary data for the profile view, including user details,
     * posts, comments, social links, connection status, and data for a
     * "Moments by Category" chart.
     *
     * @param string $username The username of the user whose profile is being viewed.
     * @return \Illuminate\Contracts\View\View
     */
    public function user(string $username): View
    {
        $user = User::where('username', $username)->firstOrFail();
        $this->getBasicData();
        $data = $this->data;

        $data['user'] = $user;
        $data['user_data'] = $user->data_list;
        $data['user_socials'] = Social::where('user_id', $user->id)->first();
        $data['connection'] = Connection::connectionWith($user);
        $data['posts'] = $user->posts()->with('comments.user')->get();

        // Prepare data for the chart
        $allCategories = PostCategory::all();
        $chartLabels = $allCategories->pluck('title');
        $chartValues = $allCategories->map(function ($category) use ($data) {
            return $data['posts']->where('post_category_id', $category->id)->count();
        });
        $borderColors = $allCategories->pluck('color_code');
        $categoryData = $allCategories->map(function ($category) {
            $category->input = UserCategoryInput::where('user_id', Auth::id())
                ->where('post_category_id', $category->id)->value('input');
            return $category;
        });

        $momentsByCategory = new MomentsByCategory();
        $momentsByCategory->minimalist(true)->labels($chartLabels);
        $momentsByCategory->dataset('Moments By Category', 'doughnut', $chartValues)
            ->color($borderColors)->backgroundcolor($borderColors);

        $data['chart'] = $momentsByCategory;
        $data['categoryInputs'] = $categoryData;
        $data['categoryColors'] = $borderColors;
        $data['chartImage'] = $user->avatar;

        return view('user.profile.index', $data);
    }

    /**
     * Update user profile information.
     *
     * Handles updating both base user fields (like name, email, password) and
     * additional user data (like profile picture, bio) stored in the UserData model.
     *
     * @param \Illuminate\Http\Request $request The request containing the updated user data.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function save(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $input = $request->all();
        $baseData = [];

        // Update standard user fields
        if (!empty($input['first-name'])) $baseData['first_name'] = $input['first-name'];
        if (!empty($input['last-name'])) $baseData['last_name'] = $input['last-name'];
        if (!empty($input['location'])) $baseData['location'] = $input['location'];
        if (!empty($input['gender'])) $baseData['gender'] = $input['gender'];
        if (!empty($input['age'])) $baseData['age'] = $input['age'];
        if (!empty($input['email'])) $baseData['email'] = $input['email'];
        if (!empty($input['username'])) $baseData['username'] = $input['username'];

        // Handle password change
        if (!empty($input['password-new'])) {
            if (Hash::check($input['password'], $user->password)) {
                $baseData['password'] = Hash::make($input['password-new']);
            } else {
                return redirect("/settings/")->with('error', 'The current password you entered is incorrect.');
            }
        }

        $user->update($baseData);

        // Update additional user data
        if ($request->hasFile('profile-picture-update')) {
            $file = $request->file('profile-picture-update');
            $fileName = $user->username . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('images/user', $fileName, 'public');
            UserData::updateOrCreate(
                ['user_id' => $user->id, 'code' => 'image'],
                ['value' => "/storage/{$path}"]
            );
        }
        if (!empty($input['user_message'])) {
             UserData::updateOrCreate(
                ['user_id' => $user->id, 'code' => 'user_bio'],
                ['value' => $input['user_message']]
            );
        }
        if (!empty($input['location-origin'])) {
             UserData::updateOrCreate(
                ['user_id' => $user->id, 'code' => 'place_of_birth'],
                ['value' => $input['location-origin']]
            );
        }

        return redirect("/settings/")->with('status', 'Profile updated!');
    }

    /**
     * Send a connection request to a user.
     *
     * @param string $username The username of the user to connect with.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function connect(string $username): RedirectResponse
    {
        $user = Auth::user();
        $targetUser = User::where('username', $username)->firstOrFail();

        if (Connection::isConnected($targetUser)) {
            return redirect()->back()->with('error', 'You are already connected with this user.');
        }

        Connection::addConnectionBetween($user, $targetUser);

        // The notification should be created for the $targetUser
        $this->createNotification($user, $targetUser, $user->id, 'add', null);

        return redirect()->back()->with('success', 'Connection request sent.');
    }

    /**
     * Accept a pending connection request.
     *
     * @param int $connectionId The ID of the connection request to accept.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function acceptConnection(int $connectionId): RedirectResponse
    {
        $connection = Connection::where('id', $connectionId)
            ->where('connected_user_id', Auth::id())
            ->where('accepted', 0)
            ->firstOrFail();

        $connection->accepted = 1;
        $connection->save();

        // Notify the user who sent the request
        $this->createNotification(Auth::user(), $connection, $connection->user_id, 'add', null);

        return redirect()->back()->with('success', 'Request accepted');
    }

    /**
     * Decline a pending connection request.
     *
     * @param int $connectionId The ID of the connection request to decline.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function declineConnection(int $connectionId): RedirectResponse
    {
        $connection = Connection::where('id', $connectionId)
            ->where('connected_user_id', Auth::id())
            ->where('accepted', 0)
            ->firstOrFail();

        $connection->delete();

        return redirect()->back()->with('success', 'Request declined');
    }

    /**
     * Disconnect from a user.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function disconnect(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $targetUsername = $request->get('users');
        $targetUser = User::where('username', $targetUsername)->firstOrFail();

        Connection::removeConnectionsBetween($user, $targetUser);

        return redirect()->back()->with('success', "Disconnected from user {$targetUsername}");
    }

    /**
     * Display a map of a specific user's posts.
     *
     * @param string $username
     * @return \Illuminate\Contracts\View\View
     */
    public function userMap(string $username): View
    {
        $user = User::where('username', $username)->firstOrFail();
        return view('user.profile.map', compact('user'));
    }

    /**
     * Display a horizontal timeline of a specific user's posts.
     *
     * @param string $username
     * @return \Illuminate\Contracts\View\View
     */
    public function userTimeline(string $username): View
    {
        $user = User::where('username', $username)->firstOrFail();
        return view('user.profile.horizontal-timeline', compact('user'));
    }

    /**
     * Report a user.
     *
     * @param string $username The username of the user to report.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function report(string $username): RedirectResponse
    {
        $user = User::where('username', $username)->first();
        if ($user) {
            $user->increment('reported');
            return redirect()->back()->with('status', 'User reported!');
        }
        return redirect()->back()->with('error', 'User not found.');
    }

    /**
     * API endpoint for user search.
     *
     * @param string $input The search term.
     * @return \Illuminate\Http\JsonResponse
     */
    public function apiSearch(string $input): JsonResponse
    {
        if (strlen($input) < 3) {
            return response()->json([]);
        }

        $users = User::where('first_name', 'LIKE', '%' . $input . '%')
            ->orWhere('last_name', 'LIKE', '%' . $input . '%')
            ->get()->keyBy('id');

        return response()->json($users);
    }

    /**
     * API endpoint to check if an email is already taken.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function checkEmail(Request $request): JsonResponse
    {
        $isTaken = User::where('email', $request->get('email'))->exists();
        return response()->json(['taken' => $isTaken ? 'true' : 'false']);
    }
}
