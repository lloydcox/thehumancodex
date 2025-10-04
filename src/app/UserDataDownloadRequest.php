<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Represents a user's request to download their personal data.
 *
 * This model tracks requests made by users to download their data,
 * including the categories of data requested, the status of the request,
 * and the path to the generated zip file.
 *
 * @property int $id
 * @property int $user_id The ID of the user who made the request.
 * @property string $requested_categories A list of data categories requested by the user.
 * @property string|null $zip_file The path to the generated zip file containing the user's data.
 * @property string $status The status of the download request (e.g., 'pending', 'completed').
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class UserDataDownloadRequest extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'user_id',
        'requested_categories',
        'zip_file',
        'status'
    ];
}
