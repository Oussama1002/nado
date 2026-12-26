<?php

namespace App\Http\Middleware;

use Illuminate\Cookie\Middleware\EncryptCookies as Middleware;

class EncryptCookies extends Middleware
{
    /**
     * The names of the cookies that should not be encrypted.
     *
     * @var array<int, string>
     */
    protected $except = [
        // Page-cache variant marker read by LiteSpeed (must stay plain text).
        \App\Http\Middleware\PageCacheVary::COOKIE,
    ];
}
