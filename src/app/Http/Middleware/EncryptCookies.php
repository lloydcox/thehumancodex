<?php

namespace App\Http\Middleware;

use Illuminate\Cookie\Middleware\EncryptCookies as Middleware;

/**
 * Handles the encryption of cookies.
 *
 * This middleware is responsible for encrypting all outgoing cookies and
 * decrypting all incoming cookies, providing a layer of security. Specific
 * cookies can be exempted from encryption by adding their names to the
 * `$except` array.
 */
class EncryptCookies extends Middleware
{
    /**
     * The names of the cookies that should not be encrypted.
     *
     * @var array
     */
    protected $except = [
        //
    ];
}
