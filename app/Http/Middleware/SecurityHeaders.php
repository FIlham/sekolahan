<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN', false);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'same-origin');

        // CSP hanya di production: server dev Vite (localhost:5173) butuh script/style lintas origin.
        if (app()->isProduction()) {
            $response->headers->set('Content-Security-Policy',
                "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; ".
                "img-src 'self' data:; font-src 'self' data:; connect-src 'self'; object-src 'none'; ".
                "base-uri 'self'; frame-ancestors 'self'; form-action 'self'");
        }

        return $response;
    }
}
