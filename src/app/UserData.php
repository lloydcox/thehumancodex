<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Represents a piece of user-specific data.
 *
 * This model is used to store arbitrary key-value data associated with a user,
 * allowing for flexible extension of user profiles.
 *
 * @property int $id
 * @property int $user_id The ID of the user this data belongs to.
 * @property string $code The key or code for the data point (e.g., 'avatar', 'description').
 * @property string $value The value of the data point.
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class UserData extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'user_id', 'code', 'value'
    ];
}
