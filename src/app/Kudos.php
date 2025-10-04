<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Represents a "kudo" or "like" given by a user to a post.
 *
 * This model links a user to a post they have given kudos to, serving as a
 * record of their appreciation.
 *
 * @property int $id
 * @property int $user_id The ID of the user who gave the kudo.
 * @property int $post_id The ID of the post that received the kudo.
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\User $user The user who gave the kudo.
 * @property-read \App\Post $post The post that received the kudo.
 */
class Kudos extends Model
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
     * Get the user who gave the kudo.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo('App\User');
    }

    /**
     * Get the post that received the kudo.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function post(): BelongsTo
    {
        return $this->belongsTo('App\Post');
    }
}
