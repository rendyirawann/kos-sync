<?php

namespace App\Enums;

/**
 * Status tagihan bulanan. "Terlambat" tidak disimpan — diturunkan dari
 * status Unpaid + jatuh tempo yang sudah lewat (lihat Invoice::displayStatus()).
 */
enum InvoiceStatus: string
{
    case Unpaid = 'unpaid';
    case PaymentReview = 'payment_review';
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Belum Bayar',
            self::PaymentReview => 'Bukti Dicek',
            self::Paid => 'Lunas',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /** Masih perlu ditagih/diingatkan. */
    public function isOpen(): bool
    {
        return $this === self::Unpaid || $this === self::PaymentReview;
    }
}
