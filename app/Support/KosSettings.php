<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Pengaturan bisnis kos: nilai dari tabel settings (prefix "kos_") dengan
 * fallback ke config/kos.php.
 */
class KosSettings
{
    /** Kunci yang bisa diubah dari halaman Pengaturan Kos. */
    public const KEYS = [
        'whatsapp',
        'notification_email',
        'payment_instructions',
        'payment_scheme',
        'payment_deadline_hours',
        'min_duration_months',
        'max_duration_months',
        'hero_title',
        'hero_subtitle',
        'invoice_lookahead_days',
        'reminder_days_before',
        'overdue_reminder_every_days',
        'overdue_max_reminders',
        'owner_daily_digest',
    ];

    /** Ambil satu nilai pengaturan. */
    public static function get(string $key): mixed
    {
        $stored = self::stored()['kos_' . $key] ?? null;

        if ($stored !== null && $stored !== '') {
            return match (true) {
                is_int(config('kos.' . $key)) => (int) $stored,
                is_bool(config('kos.' . $key)) => $stored === '1',
                default => $stored,
            };
        }

        return config('kos.' . $key);
    }

    /**
     * Semua pengaturan yang bisa diubah.
     *
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        return collect(self::KEYS)->mapWithKeys(fn (string $key) => [$key => self::get($key)])->all();
    }

    /**
     * Simpan pengaturan.
     *
     * @param  array<string, mixed>  $values
     */
    public static function save(array $values): void
    {
        foreach (self::KEYS as $key) {
            if (array_key_exists($key, $values)) {
                $value = $values[$key];
                Setting::set('kos_' . $key, is_bool($value) ? ($value ? '1' : '0') : (string) ($value ?? ''));
            }
        }
    }

    /** @return array<string, string> */
    private static function stored(): array
    {
        try {
            return Setting::allCached();
        } catch (\Throwable) {
            return [];
        }
    }
}
