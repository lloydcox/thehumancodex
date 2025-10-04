<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Represents a bug report submitted by a user.
 *
 * @property int $id
 * @property string $title The title of the bug report.
 * @property string $description A detailed description of the bug.
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class BugReport extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'title', 'description'
    ];
}
