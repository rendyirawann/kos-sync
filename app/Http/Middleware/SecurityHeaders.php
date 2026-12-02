<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan untuk semua respon (halaman, JSON, halaman error).
 *
 * Prinsip: header lengkap (target grade A) tetapi kebijakan cukup longgar
 * agar tema Metronic, inline script, Google Fonts, CDN, Alpine (butuh
 * 'unsafe-eval') dan websocket Reverb tetap berjalan. Keamanan utama tetap
 * di sisi server: validasi, otorisasi, CSRF.
 *
 * Sengaja TIDAK memasang COEP/COOP/CORP ketat karena sering memblokir CDN,
 * gambar eksternal, dan popup login sosial.
 */
class SecurityHeaders
{
    /** Domain eksternal yang memang dipakai project (hasil scan view & JS). */
    private const SCRIPT_HOSTS = ['https://cdn.jsdelivr.net', 'https://challenges.cloudflare.com'];

    private const STYLE_HOSTS = ['https://fonts.googleapis.com', 'https://cdn.jsdelivr.net'];

    private const FONT_HOSTS = ['https://fonts.gstatic.com', 'https://cdn.jsdelivr.net'];

    private const FRAME_HOSTS = ['https://challenges.cloudflare.com', 'https://www.google.com', 'https://maps.google.com', 'https://www.youtube.com'];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $headers = $response->headers;

        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('X-Permitted-Cross-Domain-Policies', 'none');
        // Hanya fitur yang jelas tidak dipakai; kamera/mikrofon/lokasi/fullscreen tidak dimatikan.
        $headers->set('Permissions-Policy', 'payment=(), usb=(), serial=(), bluetooth=(), hid=(), midi=(), interest-cohort=()');

        $headers->remove('X-Powered-By');
        $headers->remove('Server');

        if ($request->isSecure() && config('security.hsts', false)) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        if (config('security.csp.enabled', true)) {
            $name = config('security.csp.report_only', false) ? 'Content-Security-Policy-Report-Only' : 'Content-Security-Policy';
            $headers->set($name, $this->policy());
        }

        if ($this->shouldNoIndex($request, $response)) {
            $headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        // Halaman yang dibuka saat login tidak boleh disimpan cache browser/proxy.
        if ($request->user() !== null && str_contains((string) $headers->get('Content-Type', 'text/html'), 'text/html')) {
            $headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
            $headers->set('Pragma', 'no-cache');
        }

        return $response;
    }

    /** Area privat, halaman error, dan seluruh situs non-production tidak diindeks. */
    private function shouldNoIndex(Request $request, Response $response): bool
    {
        if (! app()->isProduction() || $response->getStatusCode() >= 400) {
            return true;
        }

        foreach ((array) config('seo.private_paths', []) as $path) {
            if ($request->is(ltrim($path, '/'), ltrim($path, '/') . '/*')) {
                return true;
            }
        }

        return false;
    }

    private function policy(): string
    {
        $extra = array_values(array_filter(array_map('trim', (array) config('security.csp.extra_hosts', []))));
        $connect = array_merge(["'self'"], $this->reverbOrigins(), $extra);
        $script = array_merge(["'self'", "'unsafe-inline'", "'unsafe-eval'"], self::SCRIPT_HOSTS, $extra);
        $style = array_merge(["'self'", "'unsafe-inline'"], self::STYLE_HOSTS, ['https:']);

        if (app()->environment('local')) {
            // Vite dev server (npm run dev) beserta HMR websocket-nya.
            $vite = ['http://localhost:5173', 'http://127.0.0.1:5173', 'http://[::1]:5173'];
            $script = array_merge($script, $vite);
            $style = array_merge($style, $vite);
            $connect = array_merge($connect, $vite, ['ws://localhost:5173', 'ws://127.0.0.1:5173', 'ws://[::1]:5173']);
        }

        $directives = [
            "default-src 'self'",
            'script-src ' . implode(' ', array_unique($script)),
            'style-src ' . implode(' ', array_unique($style)),
            'img-src \'self\' data: blob: https:',
            'font-src ' . implode(' ', array_unique(array_merge(["'self'", 'data:'], self::FONT_HOSTS, ['https:']))),
            'connect-src ' . implode(' ', array_unique($connect)),
            'media-src \'self\' data: blob: https:',
            'worker-src \'self\' blob:',
            'frame-src ' . implode(' ', array_merge(["'self'"], self::FRAME_HOSTS)),
            "frame-ancestors 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'none'",
        ];

        if (config('security.csp.upgrade_insecure', false)) {
            $directives[] = 'upgrade-insecure-requests';
        }

        return implode('; ', $directives);
    }

    /**
     * Origin websocket Reverb dari konfigurasi (bukan wildcard ws:/wss:).
     *
     * @return list<string>
     */
    private function reverbOrigins(): array
    {
        $host = (string) config('broadcasting.connections.reverb.options.host', '');

        if ($host === '') {
            return [];
        }

        $port = (string) config('broadcasting.connections.reverb.options.port', '');
        $suffix = $port !== '' && ! in_array($port, ['80', '443'], true) ? ':' . $port : '';

        return ["ws://{$host}{$suffix}", "wss://{$host}{$suffix}", "http://{$host}{$suffix}", "https://{$host}{$suffix}"];
    }
}
