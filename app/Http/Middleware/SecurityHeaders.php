<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $r = $next($request);
        $r->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $r->headers->set('X-Content-Type-Options', 'nosniff');
        $r->headers->set('Referrer-Policy', 'same-origin');
        if ($request->isSecure()) $r->headers->set('Strict-Transport-Security', 'max-age=31536000');
        return $r;
    }
}
