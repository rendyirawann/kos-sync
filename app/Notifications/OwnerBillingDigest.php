<?php

namespace App\Notifications;

use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Ringkasan harian untuk pemilik kos: tagihan jatuh tempo hari ini,
 * terlambat, dan bukti bayar yang menunggu verifikasi.
 */
class OwnerBillingDigest extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $dueToday,
        public int $overdue,
        public int $review,
        public int $overdueAmount,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Ringkasan tagihan kos hari ini — ' . now()->translatedFormat('d F Y'))
            ->greeting('Ringkasan tagihan hari ini')
            ->line('Pengingat ke penghuni sudah dikirim otomatis, Anda tidak perlu menagih satu per satu.')
            ->line('• Jatuh tempo hari ini: **' . $this->dueToday . ' tagihan**')
            ->line('• Terlambat: **' . $this->overdue . ' tagihan** (' . Money::idr($this->overdueAmount) . ')')
            ->line('• Bukti bayar menunggu verifikasi: **' . $this->review . '**')
            ->action('Buka Tagihan & Pembayaran', route('invoices.index'));
    }
}
