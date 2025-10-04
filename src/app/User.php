<?php

namespace App;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\HasApiTokens;

/**
 * Represents a user of the application.
 *
 * This model is the core representation of a user, containing personal information,
 * authentication details, and relationships to other parts of the application
 * such as posts, comments, connections, and notifications.
 *
 * @property int $id
 * @property string $first_name The user's first name.
 * @property string $last_name The user's last name.
 * @property string|null $location The user's location.
 * @property string|null $gender The user's gender.
 * @property \Illuminate\Support\Carbon|null $age The user's date of birth.
 * @property string $email The user's email address.
 * @property string $password The user's hashed password.
 * @property string $username The user's unique username.
 * @property bool $validated Whether the user's email has been validated.
 * @property bool $active Whether the user's account is active.
 * @property string $type The type of user account.
 * @property bool $reported Whether the user has been reported.
 * @property string|null $email_token The token for email verification.
 * @property string|null $remember_token
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\UserData[] $data The user's additional data.
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\UserCategoryInput[] $categoryInputs The user's category inputs.
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Connection[] $connections The connections initiated by the user.
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Post[] $posts The posts created by the user.
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Comments[] $comments The comments made by the user.
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Kudos[] $kudos The kudos given by the user.
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Notification[] $notifications The notifications for the user.
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Notification[] $causers The notifications caused by the user.
 * @property-read \Illuminate\Support\Collection $data_list A key-value collection of the user's data.
 * @property-read string $avatar The URL to the user's avatar image.
 * @property-read string $description The user's profile description.
 * @property-read bool $is_connected_with_me Whether the user is connected with the currently authenticated user.
 * @property-read string $full_name The user's full name.
 */
class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'first_name', 'last_name', 'location', 'gender', 'age', 'email', 'password', 'username', 'validated', 'active', 'type', 'reported', 'email_token'
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token',
    ];

    /**
     * The attributes that should be mutated to dates.
     *
     * @var array
     */
    protected $dates = [
        'age'
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = ['data_list', 'avatar', 'description', 'is_connected_with_me'];

    /**
     * Get the additional data associated with the user.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function data(): HasMany
    {
        return $this->hasMany('App\UserData');
    }

    /**
     * Get the category inputs submitted by the user.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function categoryInputs(): HasMany
    {
        return $this->hasMany('App\UserCategoryInput');
    }

    /**
     * Get the connections initiated by the user.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function connections(): HasMany
    {
        return $this->hasMany('App\Connection');
    }

    /**
     * Get the posts created by the user.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function posts(): HasMany
    {
        return $this->hasMany('App\Post');
    }

    /**
     * Get the comments made by the user.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function comments(): HasMany
    {
        return $this->hasMany('App\Comments');
    }

    /**
     * Get the kudos given by the user.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function kudos(): HasMany
    {
        return $this->hasMany('App\Kudos');
    }

    /**
     * Get the notifications for the user.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function notifications(): HasMany
    {
        return $this->hasMany('App\Notification');
    }

    /**
     * Get all notifications that were caused by this user.
     *
     * @return \Illuminate\Database\Eloquent\Relations\MorphMany
     */
    public function causers(): MorphMany
    {
        return $this->morphMany('App\Notification', 'causer');
    }

    /**
     * Get the user's data as a key-value collection.
     *
     * @return \Illuminate\Support\Collection
     */
    public function getDataListAttribute(): \Illuminate\Support\Collection
    {
        return $this->data()->get(['code', 'value'])->pluck('value', 'code');
    }

    /**
     * Get the user's full name.
     *
     * @return string
     */
    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    /**
     * Get the URL to the user's avatar.
     *
     * Returns a placeholder if no avatar is set.
     *
     * @return string
     */
    public function getAvatarAttribute(): string
    {
        if (empty($this->data_list['avatar'])) {
            return '/images/profile_placeholder.png';
        }

        return $this->data_list['avatar'];
    }

    /**
     * Get the user's profile description.
     *
     * @return string
     */
    public function getDescriptionAttribute(): string
    {
        if (empty($this->data_list['description'])) {
            return '';
        }

        return $this->data_list['description'];
    }

    /**
     * Check if the user is connected with the currently authenticated user.
     *
     * @return bool
     */
    public function getIsConnectedWithMeAttribute(): bool
    {
        return Connection::isConnected($this);
    }
}
