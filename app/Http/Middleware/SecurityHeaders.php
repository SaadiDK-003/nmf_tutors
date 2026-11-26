<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy());

        return $response;
    }

    protected function contentSecurityPolicy(): string
    {
        $isLocal = app()->environment('local');

        $scriptSrc = ["'self'"];
        $styleSrc = ["'self'", "'unsafe-inline'"];
        $connectSrc = ["'self'"];
        $fontSrc = ["'self'", 'data:'];

        if ($isLocal) {
            $viteOrigins = [
                'http://127.0.0.1:5173',
                'http://localhost:5173',
            ];
            $scriptSrc = array_merge($scriptSrc, ["'unsafe-inline'", "'unsafe-eval'", ...$viteOrigins]);
            $styleSrc = array_merge($styleSrc, $viteOrigins);
            $fontSrc = array_merge($fontSrc, $viteOrigins);
            $connectSrc = array_merge($connectSrc, [
                ...$viteOrigins,
                'ws://127.0.0.1:5173',
                'ws://localhost:5173',
                'wss://127.0.0.1:5173',
                'wss://localhost:5173',
            ]);
        }

        $directives = [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "frame-ancestors 'self'",
            "form-action 'self'",
            "img-src 'self' data: blob: https:",
            'font-src '.implode(' ', $fontSrc),
            'style-src '.implode(' ', $styleSrc),
            'script-src '.implode(' ', $scriptSrc),
            'connect-src '.implode(' ', $connectSrc),
            "frame-src 'self' https://www.youtube.com https://www.youtube-nocookie.com",
            "media-src 'self' https:",
        ];

        return implode('; ', $directives);
    }
}
