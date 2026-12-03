<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Enums\RoomStatus;
use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Room;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Angka ringkasan pemilik kos (KPI, tren pendapatan, tagihan jatuh tempo).
 * Dipakai bersama oleh panel web "Kelola Kos" dan API aplikasi mobile
 * supaya kedua tampilan selalu menunjukkan angka yang sama.
 */
class OwnerSummaryService
{
    /**
     * KPI utama panel pemilik.
     *
     * @return array{revenue: int, occupancy: int, occupied: int, rooms: int, available: int, unpaid_amount: int, unpaid_count: int, overdue_count: int, pending_bookings: int, payment_review: int}
     */
    public function kpi(): array
    {
        $rooms = Room::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $totalRooms = (int) $rooms->sum();
        $occupied = (int) ($rooms[RoomStatus::Occupied->value] ?? 0);
        $openInvoices = Invoice::query()->open();

        return [
            'revenue' => $this->revenueBetween(now()->startOfMonth(), now()->endOfMonth()),
            'occupancy' => $totalRooms > 0 ? (int) round($occupied / $totalRooms * 100) : 0,
            'occupied' => $occupied,
            'rooms' => $totalRooms,
            'available' => (int) ($rooms[RoomStatus::Available->value] ?? 0),
            'unpaid_amount' => (int) (clone $openInvoices)->sum('amount'),
            'unpaid_count' => (clone $openInvoices)->count(),
            'overdue_count' => Invoice::query()->overdue()->count(),
            'pending_bookings' => Booking::query()->where('status', BookingStatus::Pending->value)->count(),
            'payment_review' => Booking::query()->where('status', BookingStatus::PaymentReview->value)->count()
                + Invoice::query()->where('status', InvoiceStatus::PaymentReview->value)->count(),
        ];
    }

    /**
     * Pendapatan 6 bulan terakhir (bulan berjalan paling akhir).
     *
     * @return list<array{label: string, value: int, current: bool}>
     */
    public function revenueChart(): array
    {
        return collect(range(5, 0))->map(function (int $back): array {
            $month = now()->startOfMonth()->subMonthsNoOverflow($back);

            return [
                'label' => $month->translatedFormat('M'),
                'value' => $this->revenueBetween($month, $month->copy()->endOfMonth()),
                'current' => $back === 0,
            ];
        })->all();
    }

    /**
     * Tagihan terbuka yang jatuh tempo ≤ 3 hari lagi atau sudah lewat.
     *
     * @return Collection<int, Invoice>
     */
    public function dueSoon(int $limit = 8): Collection
    {
        return Invoice::query()
            ->open()
            ->whereDate('due_date', '<=', today()->addDays(3))
            ->with(['booking:id,code,customer_name,customer_phone', 'room:id,code', 'property:id,name'])
            ->orderBy('due_date')
            ->limit($limit)
            ->get();
    }

    /** Pemasukan terverifikasi + tagihan yang ditandai lunas manual dalam rentang waktu. */
    public function revenueBetween(CarbonInterface $from, CarbonInterface $to): int
    {
        $verified = (int) Payment::query()
            ->where('status', PaymentStatus::Verified->value)
            ->whereBetween('reviewed_at', [$from, $to])
            ->sum('amount');

        $manual = (int) Invoice::query()
            ->where('status', InvoiceStatus::Paid->value)
            ->whereBetween('paid_at', [$from, $to])
            ->whereDoesntHave('payments', fn ($q) => $q->where('status', PaymentStatus::Verified->value))
            ->sum('amount');

        return $verified + $manual;
    }
}
