<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Represents a user's input for a specific post category.
 *
 * This model stores custom input from a user related to a post category,
 * allowing for user-specific data to be associated with categories.
 *
 * @property int $id
 * @property int $user_id The ID of the user providing the input.
 * @property int $post_category_id The ID of the post category this input is for.
 * @property string $input The user's input data.
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class UserCategoryInput extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'user_id',
        'post_category_id',
        'input'
    ];

}
