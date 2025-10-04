<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Represents a category for a post.
 *
 * This model is used to categorize posts, allowing for better organization and filtering.
 *
 * @property int $id
 * @property string $title The title of the category.
 * @property string|null $description A description of the category.
 * @property string|null $color_code A color code associated with the category.
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class PostCategory extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'title',
        'description',
        'color_code'
    ];

    /**
     * Get the posts associated with this category.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function posts(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany('App\Post');
    }
}
