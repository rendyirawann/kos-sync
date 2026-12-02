<?php

namespace App\Notifications;

use App\Models\Invoice;
use App\Support\KosSettings;
use App\Support\Money;
use App\Support\WhatsApp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\HtmlString;

/**
 * Email pengingat tagihan sewa bulanan ke penghuni (dikirim otomatis oleh
 * scheduler atau manual dari panel pemilik).
 */
class InvoiceReminder extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Invoice $invoice)
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $invoice = $this->invoice->loadMissing(['booking.property', 'booking.room']);
        $booking = $invoice->booking;
        $days = $invoice->daysUntilDue();

        $subject = match (true) {
            $days > 0 => "Pengingat: tagihan sewa {$invoice->periodLabel()} jatuh tempo {$days} hari lagi",
            $days === 0 => "Tagihan sewa {$invoice->periodLabel()} jatuh tempo hari ini",
            default => "Tagihan sewa {$invoice->periodLabel()} terlambat " . abs($days) . ' hari',
        };

        $mail = (new MailMessage)
            ->subject($subject . " [{$invoice->number}]")
            ->greeting('Halo ' . $booking->customer_name . ',')
            ->line('Ini pengingat otomatis untuk tagihan sewa kamar ' . $booking->room->code . ' di ' . $booking->property->name . '.')
            ->line('**Periode:** ' . $invoice->periodLabel())
            ->line('**Jumlah:** ' . Money::idr($invoice->amount))
            ->line('**Jatuh tempo:** ' . $invoice->due_date->translatedFormat('l, d F Y'))
            ->line(new HtmlString(nl2br(e((string) KosSettings::get('payment_instructions')))))
            ->action('Bayar & Unggah Bukti', $invoice->payUrl())
            ->line('Abaikan email ini bila Anda sudah membayar.');

        if ($wa = WhatsApp::ownerNumber($booking->property)) {
            $mail->line('Pertanyaan? WhatsApp pemilik: +' . $wa);
        }

        return $mail->salutation('Salam, ' . $booking->property->name);
    }
}
