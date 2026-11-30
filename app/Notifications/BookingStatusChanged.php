<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Support\KosSettings;
use App\Support\Money;
use App\Support\WhatsApp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\HtmlString;

/**
 * Email ke penyewa setiap kali status pesanannya berubah.
 *
 * Dikirim lewat antrean (queue) supaya penyewa tidak menunggu SMTP saat
 * menekan tombol kirim.
 */
class BookingStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  string  $event  submitted|confirmed|rejected|cancelled|payment_received|payment_rejected|paid|expired
     */
    public function __construct(
        public Booking $booking,
        public string $event,
        public ?string $note = null,
    ) {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $booking = $this->booking->loadMissing(['property', 'roomType', 'room']);
        $mail = (new MailMessage)
            ->subject($this->subject())
            ->greeting('Halo ' . $booking->customer_name . ',');

        match ($this->event) {
            'submitted' => $mail
                ->line('Terima kasih, pengajuan sewa kamar Anda sudah kami terima. Pemilik kos akan mengecek ketersediaan dan menghubungi Anda.')
                ->line('Agar lebih cepat diproses, Anda juga bisa langsung konfirmasi via WhatsApp dari halaman status pesanan.'),
            'confirmed' => $mail
                ->line('Kabar baik! Kamar ' . $booking->room->code . ' sudah kami tahan untuk Anda.')
                ->line('**Jumlah yang harus dibayar: ' . Money::idr($booking->total_amount) . '**')
                ->line('Batas pembayaran: ' . ($booking->payment_due_at?->translatedFormat('d F Y, H:i') ?? '-') . ' WIB')
                ->line(new HtmlString(nl2br(e((string) KosSettings::get('payment_instructions')))))
                ->line('Setelah membayar, isi form konfirmasi pembayaran melalui tombol di bawah.'),
            'rejected' => $mail
                ->line('Mohon maaf, pengajuan sewa Anda belum dapat kami proses.')
                ->lineIf((bool) $booking->admin_notes, 'Catatan: ' . $booking->admin_notes)
                ->line('Silakan pilih kamar lain yang masih tersedia di website kami.'),
            'cancelled' => $mail
                ->line('Pesanan Anda telah dibatalkan oleh pemilik kos.')
                ->lineIf((bool) $booking->admin_notes, 'Catatan: ' . $booking->admin_notes),
            'payment_received' => $mail
                ->line('Konfirmasi pembayaran Anda sudah kami terima dan sedang diverifikasi pemilik kos.'),
            'payment_rejected' => $mail
                ->line('Bukti pembayaran Anda belum dapat kami verifikasi.')
                ->lineIf((bool) $this->note, 'Alasan: ' . $this->note)
                ->line('Silakan kirim ulang konfirmasi pembayaran sebelum ' . ($booking->payment_due_at?->translatedFormat('d F Y, H:i') ?? '-') . ' WIB.'),
            'paid' => $mail
                ->line('Pembayaran Anda sudah terverifikasi. Selamat datang!')
                ->line('Kamar ' . $booking->room->code . ' siap ditempati mulai ' . $booking->start_date->translatedFormat('d F Y') . '.'),
            'expired' => $mail
                ->line('Batas waktu pembayaran pesanan Anda sudah lewat sehingga pesanan otomatis dibatalkan dan kamar dilepas.')
                ->line('Jika masih berminat, silakan ajukan sewa kembali.'),
            default => $mail->line('Status pesanan Anda: ' . $booking->status->label()),
        };

        $mail->line('---')
            ->line('Kode pesanan: **' . $booking->code . '**')
            ->line('Kos: ' . $booking->property->name . ' — Kamar ' . $booking->room->code . ' (' . $booking->roomType->name . ')')
            ->line('Mulai sewa: ' . $booking->start_date->translatedFormat('d F Y') . ' · ' . $booking->duration_months . ' bulan')
            ->action($this->event === 'confirmed' || $this->event === 'payment_rejected' ? 'Isi Konfirmasi Pembayaran' : 'Lihat Status Pesanan', $booking->trackingUrl());

        if ($wa = WhatsApp::ownerNumber($booking->property)) {
            $mail->line('Ada pertanyaan? Hubungi kami via WhatsApp: +' . $wa);
        }

        return $mail->salutation('Salam, ' . $booking->property->name);
    }

    private function subject(): string
    {
        $code = $this->booking->code;

        return match ($this->event) {
            'submitted' => "Pengajuan sewa diterima [{$code}]",
            'confirmed' => "Kamar dikonfirmasi, silakan lakukan pembayaran [{$code}]",
            'rejected' => "Pengajuan sewa tidak dapat diproses [{$code}]",
            'cancelled' => "Pesanan dibatalkan [{$code}]",
            'payment_received' => "Konfirmasi pembayaran diterima [{$code}]",
            'payment_rejected' => "Bukti pembayaran perlu dikirim ulang [{$code}]",
            'paid' => "Pembayaran terverifikasi [{$code}]",
            'expired' => "Pesanan kedaluwarsa [{$code}]",
            default => "Pembaruan status pesanan [{$code}]",
        };
    }
}
