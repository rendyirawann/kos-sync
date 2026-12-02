<?php

namespace App\Support;

use Throwable;

/**
 * Menentukan pesan yang aman ditampilkan di halaman error 4xx.
 *
 * Pesan dari developer (mis. abort(403, 'Kamar ini bukan milik Anda.')) dipakai;
 * pesan bawaan framework yang berbahasa Inggris diganti pesan default Indonesia.
 * Untuk 5xx pesan exception TIDAK pernah ditampilkan.
 */
class ErrorMessage
{
    /** Pesan bawaan framework/paket yang tidak informatif bagi pengguna. */
    private const FRAMEWORK_DEFAULTS = [
        'this action is unauthorized.',
        'forbidden',
        'not found',
        'unauthenticated.',
        'invalid signature.',
        'csrf token mismatch.',
        'the route could not be found.',
        'user does not have the right roles.',
        'user does not have the right permissions.',
    ];

    public static function for(?Throwable $exception, string $default): string
    {
        $message = trim((string) $exception?->getMessage());

        $lower = mb_strtolower($message);

        if ($message === '' || str_starts_with($lower, 'no query results for model') || str_starts_with($lower, 'the route ')) {
            return $default;
        }

        if (in_array(mb_strtolower($message), self::FRAMEWORK_DEFAULTS, true)) {
            return $default;
        }

        return $message;
    }
}
