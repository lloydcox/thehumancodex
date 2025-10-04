<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Represents a post created by a user.
 *
 * This model contains the main content of a user's post, including text,
 * images, and other metadata. It has relationships with users, comments,
 * kudos, and categories.
 *
 * @property int $id
 * @property int $user_id The ID of the user who created the post.
 * @property string $content The main content of the post.
 * @property string $title The title of the post.
 * @property string|null $youtube_url A URL to a YouTube video.
 * @property string|null $location The location associated with the post.
 * @property \Illuminate\Support\Carbon|null $date The date of the post.
 * @property float|null $lng The longitude of the location.
 * @property float|null $lat The latitude of the location.
 * @property string|null $image The path to an associated image.
 * @property int|null $post_category_id The ID of the post's category.
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read string $unique_slug A unique, URL-friendly slug for the post.
 * @property-read string $short A shortened version of the post content.
 * @property-read string|null $url The URL to view the post on the user's profile.
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Comments[] $comments The comments on the post.
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Kudos[] $kudos The kudos received by the post.
 * @property-read \App\User $user The user who created the post.
 * @property-read \App\PostCategory|null $postCategory The category of the post.
 */
class Post extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'user_id', 'content', 'title', 'youtube_url', 'location', 'date', 'lng', 'lat', 'image', 'post_category_id'
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = ['short', 'url', 'unique_slug'];

    /**
     * Get the unique, URL-friendly slug for the post.
     *
     * @return string
     */
    public function getUniqueSlugAttribute(): string
    {
        return str_slug($this->title, '-') . '-' . $this->id;
    }

    /**
     * Get a shortened version of the post content.
     *
     * @return string
     */
    public function getShortAttribute(): string
    {
        return str_limit($this->content, 120);
    }

    /**
     * Get the URL to view the post on the user's profile.
     *
     * @return string|null
     */
    public function getUrlAttribute(): ?string
    {
        if($this->id) {
            return url('profile') . "#{$this->unique_slug}";
        }
        
        return null;
    }

    /**
     * Get the comments for the blog post.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function comments(): HasMany
    {
        return $this->hasMany('App\Comments');
    }

    /**
     * Get the kudos for the blog post.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function kudos(): HasMany
    {
        return $this->hasMany('App\Kudos');
    }

    /**
     * Get the user that owns the post.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo('App\User');
    }

    /**
     * Get the category that the post belongs to.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function postCategory(): BelongsTo
    {
        return $this->belongsTo('App\PostCategory');
    }
}
