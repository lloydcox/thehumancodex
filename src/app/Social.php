<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Represents the social media links for a user.
 *
 * This model stores URLs to a user's various social media profiles.
 *
 * @property int $id
 * @property int $user_id The ID of the user these social links belong to.
 * @property string|null $twitter The URL of the user's Twitter profile.
 * @property string|null $facebook The URL of the user's Facebook profile.
 * @property string|null $google The URL of the user's Google profile.
 * @property string|null $linkedin The URL of the user's LinkedIn profile.
 * @property string|null $instagram The URL of the user's Instagram profile.
 * @property string|null $youtube The URL of the user's YouTube channel.
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class Social extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'user_id', 'twitter', 'facebook', 'google', 'linkedin','instagram', 'youtube'
    ];
}
