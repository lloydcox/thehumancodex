<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Represents the grouping of a connection under a specific category.
 *
 * This model acts as a pivot table between the Connection and ConnectionCategory models,
 * linking a connection to a category.
 *
 * @property int $id
 * @property int $connection_id The ID of the connection.
 * @property int $connection_category_id The ID of the connection category.
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Connection $connection The associated connection.
 * @property-read \App\ConnectionCategory $categories The associated connection category.
 */
class ConnectionGrouping extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'connection_id',
        'connection_category_id'
    ];

    /**
     * Get the connection associated with this grouping.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function connection(): BelongsTo
    {
        return $this->belongsTo('App\Connection');
    }

    /**
     * Get the category associated with this grouping.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function categories(): BelongsTo
    {
        return $this->belongsTo('App\ConnectionCategory', 'connection_category_id');
    }
}
