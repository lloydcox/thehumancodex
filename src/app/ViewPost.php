<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Represents a record of a user viewing a post.
 *
 * This model is used to track which posts have been viewed by which users.
 *
 * @property int $id
 * @property int $user_id The ID of the user who viewed the post.
 * @property int $post_id The ID of the post that was viewed.
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class ViewPost extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'user_id', 'post_id'
    ];

    /**
     * Get all posts viewed by a specific user.
     *
     * @param int $userId The ID of the user.
     * @return \Illuminate\Database\Eloquent\Collection|static[] A collection of ViewPost models.
     */
    public static function getViewedPosts(int $userId)
    {
        return ViewPost::where('user_id', $userId)->get();
    }
}
