<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * Keeps the LiteSpeed full-page cache (homepage) from serving one visitor's
 * page to another.
 *
 * LiteSpeed answers cached pages WITHOUT running PHP, so it can't know who is
 * logged in. We give every browser a plain `nado_pc` cookie that says which
 * page variant it should see ("fr", "ar", or "auth" for a logged-in client)
 * and tell LiteSpeed to keep one cache copy per value (X-LiteSpeed-Vary).
 *
 * The homepage is never cached when it is personal or not yet safe to share:
 *  - a client is logged in (name, logout form, per-client popups);
 *  - the browser's nado_pc doesn't match yet (first visit, just logged in/out,
 *    just switched language): this response sets the cookie, the next one can
 *    be cached in the right bucket;
 *  - the page shows flash messages / old form input from the session.
 */
class PageCacheVary
{
    public const COOKIE = 'nado_pc';

    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        $state = auth('client')->check() ? 'auth' : app()->getLocale();
        $synced = $request->cookie(self::COOKIE) === $state;

        if (! $synced) {
            $response->headers->setCookie(new Cookie(
                self::COOKIE, $state, now()->addYear(), '/',
                config('session.domain'), config('session.secure'), true, false, 'lax'
            ));
        }

        if ($request->isMethod('GET') && $request->is('/')) {
            $response->headers->set('X-LiteSpeed-Vary', 'cookie=' . self::COOKIE);

            $session = $request->hasSession() ? $request->session() : null;
            $hasFlash = $session && (! empty($session->get('_flash.old', [])) || $session->has('errors'));

            if ($state === 'auth' || ! $synced || $hasFlash) {
                $response->headers->set('X-LiteSpeed-Cache-Control', 'no-cache');
                $response->headers->set('Cache-Control', 'private, no-store');
            }
        }

        return $response;
    }
}
