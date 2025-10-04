<?php

namespace App\Http\Controllers;

use App\Connection;
use App\Notification;
use App\Post;
use App\UserData;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Auth;

/**
 * Base controller for the application.
 *
 * This class provides common functionalities used across other controllers,
 * such as authorization, job dispatching, and request validation. It also
 * includes custom methods for handling notifications and basic user data.
 */
class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    /**
     * An array to hold shared data for views.
     *
     * @var array
     */
    protected $data;

    /**
     * Load notifications for the authenticated user.
     *
     * Fetches all notifications for the currently logged-in user and
     * stores them in the controller's data array.
     *
     * @return void
     */
    public function loadNotifications(): void
    {
        if (Auth::id()) {
            $this->data['notifications'] = Notification::where('user_id', '=', Auth::id())->get();
        }
    }

    /**
     * Create a notification for a specific action.
     *
     * This method determines who should be notified based on the action and its context.
     * For actions on a post, it notifies the post owner. If the action is the creation
     * of a new post, it also notifies all of the post owner's connections.
     *
     * @param \Illuminate\Database\Eloquent\Model $causer The model instance that triggered the event (e.g., User).
     * @param \Illuminate\Database\Eloquent\Model $target The model instance that is the subject of the event (e.g., Post, Comment).
     * @param int $userId The ID of the user who performed the action.
     * @param string $action A string representing the action (e.g., 'add').
     * @param int|null $post_id The ID of the post related to the notification.
     * @return void
     */
    public function createNotification(Model $causer, Model $target, int $userId, string $action, ?int $post_id): void
    {
        $user_id = Auth::id();

        if (isset($post_id) && $post_id !== null) {
            $postOwner = Post::find($post_id)->user;
            $user_id = $postOwner->id;

            // If a new post is created, notify all connections of the post owner.
            if (get_class($target) === 'App\Post') {
                $connections = Connection::allConnectedTo($postOwner);
                foreach ($connections as $connection) {
                    $this->saveNotification($connection->id, $causer, $target, $userId, $action, $post_id);
                }
            }
        }

        // Avoid sending a notification to the user who triggered the action.
        if ($user_id !== $userId) {
            $this->saveNotification($user_id, $causer, $target, $userId, $action, $post_id);
        }
    }

    /**
     * Save a notification record to the database.
     *
     * @param int $user_id The ID of the user to be notified.
     * @param \Illuminate\Database\Eloquent\Model $causer The model instance that triggered the event.
     * @param \Illuminate\Database\Eloquent\Model $target The model instance that is the subject of the event.
     * @param int $notifyUserId The ID of the user who performed the action.
     * @param string $action A string representing the action.
     * @param int|null $post_id The ID of the related post.
     * @return void
     */
    private function saveNotification(int $user_id, Model $causer, Model $target, int $notifyUserId, string $action, ?int $post_id): void
    {
        Notification::create([
            'user_id' => $user_id,
            'notifyUser_id' => $notifyUserId,
            'post_id' => $post_id,
            'causer_id' => $causer->id,
            'causer_type' => get_class($causer),
            'target_id' => $target->id,
            'target_type' => get_class($target),
            'action' => $action
        ]);
    }

    /**
     * Get basic data for the authenticated user.
     *
     * Fetches the user's profile image and loads their notifications.
     * This data is intended to be used in views.
     *
     * @return void
     */
    public function getBasicData(): void
    {
        $data = [];
        if (!Auth::id()) {
            $this->data = $data;
            return;
        }
        $auth_user = UserData::where('user_id', '=', Auth::id())->where('code', '=', 'image')->first();
        if ($auth_user) {
            $data['user_image'] = $auth_user->value;
        }
        $this->data = $data;
        $this->loadNotifications();
    }
}
