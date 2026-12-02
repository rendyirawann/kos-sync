<?php

namespace App\Services;

use App\Support\WhatsApp;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Pengiriman WhatsApp otomatis (tanpa klik) lewat gateway pihak ketiga.
 *
 * Default "none": tidak mengirim apa pun, dan panel admin menyediakan tombol
 * "Ingatkan WA" (wa.me) sebagai gantinya. Driver "fonnte" memakai
 * https://fonnte.com — isi KOS_WA_GATEWAY=fonnte dan FONNTE_TOKEN di .env.
 */
class WhatsAppGateway
{
    public function enabled(): bool
    {
        return config('kos.wa_gateway') === 'fonnte' && filled(config('services.fonnte.token'));
    }

    /** Kirim pesan. Mengembalikan true bila gateway menerima pesan. */
    public function send(string $phone, string $message): bool
    {
        $target = WhatsApp::normalize($phone);

        if (! $this->enabled() || $target === '') {
            return false;
        }

        try {
            $response = Http::asForm()
                ->timeout(10)
                ->withHeaders(['Authorization' => (string) config('services.fonnte.token')])
                ->post((string) config('services.fonnte.endpoint'), [
                    'target' => $target,
                    'message' => $message,
                    'countryCode' => '62',
                ]);

            if ($response->successful() && $response->json('status') !== false) {
                return true;
            }

            Log::warning('Gateway WhatsApp menolak pesan', ['status' => $response->status(), 'reason' => $response->json('reason')]);
        } catch (\Throwable $e) {
            Log::warning('Gateway WhatsApp tidak dapat dihubungi', ['error' => $e->getMessage()]);
        }

        return false;
    }
}
