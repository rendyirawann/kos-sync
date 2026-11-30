<?php

namespace App\Enums;

/**
 * Siklus hidup pengajuan sewa.
 *
 *   pending ──confirm──▶ awaiting_payment ──form bayar──▶ payment_review ──verifikasi──▶ active ──selesai──▶ completed
 *      │                      │    ▲                             │
 *      └─reject─▶ rejected    │    └────── pembayaran ditolak ───┘
 *                             └─lewat batas─▶ expired
 *   (pending/awaiting_payment/payment_review/active) ──cancel──▶ cancelled
 */
enum BookingStatus: string
{
    case Pending = 'pending';
    case AwaitingPayment = 'awaiting_payment';
    case PaymentReview = 'payment_review';
    case Active = 'active';
    case Completed = 'completed';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Konfirmasi',
            self::AwaitingPayment => 'Menunggu Pembayaran',
            self::PaymentReview => 'Pembayaran Dicek',
            self::Active => 'Lunas / Aktif',
            self::Completed => 'Selesai',
            self::Rejected => 'Ditolak',
            self::Cancelled => 'Dibatalkan',
            self::Expired => 'Kedaluwarsa',
        };
    }

    /** Warna badge Bootstrap/Metronic. */
    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::AwaitingPayment => 'info',
            self::PaymentReview => 'primary',
            self::Active => 'success',
            self::Completed => 'dark',
            self::Rejected, self::Cancelled, self::Expired => 'danger',
        };
    }

    /** Penjelasan singkat untuk penyewa di halaman status pesanan. */
    public function customerHint(): string
    {
        return match ($this) {
            self::Pending => 'Pengajuan Anda sudah kami terima. Pemilik kos akan mengecek ketersediaan dan menghubungi Anda via WhatsApp/email.',
            self::AwaitingPayment => 'Kamar sudah kami tahan untuk Anda. Silakan lakukan pembayaran lalu isi form konfirmasi pembayaran di bawah.',
            self::PaymentReview => 'Konfirmasi pembayaran sudah kami terima dan sedang dicek oleh pemilik kos.',
            self::Active => 'Pembayaran terverifikasi. Selamat datang! Kamar siap Anda tempati sesuai tanggal masuk.',
            self::Completed => 'Masa sewa telah selesai. Terima kasih sudah tinggal bersama kami.',
            self::Rejected => 'Mohon maaf, pengajuan sewa ini tidak dapat kami proses.',
            self::Cancelled => 'Pesanan ini telah dibatalkan.',
            self::Expired => 'Batas waktu pembayaran terlewati sehingga pesanan otomatis dibatalkan.',
        };
    }

    /** Status yang sedang "berjalan" (belum final). */
    public function isOpen(): bool
    {
        return in_array($this, [self::Pending, self::AwaitingPayment, self::PaymentReview, self::Active], true);
    }

    /** Pemilik bisa mengonfirmasi ketersediaan kamar. */
    public function canBeConfirmed(): bool
    {
        return $this === self::Pending;
    }

    /** Pemilik bisa menolak pengajuan. */
    public function canBeRejected(): bool
    {
        return $this === self::Pending;
    }

    /** Penyewa boleh mengisi form konfirmasi pembayaran. */
    public function acceptsPayment(): bool
    {
        return $this === self::AwaitingPayment;
    }

    /** Pemilik boleh menandai sewa selesai (check-out). */
    public function canBeCompleted(): bool
    {
        return $this === self::Active;
    }

    /** Pemilik boleh membatalkan. */
    public function canBeCancelled(): bool
    {
        return $this->isOpen();
    }

    /**
     * Status yang menahan kamar (kamar tidak tersedia untuk orang lain).
     *
     * @return list<self>
     */
    public static function holdingRoom(): array
    {
        return [self::AwaitingPayment, self::PaymentReview, self::Active];
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->label()])->all();
    }
}
