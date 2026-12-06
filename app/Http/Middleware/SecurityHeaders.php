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

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-XSS-Protection', '1; mode=block');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        // geolocation=(self) allows the site's own pages to use the browser
        // geolocation API (the listing location picker's "Use my location") while
        // still blocking it inside third-party iframes. camera/mic stay disabled.
        $response->headers->set('Permissions-Policy', 'geolocation=(self), camera=(), microphone=()');
        $response->headers->set(
            'Content-Security-Policy',
            implode('; ', [
                "default-src 'self'",
                // maps.googleapis.com / maps.gstatic.com: Google Maps JS API, used by
                // the /map page and the listing location picker when the admin
                // enables the Google Maps integration. challenges.cloudflare.com:
                // Turnstile — without it those forms can never get a token and fail.
                "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net https://unpkg.com https://maps.googleapis.com https://maps.gstatic.com https://challenges.cloudflare.com https://www.googletagmanager.com",
                "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net https://unpkg.com",
                "font-src 'self' https://fonts.gstatic.com https://cdn.jsdelivr.net",
                "img-src 'self' data: https: blob:",
                // *.google-analytics.com / *.analytics.google.com / googletagmanager: GA4,
                // which only loads after the visitor accepts the cookie banner.
                "connect-src 'self' https://maps.googleapis.com https://*.googleapis.com https://*.gstatic.com https://challenges.cloudflare.com https://*.google-analytics.com https://*.analytics.google.com https://www.googletagmanager.com",
                "worker-src 'self' blob:",
                // Google Maps embeds (listing "Location" map, /how-to-reach), Instagram
                // post embeds on listings, and the Cloudflare Turnstile anti-spam widget
                // used by sign-up, enquiry, contact and newsletter forms.
                "frame-src https://www.google.com https://maps.google.com https://www.instagram.com https://challenges.cloudflare.com",
                "object-src 'none'",
                "base-uri 'self'",
                "form-action 'self'",
            ])
        );

        // Browsers only honour HSTS over HTTPS; never send it on plain HTTP.
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // Remove fingerprinting headers. PHP adds X-Powered-By itself, outside
        // the response object, so it has to be removed at the PHP level too.
        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }
        $response->headers->remove('X-Powered-By');
        $response->headers->remove('Server');

        return $response;
    }
}
