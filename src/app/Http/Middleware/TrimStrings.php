<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\TrimStrings as Middleware;

/**
 * Trims whitespace from request strings.
 *
 * This middleware automatically trims leading and trailing whitespace from all
 * string and text inputs on the incoming request. This helps to ensure
 * data consistency before validation and storage.
 */
class TrimStrings extends Middleware
{
    /**
     * The names of the attributes that should not be trimmed.
     *
     * This is typically used for fields where whitespace is significant,
     * such as password fields.
     *
     * @var array
     */
    protected $except = [
        'password',
        'password_confirmation',
    ];
}
