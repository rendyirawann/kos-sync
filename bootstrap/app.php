<?php

use App\Support\ErrorMessage;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {

        $middleware->alias([
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'forbid-banned-user' => \Cog\Laravel\Ban\Http\Middleware\ForbidBannedUser::class,
            'antispam' => \App\Http\Middleware\ProtectAgainstSpam::class,
            'abilities' => \Laravel\Sanctum\Http\Middleware\CheckAbilities::class,
            'ability' => \Laravel\Sanctum\Http\Middleware\CheckForAnyAbility::class,
            'api.active' => \App\Http\Middleware\EnsureApiUserIsActive::class,
        ]);

        // Runs on every request, including assets served through PHP:
        // header hardening first, then the URL-signature guard.
        $middleware->prepend([
            \App\Http\Middleware\SecurityHeaders::class,
            \App\Http\Middleware\BlockSuspiciousRequests::class,
        ]);

        $middleware->web(append: [
            // Invalidates other sessions when the password changes and powers
            // "logout other devices".
            \Illuminate\Session\Middleware\AuthenticateSession::class,
            \App\Http\Middleware\SanitizeInput::class,
            \App\Http\Middleware\CheckMaintenanceMode::class,
            'throttle:web',
        ]);

        $middleware->api(prepend: [
            \App\Http\Middleware\SanitizeInput::class,
        ]);

        // CSRF applies to every stateful route. Add a path here only for an
        // endpoint that authenticates by signature instead (e.g. a webhook).
        $middleware->validateCsrfTokens(except: []);

        // Only trust a reverse proxy when one is actually configured —
        // trusting "*" without a proxy would let a client spoof its own IP
        // through X-Forwarded-For and defeat the rate limiter.
        // env() di sini disengaja: callback ini berjalan sebelum config dimuat.
        if ($proxies = env('TRUSTED_PROXIES')) { // @phpstan-ignore larastan.noEnvCallsOutsideOfConfig
            $middleware->trustProxies(at: $proxies === '*' ? '*' : explode(',', $proxies));
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Link pesanan/tagihan yang kedaluwarsa atau diubah → 403 yang menjelaskan jalan keluarnya.
        $exceptions->render(function (InvalidSignatureException $e, Request $request) {
            $message = 'Link tidak valid atau sudah kedaluwarsa. Buka menu "Cek Pesanan" untuk mendapatkan link baru.';

            return $request->expectsJson()
                ? response()->json(['status' => 'error', 'message' => $message], 403)
                : response()->view('errors.403', ['exception' => new HttpException(403, $message)], 403);
        });

        // Respon JSON seragam {status, message, errors?} untuk request AJAX/JSON & api/*.
        $exceptions->render(function (Throwable $e, Request $request) {
            $status = match (true) {
                $e instanceof ValidationException => 422,
                $e instanceof AuthenticationException => 401,
                $e instanceof AuthorizationException => 403,
                $e instanceof ModelNotFoundException => 404,
                $e instanceof TokenMismatchException => 419,
                $e instanceof HttpExceptionInterface => $e->getStatusCode(),
                default => 500,
            };

            // Akses ditolak dicatat ke log keamanan (web maupun JSON).
            if ($status === 403) {
                Log::channel('security')->notice('Akses ditolak (403)', [
                    'user_id' => $request->user()?->getAuthIdentifier(),
                    'path' => $request->path(),
                    'ip' => $request->ip(),
                ]);
            }

            // Halaman Swagger (/api/documentation) dibuka di browser: tamu diarahkan ke login, bukan JSON.
            $isApi = $request->is('api/*') && ! $request->routeIs('l5-swagger.*');

            if (! $request->expectsJson() && ! $isApi) {
                return null; // web → view resources/views/errors/{kode}.blade.php
            }

            $defaults = [
                401 => 'Anda perlu masuk terlebih dahulu.',
                403 => 'Anda tidak memiliki akses untuk tindakan ini.',
                404 => 'Data atau halaman tidak ditemukan.',
                405 => 'Metode permintaan tidak diizinkan.',
                413 => 'Ukuran file terlalu besar.',
                419 => 'Sesi Anda telah kedaluwarsa. Silakan muat ulang halaman dan coba lagi.',
                422 => 'Data yang dikirim tidak valid.',
                429 => 'Terlalu banyak permintaan. Coba lagi sebentar lagi.',
            ];

            $payload = [
                'status' => 'error',
                // Pesan exception hanya untuk 4xx; 5xx selalu generik (tanpa detail teknis).
                'message' => $status >= 500
                    ? 'Terjadi kesalahan pada server. Silakan coba lagi.'
                    : ($status === 422 ? $defaults[422] : ErrorMessage::for($e, $defaults[$status] ?? 'Permintaan tidak dapat diproses.')),
            ];

            if ($e instanceof ValidationException) {
                $payload['errors'] = $e->errors();
            }

            $headers = $e instanceof HttpExceptionInterface ? $e->getHeaders() : [];

            return response()->json($payload, $status, $headers);
        });
    })->create();
