<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\RoomStatus;
use App\Exceptions\BookingStateException;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Room;
use App\Models\User;
use App\Notifications\BookingStatusChanged;
use App\Notifications\OwnerBookingAlert;
use App\Support\ActivityRecorder;
use App\Support\KosSettings;
use App\Support\WhatsApp;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Seluruh alur bisnis pemesanan kamar:
 * pengajuan → konfirmasi pemilik → form pembayaran → verifikasi → aktif → selesai.
 *
 * Setiap perubahan status kamar dan pesanan dibungkus transaksi dengan
 * lockForUpdate pada baris kamar, sehingga dua orang tidak bisa mendapatkan
 * kamar yang sama walau menekan tombol bersamaan.
 */
class BookingService
{
    public function __construct(private readonly BillingService $billing) {}

    /** Karakter kode pesanan (tanpa 0/O/1/I agar tidak tertukar saat dibacakan). */
    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /**
     * Penyewa mengajukan sewa kamar.
     *
     * @param  array{customer_name: string, customer_phone: string, customer_email: string, customer_gender?: string|null, customer_occupation?: string|null, start_date: string, duration_months: int|string, notes?: string|null}  $data
     *
     * @throws ValidationException bila kamar sudah tidak tersedia
     */
    public function submit(Room $room, array $data, ?string $ip = null): Booking
    {
        $booking = DB::transaction(function () use ($room, $data, $ip): Booking {
            /** @var Room $locked */
            $locked = Room::query()->with('roomType')->lockForUpdate()->findOrFail($room->getKey());

            if (! $locked->isAvailable()) {
                throw ValidationException::withMessages([
                    'room_id' => 'Maaf, kamar ' . $locked->code . ' baru saja tidak tersedia. Silakan pilih kamar lain.',
                ]);
            }

            $duration = (int) $data['duration_months'];
            $monthly = $locked->monthlyPrice();
            $deposit = $locked->roomType->deposit;

            return Booking::create([
                'code' => $this->generateCode(),
                'property_id' => $locked->property_id,
                'room_type_id' => $locked->room_type_id,
                'room_id' => $locked->getKey(),
                'customer_name' => $data['customer_name'],
                'customer_phone' => WhatsApp::normalize($data['customer_phone']),
                'customer_email' => mb_strtolower($data['customer_email']),
                'customer_gender' => $data['customer_gender'] ?? null,
                'customer_occupation' => $data['customer_occupation'] ?? null,
                'start_date' => $data['start_date'],
                'duration_months' => $duration,
                'monthly_price' => $monthly,
                'deposit' => $deposit,
                'total_amount' => $this->amountDue($monthly, $duration, $deposit),
                'notes' => $data['notes'] ?? null,
                'status' => BookingStatus::Pending,
                'ip_address' => $ip,
            ]);
        });

        $booking->load(['property', 'roomType', 'room']);

        $this->notifyCustomer($booking, 'submitted');
        $this->notifyOwner($booking, 'new_booking');

        return $booking;
    }

    /**
     * Pemilik mengonfirmasi ketersediaan: kamar ditahan dan penyewa diminta membayar.
     * Pengajuan lain yang masih menunggu untuk kamar yang sama otomatis ditolak.
     *
     * @throws BookingStateException
     */
    public function confirm(Booking $booking, ?string $note = null): Booking
    {
        $this->ensure($booking->status->canBeConfirmed(), 'Hanya pengajuan berstatus "Menunggu Konfirmasi" yang bisa dikonfirmasi.');

        $others = DB::transaction(function () use ($booking, $note) {
            $room = Room::query()->lockForUpdate()->findOrFail($booking->room_id);

            $this->ensure($room->isAvailable(), 'Kamar ' . $room->code . ' sedang ' . mb_strtolower($room->status->label()) . '. Pilih tindakan lain atau tolak pengajuan ini.');

            $room->update(['status' => RoomStatus::Reserved]);

            $booking->update([
                'status' => BookingStatus::AwaitingPayment,
                'confirmed_at' => now(),
                'payment_due_at' => now()->addHours((int) KosSettings::get('payment_deadline_hours')),
                'admin_notes' => $note ?: $booking->admin_notes,
            ]);

            $others = Booking::query()
                ->where('room_id', $room->getKey())
                ->whereKeyNot($booking->getKey())
                ->where('status', BookingStatus::Pending->value)
                ->get();

            foreach ($others as $other) {
                $other->update([
                    'status' => BookingStatus::Rejected,
                    'admin_notes' => 'Kamar sudah dipesan penyewa lain.',
                ]);
            }

            return $others;
        });

        $this->audit($booking, 'Mengonfirmasi pesanan', BookingStatus::Pending);
        $this->notifyCustomer($booking, 'confirmed');
        $others->each(fn (Booking $other) => $this->notifyCustomer($other, 'rejected'));

        return $booking;
    }

    /**
     * Pemilik menolak pengajuan.
     *
     * @throws BookingStateException
     */
    public function reject(Booking $booking, ?string $note = null): Booking
    {
        $this->ensure($booking->status->canBeRejected(), 'Hanya pengajuan berstatus "Menunggu Konfirmasi" yang bisa ditolak.');

        $booking->update(['status' => BookingStatus::Rejected, 'admin_notes' => $note]);

        $this->audit($booking, 'Menolak pesanan', BookingStatus::Pending);
        $this->notifyCustomer($booking, 'rejected');

        return $booking;
    }

    /**
     * Pemilik membatalkan pesanan yang masih berjalan; kamar dilepas kembali.
     *
     * @throws BookingStateException
     */
    public function cancel(Booking $booking, ?string $note = null): Booking
    {
        $this->ensure($booking->status->canBeCancelled(), 'Pesanan ini sudah selesai/ditutup sehingga tidak bisa dibatalkan.');
        $from = $booking->status;

        DB::transaction(function () use ($booking, $note): void {
            $booking->update([
                'status' => BookingStatus::Cancelled,
                'cancelled_at' => now(),
                'admin_notes' => $note ?: $booking->admin_notes,
            ]);
            $this->releaseRoom($booking);
            $this->billing->cancelOpenInvoices($booking);
        });

        $this->audit($booking, 'Membatalkan pesanan', $from);
        $this->notifyCustomer($booking, 'cancelled');

        return $booking;
    }

    /**
     * Masa sewa selesai (check-out): kamar kembali tersedia.
     *
     * @throws BookingStateException
     */
    public function complete(Booking $booking): Booking
    {
        $this->ensure($booking->status->canBeCompleted(), 'Hanya pesanan berstatus "Lunas / Aktif" yang bisa diselesaikan.');

        DB::transaction(function () use ($booking): void {
            $booking->update(['status' => BookingStatus::Completed, 'completed_at' => now()]);
            $this->releaseRoom($booking);
            $this->billing->cancelOpenInvoices($booking);
        });

        $this->audit($booking, 'Menyelesaikan masa sewa', BookingStatus::Active);

        return $booking;
    }

    /**
     * Penyewa mengisi form konfirmasi pembayaran (+ bukti transfer).
     *
     * @param  array{payer_name: string, payment_method: string, amount: int|string, transferred_at: string, notes?: string|null}  $data
     *
     * @throws BookingStateException
     */
    public function submitPayment(Booking $booking, array $data, ?UploadedFile $proof): Payment
    {
        $this->ensure($booking->status->acceptsPayment(), 'Pesanan ini sedang tidak menunggu pembayaran.');

        $path = $proof?->storeAs(
            'payments/' . $booking->getKey(),
            Str::lower(Str::random(40)) . '.' . ($proof->guessExtension() ?: 'jpg'),
            Payment::PROOF_DISK,
        );

        try {
            $payment = DB::transaction(function () use ($booking, $data, $path): Payment {
                $payment = $booking->payments()->create([
                    'payer_name' => $data['payer_name'],
                    'payment_method' => $data['payment_method'],
                    'amount' => (int) $data['amount'],
                    'transferred_at' => $data['transferred_at'],
                    'notes' => $data['notes'] ?? null,
                    'proof_path' => $path ?: null,
                    'status' => PaymentStatus::Pending,
                ]);

                $booking->update(['status' => BookingStatus::PaymentReview]);

                return $payment;
            });
        } catch (\Throwable $e) {
            // Jangan tinggalkan file yatim bila penyimpanan data gagal.
            if ($path) {
                Storage::disk(Payment::PROOF_DISK)->delete($path);
            }

            throw $e;
        }

        $this->notifyOwner($booking, 'payment_submitted', $payment);
        $this->notifyCustomer($booking, 'payment_received');

        return $payment;
    }

    /**
     * Pemilik memverifikasi pembayaran: pesanan aktif, kamar terisi.
     *
     * @throws BookingStateException
     */
    public function verifyPayment(Payment $payment, User $reviewer, ?string $note = null): Booking
    {
        $booking = $payment->booking;

        $this->ensure($payment->status === PaymentStatus::Pending, 'Pembayaran ini sudah diproses sebelumnya.');
        $this->ensure($booking->status === BookingStatus::PaymentReview, 'Status pesanan tidak sedang menunggu verifikasi pembayaran.');

        DB::transaction(function () use ($payment, $booking, $reviewer, $note): void {
            $payment->update([
                'status' => PaymentStatus::Verified,
                'reviewed_by' => $reviewer->getKey(),
                'reviewed_at' => now(),
                'review_notes' => $note,
            ]);

            $booking->update(['status' => BookingStatus::Active, 'paid_at' => now()]);

            Room::query()->lockForUpdate()->findOrFail($booking->room_id)->update(['status' => RoomStatus::Occupied]);
        });

        $this->audit($booking, 'Memverifikasi pembayaran', BookingStatus::PaymentReview);
        $this->notifyCustomer($booking, 'paid');

        // Tagihan bulan berikutnya langsung disiapkan bila sudah dekat jatuh tempo.
        $this->billing->generateFor($booking->refresh());

        return $booking;
    }

    /**
     * Pemilik menolak bukti pembayaran: penyewa diminta mengirim ulang.
     *
     * @throws BookingStateException
     */
    public function rejectPayment(Payment $payment, User $reviewer, string $note): Booking
    {
        $booking = $payment->booking;

        $this->ensure($payment->status === PaymentStatus::Pending, 'Pembayaran ini sudah diproses sebelumnya.');

        DB::transaction(function () use ($payment, $booking, $reviewer, $note): void {
            $payment->update([
                'status' => PaymentStatus::Rejected,
                'reviewed_by' => $reviewer->getKey(),
                'reviewed_at' => now(),
                'review_notes' => $note,
            ]);

            $booking->update([
                'status' => BookingStatus::AwaitingPayment,
                'payment_due_at' => now()->addHours((int) KosSettings::get('payment_deadline_hours')),
            ]);
        });

        $this->audit($booking, 'Menolak bukti pembayaran', BookingStatus::PaymentReview);
        $this->notifyCustomer($booking, 'payment_rejected', $note);

        return $booking;
    }

    /**
     * Tutup pesanan yang melewati batas waktu pembayaran (dipanggil scheduler).
     *
     * @return int jumlah pesanan yang kedaluwarsa
     */
    public function expireOverdue(?Carbon $now = null): int
    {
        $now ??= now();

        $overdue = Booking::query()
            ->where('status', BookingStatus::AwaitingPayment->value)
            ->where('payment_due_at', '<', $now)
            ->with(['property', 'room', 'roomType'])
            ->get();

        foreach ($overdue as $booking) {
            DB::transaction(function () use ($booking): void {
                $booking->update(['status' => BookingStatus::Expired, 'cancelled_at' => now()]);
                $this->releaseRoom($booking);
            });

            $this->notifyCustomer($booking, 'expired');
        }

        return $overdue->count();
    }

    /** Jumlah yang harus dibayar di awal sesuai skema pembayaran. */
    public function amountDue(int $monthly, int $duration, int $deposit): int
    {
        $months = KosSettings::get('payment_scheme') === 'full' ? $duration : 1;

        return $monthly * $months + $deposit;
    }

    // ------------------------------------------------------------------

    /**
     * Kembalikan kamar ke "Tersedia" bila tidak ada pesanan lain yang menahannya.
     * Kamar berstatus Perbaikan tidak disentuh.
     */
    private function releaseRoom(Booking $booking): void
    {
        $room = Room::query()->lockForUpdate()->find($booking->room_id);

        if ($room === null || ! in_array($room->status, [RoomStatus::Reserved, RoomStatus::Occupied], true)) {
            return;
        }

        $stillHeld = Booking::query()
            ->where('room_id', $room->getKey())
            ->whereKeyNot($booking->getKey())
            ->whereIn('status', array_map(fn (BookingStatus $s) => $s->value, BookingStatus::holdingRoom()))
            ->exists();

        if (! $stillHeld) {
            $room->update(['status' => RoomStatus::Available]);
        }
    }

    private function generateCode(): string
    {
        do {
            $suffix = '';
            for ($i = 0; $i < 5; $i++) {
                $suffix .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
            }
            $code = 'KS-' . now()->format('ymd') . '-' . $suffix;
        } while (Booking::query()->where('code', $code)->exists());

        return $code;
    }

    /** @throws BookingStateException */
    private function ensure(bool $condition, string $message): void
    {
        if (! $condition) {
            throw new BookingStateException($message);
        }
    }

    private function audit(Booking $booking, string $action, BookingStatus $from): void
    {
        ActivityRecorder::updated(
            'pemesanan',
            $action . ' ' . $booking->code,
            ['status' => $from->value],
            ['status' => $booking->status->value, 'admin_notes' => $booking->admin_notes],
            $booking,
        );
    }

    private function notifyCustomer(Booking $booking, string $event, ?string $note = null): void
    {
        Notification::route('mail', [$booking->customer_email => $booking->customer_name])
            ->notify(new BookingStatusChanged($booking, $event, $note));
    }

    private function notifyOwner(Booking $booking, string $event, ?Payment $payment = null): void
    {
        $email = (string) KosSettings::get('notification_email');

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        Notification::route('mail', $email)->notify(new OwnerBookingAlert($booking, $event, $payment));
    }
}
