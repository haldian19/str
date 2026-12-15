<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        // Izinkan GPS hanya untuk origin aplikasi ini agar fitur lokasi toko/pengunjung tetap berfungsi.
        $response->headers->set('Permissions-Policy', 'geolocation=(self), camera=(), microphone=()');

        return $response;
    }
}
