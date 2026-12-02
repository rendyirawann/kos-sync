<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Models\Payment;
use App\Support\Money;
use App\Support\WhatsApp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email ke pemilik kos: ada pengajuan sewa baru atau konfirmasi pembayaran baru.
 */
class OwnerBookingAlert extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  string  $event  new_booking|payment_submitted|invoice_payment
     */
    public function __construct(
        public Booking $booking,
        public string $event,
        public ?Payment $payment = null,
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

        if ($this->event === 'invoice_payment' && $this->payment) {
            $invoice = $this->payment->invoice;

            return (new MailMessage)
                ->subject('Bukti bayar tagihan bulanan [' . ($invoice?->number ?? $booking->code) . ']')
                ->greeting('Ada bukti bayar tagihan bulanan')
                ->line('Penghuni: ' . $booking->customer_name . ' — Kamar ' . $booking->room->code . ' (' . $booking->property->name . ')')
                ->line('Periode: ' . ($invoice?->periodLabel() ?? '-') . ' · Tagihan ' . Money::idr($invoice?->amount ?? 0))
                ->line('Dibayar: ' . Money::idr($this->payment->amount) . ' via ' . $this->payment->payment_method . ' a.n. ' . $this->payment->payer_name)
                ->action('Verifikasi Pembayaran', route('invoices.index', ['status' => 'payment_review']));
        }

        $isPayment = $this->event === 'payment_submitted';

        $mail = (new MailMessage)
            ->subject(($isPayment ? 'Konfirmasi pembayaran baru' : 'Pengajuan sewa baru') . " [{$booking->code}]")
            ->greeting($isPayment ? 'Ada konfirmasi pembayaran baru' : 'Ada pengajuan sewa baru')
            ->line('Kode: **' . $booking->code . '**')
            ->line('Penyewa: ' . $booking->customer_name . ' · +' . $booking->customer_phone . ' · ' . $booking->customer_email)
            ->line('Kos: ' . $booking->property->name . ' — Kamar ' . $booking->room->code . ' (' . $booking->roomType->name . ')')
            ->line('Mulai: ' . $booking->start_date->translatedFormat('d F Y') . ' · ' . $booking->duration_months . ' bulan')
            ->line('Tagihan awal: ' . Money::idr($booking->total_amount));

        if ($isPayment && $this->payment) {
            $mail->line('Dibayar: ' . Money::idr($this->payment->amount) . ' via ' . $this->payment->payment_method . ' a.n. ' . $this->payment->payer_name);
        }

        $mail->action('Buka di Panel Admin', route('bookings.show', $booking));

        if ($wa = WhatsApp::link($booking->customer_phone, 'Halo ' . $booking->customer_name . ', terkait pesanan ' . $booking->code . ' ...')) {
            $mail->line('Hubungi penyewa via WhatsApp: ' . $wa);
        }

        return $mail;
    }
}
