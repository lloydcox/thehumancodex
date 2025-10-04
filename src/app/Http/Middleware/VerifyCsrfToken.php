<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

/**
 * Verifies the Cross-Site Request Forgery (CSRF) token.
 *
 * This middleware provides protection against cross-site request forgery attacks.
 * All state-changing requests (POST, PUT, DELETE) must include a valid CSRF
 * token, unless the URI is listed in the `$except` array.
 */
class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * These routes are typically stateless APIs or webhooks that are called
     * externally and cannot use the standard session-based CSRF protection.
     *
     * @var array
     */
    protected $except = [
        'api/save_bug',
        'api/send_message',
        'admin/login'
    ];
}
