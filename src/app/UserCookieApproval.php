<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Represents a user's approval for cookie usage.
 *
 * This model logs whether a user has approved the use of cookies,
 * capturing their user ID and IP address at the time of approval.
 *
 * @property int $id
 * @property int|null $user_id The ID of the user who gave the approval. Null if the user was a guest.
 * @property string $client_ip The IP address of the client.
 * @property bool $status The approval status (e.g., true for approved).
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class UserCookieApproval extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'user_id',
        'client_ip',
        'status'
    ];
}
