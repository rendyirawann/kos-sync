<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Verifikasi token Cloudflare Turnstile.
 *
 * Hanya aktif jika TURNSTILE_ENABLED=true dan kunci terisi — selama tidak
 * aktif aturan ini selalu lolos, sehingga form tidak rusak saat key kosong.
 */
class Turnstile implements ValidationRule
{
    public static function enabled(): bool
    {
        return (bool) config('services.turnstile.enabled')
            && filled(config('services.turnstile.site_key'))
            && filled(config('services.turnstile.secret_key'));
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::enabled()) {
            return;
        }

        if (! is_string($value) || $value === '') {
            $fail('Verifikasi keamanan belum selesai. Silakan centang verifikasi lalu kirim ulang.');

            return;
        }

        try {
            $response = Http::asForm()->timeout(5)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => config('services.turnstile.secret_key'),
                'response' => $value,
                'remoteip' => request()->ip(),
            ]);

            if (! $response->json('success')) {
                $fail('Verifikasi keamanan gagal. Muat ulang halaman lalu coba lagi.');
            }
        } catch (\Throwable $e) {
            Log::channel('security')->warning('Turnstile tidak dapat dihubungi', ['error' => $e->getMessage()]);
            $fail('Verifikasi keamanan sedang tidak dapat dihubungi. Coba lagi sebentar lagi.');
        }
    }
}
