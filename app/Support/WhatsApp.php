<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Property;

/**
 * Membuat tautan klik-untuk-chat WhatsApp (wa.me) beserta pesan siap kirim.
 *
 * Tidak memakai API WhatsApp berbayar: penyewa/pemilik cukup menekan tombol
 * dan pesan terisi otomatis di aplikasi WhatsApp mereka.
 */
class WhatsApp
{
    /**
     * Normalisasi nomor Indonesia ke format internasional tanpa tanda plus.
     * "0812-3456-7890" / "+62 812..." / "812..." → "6281234567890".
     */
    public static function normalize(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';

        return match (true) {
            $digits === '' => '',
            str_starts_with($digits, '62') => $digits,
            str_starts_with($digits, '0') => '62' . substr($digits, 1),
            str_starts_with($digits, '8') => '62' . $digits,
            default => $digits,
        };
    }

    /** Tautan wa.me ke nomor tertentu dengan pesan. Null bila nomor kosong. */
    public static function link(?string $phone, string $message): ?string
    {
        $number = self::normalize($phone);

        if ($number === '') {
            return null;
        }

        return 'https://wa.me/' . $number . '?text=' . rawurlencode($message);
    }

    /** Nomor WhatsApp pemilik untuk sebuah kos (nomor khusus kos atau nomor global). */
    public static function ownerNumber(?Property $property = null): string
    {
        return self::normalize($property?->whatsapp ?: (string) KosSettings::get('whatsapp'));
    }

    /** Pesan penyewa → pemilik setelah mengajukan sewa. */
    public static function bookingToOwner(Booking $booking): ?string
    {
        $message = implode("\n", [
            'Halo, saya ingin konfirmasi pengajuan sewa kos.',
            '',
            'Kode pesanan: *' . $booking->code . '*',
            'Nama: ' . $booking->customer_name,
            'Kos: ' . $booking->property->name,
            'Kamar: ' . $booking->room->code . ' (' . $booking->roomType->name . ')',
            'Mulai: ' . $booking->start_date->translatedFormat('d F Y'),
            'Durasi: ' . $booking->duration_months . ' bulan',
            'Total: ' . Money::idr($booking->total_amount),
            '',
            'Mohon dicek ketersediaannya. Terima kasih.',
        ]);

        return self::link(self::ownerNumber($booking->property), $message);
    }

    /** Pesan penyewa → pemilik setelah mengisi form konfirmasi pembayaran. */
    public static function paymentToOwner(Booking $booking, Payment $payment): ?string
    {
        $message = implode("\n", [
            'Halo, saya sudah melakukan pembayaran sewa kos.',
            '',
            'Kode pesanan: *' . $booking->code . '*',
            'Nama pengirim: ' . $payment->payer_name,
            'Metode: ' . $payment->payment_method,
            'Jumlah: ' . Money::idr($payment->amount),
            'Tanggal bayar: ' . $payment->transferred_at->translatedFormat('d F Y'),
            '',
            'Bukti transfer sudah saya unggah di form konfirmasi. Mohon diverifikasi. Terima kasih.',
        ]);

        return self::link(self::ownerNumber($booking->property), $message);
    }

    /** Pesan pemilik → penyewa sesuai status pesanan saat ini. */
    public static function ownerToCustomer(Booking $booking): ?string
    {
        $greeting = 'Halo ' . $booking->customer_name . ', kami dari ' . $booking->property->name . '.';
        $link = $booking->trackingUrl();

        $body = match ($booking->status->value) {
            'awaiting_payment' => implode("\n", [
                'Pengajuan sewa Anda (*' . $booking->code . '*) untuk kamar ' . $booking->room->code . ' sudah kami KONFIRMASI.',
                '',
                'Total pembayaran: *' . Money::idr($booking->total_amount) . '*',
                'Batas pembayaran: ' . ($booking->payment_due_at?->translatedFormat('d F Y H:i') ?? '-') . ' WIB',
                '',
                (string) KosSettings::get('payment_instructions'),
                '',
                'Setelah transfer, mohon isi form konfirmasi pembayaran di link berikut:',
                $link,
            ]),
            'active' => 'Pembayaran untuk pesanan *' . $booking->code . '* sudah kami terima. Kamar ' . $booking->room->code
                . ' siap ditempati mulai ' . $booking->start_date->translatedFormat('d F Y') . '. Terima kasih!',
            'rejected' => 'Mohon maaf, pengajuan sewa *' . $booking->code . '* belum dapat kami proses.'
                . ($booking->admin_notes ? "\nCatatan: " . $booking->admin_notes : ''),
            default => 'Status pesanan *' . $booking->code . '*: ' . $booking->status->label() . ".\nDetail: " . $link,
        };

        return self::link($booking->customer_phone, $greeting . "\n\n" . $body);
    }
}
