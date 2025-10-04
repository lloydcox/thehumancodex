<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Represents a notification for a connection request.
 *
 * This model tracks the status of connection requests between users.
 *
 * @property int $id
 * @property int $user_id The ID of the user who initiated the request.
 * @property int $connected_user_id The ID of the user receiving the request.
 * @property string $status The status of the request (e.g., 'pending', 'accepted').
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class RequestNotification extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'user_id', 'connected_user_id', 'status'
    ];
}
