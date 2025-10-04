<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Represents a notification for a user.
 *
 * This model stores information about various activities, such as new posts,
 * comments, kudos, and connection requests, to notify the relevant users.
 * It uses polymorphic relationships to associate notifications with different
 * types of causers and targets.
 *
 * @property int $id
 * @property int $user_id The ID of the user who receives the notification.
 * @property int|null $notifyUser_id (Legacy or specific use case) An additional user ID field.
 * @property int|null $post_id The ID of the post related to the notification.
 * @property int $causer_id The ID of the model that caused the notification.
 * @property string $causer_type The class name of the model that caused the notification.
 * @property int $target_id The ID of the model that is the target of the notification.
 * @property string $target_type The class name of the model that is the target of the notification.
 * @property string $action The action performed (e.g., 'add').
 * @property bool $is_request_accepted Flag for accepted requests.
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Model|\Eloquent $causer The model that caused the notification.
 * @property-read \Illuminate\Database\Eloquent\Model|\Eloquent $target The target of the notification.
 * @property-read string $content The generated notification message.
 */
class Notification extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'user_id', 'notifyUser_id', 'post_id', 'causer_id', 'causer_type', 'target_id', 'target_type', 'action',
        'is_request_accepted'
    ];

    /**
     * Get the model that caused the notification.
     *
     * @return \Illuminate\Database\Eloquent\Relations\MorphTo
     */
    public function causer(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Get the target of the notification.
     *
     * @return \Illuminate\Database\Eloquent\Relations\MorphTo
     */
    public function target(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Get the formatted, human-readable content of the notification.
     *
     * This accessor generates an HTML string describing the notification's
     * purpose based on the causer, target, and action.
     *
     * @return string The notification content as an HTML string.
     */
    public function getContentAttribute(): string
    {

        /**
         * activity notification of post
         */


        if ($this->causer_type == 'App\User') {
            if ($this->target_type == 'App\Post') {
                switch ($this->action) {
                    case 'add':
                        return "has added a new <a href='" . url("codex/{$this->causer->username}#{$this->target->unique_slug}") . "'>post</a> to his timeline!";
                        break;
                }
            }

            /**
             * activity notification of comments
             */


            if ($this->target_type == 'App\Comments') {
                switch ($this->action) {
                    case 'add':
                        $url = "/?view_notification_post=".$this->post_id;
                        return "has added a new comment to your <a href='{$url}'>post</a>!";
                        break;
                }
            }

            /**
             * activity notification of kudos
             */



            if ($this->target_type == 'App\Kudos') {
                switch ($this->action) {
                    case 'add':
                        $url = "/?view_notification_post=".$this->post_id;
                        return "has  Kudo to your <a href='{$url}'>post</a>!";
                        break;
                }
            }

            if ($this->target_type == 'App\Connection') {
                switch ($this->action) {
                    case 'add':
                        return "has accepted your friend request!";
                        break;
                }
            }
        }

        return '';
    }
}
