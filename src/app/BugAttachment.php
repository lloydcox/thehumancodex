<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Represents an attachment for a bug report.
 *
 * This model is used to store the paths to images attached to a bug report.
 *
 * @property int $id
 * @property int $bug_id The ID of the bug report this attachment belongs to.
 * @property string|null $image1 Path to the first attached image.
 * @property string|null $image2 Path to the second attached image.
 * @property string|null $image3 Path to the third attached image.
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class BugAttachment extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'bug_id', 'image1', 'image2','image3'
    ];
}
