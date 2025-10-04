<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Represents a category for a connection.
 *
 * This model is used to categorize connections between users,
 * allowing for better organization and filtering.
 *
 * @property int $id
 * @property string $title The title of the category.
 * @property string|null $description A description of the category.
 * @property string|null $color_code A color code associated with the category.
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Connection $connection The connection this category belongs to.
 */
class ConnectionCategory extends Model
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
     * Get the connection that this category belongs to.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function connection(): BelongsTo
    {
        return $this->belongsTo('App\Connection');
    }
}
