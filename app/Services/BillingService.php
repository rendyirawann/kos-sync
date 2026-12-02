<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\BookingStateException;
use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\InvoiceReminder;
use App\Notifications\OwnerBillingDigest;
use App\Notifications\OwnerBookingAlert;
use App\Support\ActivityRecorder;
use App\Support\KosSettings;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Tagihan sewa bulanan & pengingat jatuh tempo otomatis.
 *
 * Tujuannya: pemilik kos tidak perlu menagih langsung. Sistem membuat
 * tagihan menjelang jatuh tempo, mengingatkan penghuni (email + WhatsApp
 * gateway bila aktif) pada H-3/H-1/hari H dan berkala saat terlambat,
 * serta mengirim ringkasan harian ke pemilik.
 */
class BillingService
{
    public function __construct(private readonly WhatsAppGateway $gateway) {}

    /**
     * Buat tagihan yang jatuh tempo dalam N hari ke depan untuk semua penghuni aktif.
     *
     * @return int jumlah tagihan baru
     */
    public function generateDue(?CarbonInterface $today = null): int
    {
        $today ??= today();
        $created = 0;

        Booking::query()
            ->where('status', BookingStatus::Active->value)
            ->with('invoices')
            ->chunkById(100, function (Collection $bookings) use ($today, &$created): void {
                foreach ($bookings as $booking) {
                    $created += $this->generateFor($booking, $today);
                }
            });

        return $created;
    }

    /**
     * Buat tagihan untuk satu pesanan aktif (aman dijalankan berulang).
     *
     * Bulan yang sudah tercakup pembayaran awal (bulan pertama, atau seluruh
     * durasi bila skema "bayar penuh") tidak ditagih lagi.
     */
    public function generateFor(Booking $booking, ?CarbonInterface $today = null): int
    {
        $today ??= today();

        if ($booking->status !== BookingStatus::Active || $booking->monthly_price <= 0) {
            return 0;
        }

        $horizon = $today->copy()->addDays((int) KosSettings::get('invoice_lookahead_days'));
        $existing = $booking->invoices()->pluck('period_start')->map(fn ($d) => $d->toDateString())->all();
        $created = 0;

        for ($month = $this->coveredMonths($booking); $month < $booking->duration_months; $month++) {
            $start = $booking->start_date->copy()->addMonthsNoOverflow($month);

            if ($start->greaterThan($horizon)) {
                break;
            }

            if (in_array($start->toDateString(), $existing, true)) {
                continue;
            }

            $booking->invoices()->create([
                'number' => $this->generateNumber($start),
                'property_id' => $booking->property_id,
                'room_id' => $booking->room_id,
                'period_start' => $start,
                'period_end' => $start->copy()->addMonthsNoOverflow(1)->subDay(),
                'due_date' => $start,
                'amount' => $booking->monthly_price,
                'status' => InvoiceStatus::Unpaid,
            ]);
            $created++;
        }

        return $created;
    }

    /**
     * Kirim pengingat yang dijadwalkan hari ini.
     *
     * @return int jumlah tagihan yang diingatkan
     */
    public function sendScheduledReminders(?CarbonInterface $today = null): int
    {
        $today ??= today();
        $sent = 0;

        Invoice::query()
            ->where('status', InvoiceStatus::Unpaid->value)
            ->with(['booking.property', 'booking.room', 'room'])
            ->orderBy('due_date')
            ->chunkById(100, function (Collection $invoices) use ($today, &$sent): void {
                foreach ($invoices as $invoice) {
                    if ($this->isReminderDue($invoice, $today)) {
                        $this->remind($invoice);
                        $sent++;
                    }
                }
            });

        return $sent;
    }

    /** Apakah tagihan ini dijadwalkan diingatkan pada tanggal tersebut. */
    public function isReminderDue(Invoice $invoice, CarbonInterface $today): bool
    {
        if ($invoice->status !== InvoiceStatus::Unpaid || $invoice->last_reminded_at?->isSameDay($today)) {
            return false;
        }

        $days = (int) $today->copy()->startOfDay()->diffInDays($invoice->due_date, false);

        if ($days >= 0) {
            return in_array($days, $this->reminderDays(), true);
        }

        $every = max(1, (int) KosSettings::get('overdue_reminder_every_days'));
        $overdueSent = max(0, $invoice->reminder_count - count(array_filter($this->reminderDays(), fn ($d) => $d >= 0)));

        return abs($days) % $every === 0 && $overdueSent < (int) KosSettings::get('overdue_max_reminders');
    }

    /**
     * Kirim pengingat sekarang (email + WhatsApp gateway bila aktif).
     *
     * @return list<string> kanal yang berhasil dipakai
     */
    public function remind(Invoice $invoice): array
    {
        $invoice->loadMissing(['booking.property', 'booking.room']);
        $booking = $invoice->booking;
        $channels = [];

        if (filled($booking->customer_email)) {
            Notification::route('mail', [$booking->customer_email => $booking->customer_name])
                ->notify(new InvoiceReminder($invoice));
            $channels[] = 'email';
        }

        if ($this->gateway->send($booking->customer_phone, $this->reminderMessage($invoice))) {
            $channels[] = 'whatsapp';
        }

        $invoice->forceFill([
            'reminder_count' => $invoice->reminder_count + 1,
            'last_reminded_at' => now(),
            'last_reminder_channels' => implode(',', $channels) ?: null,
        ])->save();

        return $channels;
    }

    /** Ringkasan harian ke pemilik: tagihan jatuh tempo hari ini & terlambat. */
    public function sendOwnerDigest(): bool
    {
        $email = (string) KosSettings::get('notification_email');

        if (! KosSettings::get('owner_daily_digest') || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $dueToday = Invoice::query()->where('status', InvoiceStatus::Unpaid->value)->whereDate('due_date', today())->count();
        $overdue = Invoice::query()->overdue()->count();
        $review = Invoice::query()->where('status', InvoiceStatus::PaymentReview->value)->count();

        if ($dueToday + $overdue + $review === 0) {
            return false;
        }

        Notification::route('mail', $email)->notify(new OwnerBillingDigest($dueToday, $overdue, $review, (int) Invoice::query()->overdue()->sum('amount')));

        return true;
    }

    /** Pesan WhatsApp pengingat tagihan untuk penghuni. */
    public function reminderMessage(Invoice $invoice): string
    {
        $booking = $invoice->booking;
        $days = $invoice->daysUntilDue();
        $when = match (true) {
            $days > 0 => 'akan jatuh tempo dalam ' . $days . ' hari (' . $invoice->due_date->translatedFormat('d F Y') . ')',
            $days === 0 => 'jatuh tempo HARI INI (' . $invoice->due_date->translatedFormat('d F Y') . ')',
            default => 'sudah lewat jatuh tempo ' . abs($days) . ' hari (' . $invoice->due_date->translatedFormat('d F Y') . ')',
        };

        return implode("\n", [
            'Halo ' . $booking->customer_name . ',',
            '',
            'Ini pengingat otomatis dari ' . $booking->property->name . '.',
            'Tagihan sewa kamar ' . $booking->room->code . ' periode *' . $invoice->periodLabel() . '* sebesar *' . Money::idr($invoice->amount) . '* ' . $when . '.',
            '',
            (string) KosSettings::get('payment_instructions'),
            '',
            'Setelah membayar, unggah bukti di link berikut:',
            $invoice->payUrl(),
            '',
            'Abaikan pesan ini bila sudah membayar. Terima kasih 🙏',
        ]);
    }

    /**
     * Pemilik menandai tagihan lunas secara manual (mis. dibayar tunai).
     *
     * @throws BookingStateException
     */
    public function markPaid(Invoice $invoice, User $by, string $via = 'Tunai', ?string $note = null): Invoice
    {
        if (! $invoice->status->isOpen()) {
            throw new BookingStateException('Tagihan ini sudah lunas atau dibatalkan.');
        }

        $invoice->update([
            'status' => InvoiceStatus::Paid,
            'paid_at' => now(),
            'paid_via' => $via,
            'notes' => $note ?: $invoice->notes,
        ]);

        ActivityRecorder::updated('tagihan', 'Menandai lunas tagihan ' . $invoice->number, ['status' => 'unpaid'], ['status' => 'paid', 'paid_via' => $via], $invoice);

        return $invoice;
    }

    /**
     * Penghuni mengunggah bukti bayar tagihan.
     *
     * @param  array{payer_name: string, payment_method: string, amount: int|string, transferred_at: string, notes?: string|null}  $data
     *
     * @throws BookingStateException
     */
    public function submitPayment(Invoice $invoice, array $data, ?UploadedFile $proof): Payment
    {
        if ($invoice->status !== InvoiceStatus::Unpaid) {
            throw new BookingStateException($invoice->status === InvoiceStatus::PaymentReview
                ? 'Bukti pembayaran tagihan ini sedang dicek pemilik.'
                : 'Tagihan ini sudah tidak menunggu pembayaran.');
        }

        $path = $proof?->storeAs(
            'payments/' . $invoice->booking_id . '/tagihan',
            Str::lower(Str::random(40)) . '.' . ($proof->guessExtension() ?: 'jpg'),
            Payment::PROOF_DISK,
        );

        try {
            $payment = DB::transaction(function () use ($invoice, $data, $path): Payment {
                $payment = Payment::create([
                    'booking_id' => $invoice->booking_id,
                    'invoice_id' => $invoice->getKey(),
                    'payer_name' => $data['payer_name'],
                    'payment_method' => $data['payment_method'],
                    'amount' => (int) $data['amount'],
                    'transferred_at' => $data['transferred_at'],
                    'notes' => $data['notes'] ?? null,
                    'proof_path' => $path ?: null,
                    'status' => PaymentStatus::Pending,
                ]);
                $invoice->update(['status' => InvoiceStatus::PaymentReview]);

                return $payment;
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk(Payment::PROOF_DISK)->delete($path);
            }

            throw $e;
        }

        $email = (string) KosSettings::get('notification_email');
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Notification::route('mail', $email)->notify(new OwnerBookingAlert($invoice->booking, 'invoice_payment', $payment));
        }

        return $payment;
    }

    /**
     * Verifikasi bukti bayar tagihan → lunas.
     *
     * @throws BookingStateException
     */
    public function verifyPayment(Payment $payment, User $reviewer, ?string $note = null): Invoice
    {
        $invoice = $payment->invoice ?? throw new BookingStateException('Pembayaran ini bukan untuk tagihan bulanan.');

        if ($payment->status !== PaymentStatus::Pending) {
            throw new BookingStateException('Pembayaran ini sudah diproses sebelumnya.');
        }

        DB::transaction(function () use ($payment, $invoice, $reviewer, $note): void {
            $payment->update(['status' => PaymentStatus::Verified, 'reviewed_by' => $reviewer->getKey(), 'reviewed_at' => now(), 'review_notes' => $note]);
            $invoice->update(['status' => InvoiceStatus::Paid, 'paid_at' => now(), 'paid_via' => $payment->payment_method]);
        });

        ActivityRecorder::updated('tagihan', 'Memverifikasi pembayaran tagihan ' . $invoice->number, ['status' => 'payment_review'], ['status' => 'paid'], $invoice);

        return $invoice;
    }

    /**
     * Tolak bukti bayar tagihan → kembali "Belum Bayar" (pengingat berlanjut).
     *
     * @throws BookingStateException
     */
    public function rejectPayment(Payment $payment, User $reviewer, string $note): Invoice
    {
        $invoice = $payment->invoice ?? throw new BookingStateException('Pembayaran ini bukan untuk tagihan bulanan.');

        if ($payment->status !== PaymentStatus::Pending) {
            throw new BookingStateException('Pembayaran ini sudah diproses sebelumnya.');
        }

        DB::transaction(function () use ($payment, $invoice, $reviewer, $note): void {
            $payment->update(['status' => PaymentStatus::Rejected, 'reviewed_by' => $reviewer->getKey(), 'reviewed_at' => now(), 'review_notes' => $note]);
            $invoice->update(['status' => InvoiceStatus::Unpaid]);
        });

        ActivityRecorder::updated('tagihan', 'Menolak bukti tagihan ' . $invoice->number, ['status' => 'payment_review'], ['status' => 'unpaid', 'note' => $note], $invoice);

        return $invoice;
    }

    /** Batalkan tagihan terbuka saat sewa dibatalkan/diselesaikan. */
    public function cancelOpenInvoices(Booking $booking): int
    {
        return $booking->invoices()
            ->where('status', InvoiceStatus::Unpaid->value)
            ->update(['status' => InvoiceStatus::Cancelled->value, 'updated_at' => now()]);
    }

    // ------------------------------------------------------------------

    /** Jumlah bulan yang sudah dibayar lewat pembayaran awal pesanan. */
    private function coveredMonths(Booking $booking): int
    {
        $rentPaid = max(0, $booking->total_amount - $booking->deposit);

        return max(1, min($booking->duration_months, intdiv($rentPaid, max(1, $booking->monthly_price))));
    }

    /** @return list<int> */
    private function reminderDays(): array
    {
        return collect(explode(',', (string) KosSettings::get('reminder_days_before')))
            ->map(fn ($d) => (int) trim($d))
            ->filter(fn ($d) => $d >= 0 && $d <= 30)
            ->unique()->values()->all();
    }

    private function generateNumber(CarbonInterface $period): string
    {
        do {
            $number = 'INV-' . $period->format('ym') . '-' . Str::upper(Str::random(5));
        } while (Invoice::query()->where('number', $number)->exists());

        return $number;
    }
}
