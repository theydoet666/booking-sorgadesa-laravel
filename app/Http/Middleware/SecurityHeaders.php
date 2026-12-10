<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-XSS-Protection', '1; mode=block');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        // camera=(self) agar fitur scan QR di halaman admin tetap bisa memakai kamera.
        $response->headers->set('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()');

        if (app()->isProduction()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        $viteScript = '';
        $viteStyle = '';
        $viteConnect = '';

        if (app()->isLocal()) {
            $viteHttp = ' http://localhost:5173 http://127.0.0.1:5173'.(file_exists(public_path('hot')) ? ' http:' : '');
            $viteWs = ' ws://localhost:5173 ws://127.0.0.1:5173'.(file_exists(public_path('hot')) ? ' ws:' : '');
            $viteScript = $viteHttp;
            $viteStyle = $viteHttp;
            $viteConnect = $viteHttp.$viteWs;
        }

        $csp = implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval'{$viteScript}",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com{$viteStyle}",
            "font-src 'self' data: https://fonts.gstatic.com",
            "img-src 'self' data: blob: https:",
            'frame-src https://www.google.com https://maps.google.com https://*.google.com https://*.google.co.id',
            "connect-src 'self'{$viteConnect}",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
        ]);

        $response->headers->set('Content-Security-Policy', $csp);

        return $response;
    }
}
