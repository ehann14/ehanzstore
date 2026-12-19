<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan untuk semua respons (CSP, X-Frame-Options, X-Content-Type-Options,
 * Referrer-Policy, Permissions-Policy, dan HSTS saat HTTPS).
 *
 * Penyesuaian khusus untuk project ini:
 * - Tailwind (cdn.tailwindcss.com) dan Alpine.js (unpkg.com) dimuat dari CDN dan banyak
 *   skrip/gaya inline di Blade, jadi script-src dan style-src memakai 'unsafe-inline'
 *   ('unsafe-eval' dibutuhkan build Alpine standar).
 * - Chart.js (cdn.jsdelivr.net) dan qrcodejs (cdnjs.cloudflare.com) dipakai di panel Super Admin.
 * - Font dari Google Fonts.
 *
 * Kalau nanti menambah CDN baru dan ada yang diblokir, tambahkan host-nya di $scriptHosts / $styleHosts.
 */
class SecurityHeaders
{
    /** Host yang boleh memuat <script>. */
    private array $scriptHosts = [
        'https://cdn.tailwindcss.com',
        'https://unpkg.com',
        'https://cdn.jsdelivr.net',
        'https://cdnjs.cloudflare.com',
    ];

    /** Host yang boleh memuat stylesheet. */
    private array $styleHosts = [
        'https://fonts.googleapis.com',
        'https://fonts.bunny.net',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if ($redirect = $this->forceHttps($request)) {
            return $redirect;
        }

        $response = $next($request);
        $headers  = $response->headers;

        // Respons file (unduhan/stream) dibiarkan apa adanya kecuali header dasar.
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        // Isolasi origin: jendela dari situs lain tidak bisa memegang referensi ke halaman kita.
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $headers->set(
            'Permissions-Policy',
            'camera=(), microphone=(), geolocation=(), payment=(), usb=(), '
            . 'magnetometer=(), gyroscope=(), accelerometer=(), interest-cohort=()'
        );

        if (! $headers->has('Content-Security-Policy')) {
            $headers->set('Content-Security-Policy', $this->csp($request));
        }

        if ($request->isSecure()) {
            // 1 tahun. includeSubDomains/preload bawaannya MATI supaya subdomain lain (cpanel, webmail, dll)
            // tidak ikut terkunci HTTPS. Nyalakan lewat .env (lihat config/security.php) bila semua subdomain sudah HTTPS.
            $hsts = 'max-age=31536000';

            if (config('security.hsts.include_subdomains')) {
                $hsts .= '; includeSubDomains';

                // "preload" hanya sah bersama includeSubDomains.
                if (config('security.hsts.preload')) {
                    $hsts .= '; preload';
                }
            }

            $headers->set('Strict-Transport-Security', $hsts);
        }

        // Jangan bocorkan versi PHP.
        $headers->remove('X-Powered-By');
        if (function_exists('header_remove')) {
            @header_remove('X-Powered-By');
        }

        return $response;
    }

    private function csp(Request $request): string
    {
        $script = implode(' ', $this->scriptHosts);
        $style  = implode(' ', $this->styleHosts);

        $directives = [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' {$script}",
            "style-src 'self' 'unsafe-inline' {$style}",
            "font-src 'self' data: https://fonts.gstatic.com https://fonts.bunny.net",
            "img-src 'self' data: blob: https:",
            "media-src 'self' data: blob:",
            "connect-src 'self'",
            "worker-src 'self'",
            "manifest-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
        ];

        // Hanya saat HTTPS: paksa sub-resource http:// dinaikkan ke https://.
        if ($request->isSecure()) {
            $directives[] = 'upgrade-insecure-requests';
        }

        return implode('; ', $directives);
    }

    /**
     * Alihkan http:// ke https:// bila APP_URL memakai https dan ini bukan akses lokal.
     * Di komputer lokal (APP_URL http://localhost, 127.0.0.1) tidak ada pengalihan.
     */
    private function forceHttps(Request $request): ?Response
    {
        if ($request->isSecure() || ! $request->isMethodSafe()) {
            return null;
        }

        if (! str_starts_with((string) config('app.url'), 'https://')) {
            return null;
        }

        $host = $request->getHost();
        if (in_array($host, ['localhost', '127.0.0.1', '::1'], true) || str_ends_with($host, '.test')) {
            return null;
        }

        return redirect()->secure($request->getRequestUri(), 301);
    }
}