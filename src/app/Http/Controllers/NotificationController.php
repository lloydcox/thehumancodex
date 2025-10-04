<?php

namespace App\Http\Controllers;

use App\Connection;
use App\Notification;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

/**
 * Manages user notifications and activity feeds.
 *
 * This controller handles displaying notifications, marking them as read,
 * counting unread notifications, and deleting individual notifications.
 */
class NotificationController extends Controller
{
    /**
     * Display the user's activity page with unread notifications.
     *
     * This method can also handle marking a single notification or all
     * notifications as read based on the request parameters before
     * fetching and displaying the list of unread notifications.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function index(): View
    {
        // Mark a single notification as read if requested.
        if (request()->has('mark_as_read')) {
            Notification::where('id', request('mark_as_read'))->update(['status' => 'read']);
        }

        // Mark all of the user's unread notifications as read if requested.
        if (request()->has('mark_all_as_read') && request('mark_all_as_read') == true) {
            request()->user()
                ->notifications()
                ->where('status', 'unread')
                ->update(['status' => 'read']);
        }

        // Get all unread notifications for the currently logged-in user.
        $notifications = request()->user()
            ->notifications()
            ->where('status', 'unread')
            ->orderBy('created_at', 'desc')->get();

        return view('user.activity', compact('notifications'));
    }

    /**
     * Get the total count of unread notifications and pending connection requests.
     *
     * @return int The total count.
     */
    public function countOfNotification(): int
    {
        $activitiesCount = request()->user()
            ->notifications()
            ->where('status', 'unread')->count();

        $connectionRequestsCount = Connection::where('connected_user_id', Auth::id())
            ->where('accepted', 0)->count();

        return $activitiesCount + $connectionRequestsCount;
    }

    /**
     * Remove a specific notification from storage.
     *
     * Ensures that the user attempting to delete the notification is the
     * one who owns it.
     *
     * @param int $id The ID of the notification to delete.
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(int $id): JsonResponse
    {
        $deleted = false;
        $user_id = Auth::id();
        $notification = Notification::find($id);

        if ($notification && $notification->user_id == $user_id) {
            $deleted = $notification->delete();
        }

        return response()->json(['success' => (bool)$deleted]);
    }
}
