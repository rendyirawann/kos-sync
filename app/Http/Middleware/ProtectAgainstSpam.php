<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Honeypot + time-trap untuk form publik (pasangan dari komponen <x-honeypot />).
 *
 * - Honeypot: field tersembunyi yang tidak terlihat manusia; bot cenderung mengisinya.
 * - Time-trap: form yang dikirim kurang dari N detik setelah dibuka hampir pasti bot.
 *
 * Bot ditolak "diam-diam": dikembalikan ke halaman sebelumnya tanpa pesan
 * error spesifik, supaya tidak memberi petunjuk cara melewatinya.
 */
class ProtectAgainstSpam
{
    public const HONEYPOT_FIELD = 'website_url';

    public const TIMESTAMP_FIELD = '_form_ts';

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('security.spam.enabled', true) || $request->isMethodSafe()) {
            return $next($request);
        }

        $reason = $this->detect($request);

        if ($reason === null) {
            return $next($request);
        }

        Log::channel('security')->notice('Form spam ditolak', [
            'reason' => $reason,
            'path' => $request->path(),
            'ip' => $request->ip(),
        ]);

        return $request->expectsJson()
            ? response()->json(['status' => 'error', 'message' => 'Permintaan tidak dapat diproses. Tunggu beberapa detik lalu coba lagi.'], 422)
            : back()->withInput($request->except(['password', 'password_confirmation', self::HONEYPOT_FIELD, self::TIMESTAMP_FIELD]));
    }

    private function detect(Request $request): ?string
    {
        if (filled($request->input(self::HONEYPOT_FIELD))) {
            return 'honeypot';
        }

        $token = (string) $request->input(self::TIMESTAMP_FIELD);

        if ($token === '') {
            return 'missing-timestamp';
        }

        try {
            $startedAt = (int) Crypt::decryptString($token);
        } catch (\Throwable) {
            return 'invalid-timestamp';
        }

        if (time() - $startedAt < (int) config('security.spam.min_seconds', 3)) {
            return 'too-fast';
        }

        return null;
    }
}
