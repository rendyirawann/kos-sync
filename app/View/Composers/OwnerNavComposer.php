<?php

namespace App\View\Composers;

use App\Enums\BookingStatus;
use App\Enums\InvoiceStatus;
use App\Models\Booking;
use App\Models\Invoice;
use Illuminate\View\View;

/**
 * Angka badge di sidebar panel "Kelola Kos": pengajuan baru & tagihan perlu tindakan.
 */
class OwnerNavComposer
{
    public function compose(View $view): void
    {
        $view->with('ownerBadges', [
            'bookings' => Booking::query()->whereIn('status', [BookingStatus::Pending->value, BookingStatus::PaymentReview->value])->count(),
            'invoices' => Invoice::query()->overdue()->count() + Invoice::query()->where('status', InvoiceStatus::PaymentReview->value)->count(),
        ]);
    }
}
