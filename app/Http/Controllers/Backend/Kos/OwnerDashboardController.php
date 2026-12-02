<?php

namespace App\Http\Controllers\Backend\Kos;

use App\Enums\BookingStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Enums\RoomStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Room;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Ringkasan panel "Kelola Kos": KPI, tren pendapatan, tagihan jatuh tempo,
 * dan aktivitas terbaru.
 */
class OwnerDashboardController extends Controller
{
    public function __invoke(): View
    {
        $rooms = Room::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $totalRooms = (int) $rooms->sum();
        $occupied = (int) ($rooms[RoomStatus::Occupied->value] ?? 0);
        $openInvoices = Invoice::query()->open();

        return view('owner.dashboard', [
            'kpi' => [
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
            ],
            'chart' => $this->revenueChart(),
            'dueSoon' => Invoice::query()
                ->open()
                ->whereDate('due_date', '<=', today()->addDays(3))
                ->with(['booking:id,customer_name,customer_phone', 'room:id,code', 'property:id,name'])
                ->orderBy('due_date')
                ->limit(8)
                ->get(),
            'activities' => $this->activities(),
        ]);
    }

    /** Pemasukan terverifikasi + tagihan yang ditandai lunas manual dalam rentang waktu. */
    private function revenueBetween(CarbonInterface $from, CarbonInterface $to): int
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

    /** @return list<array{label: string, value: int, current: bool}> */
    private function revenueChart(): array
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

    /** @return Collection<int, array{icon: string, tone: string, text: string, time: CarbonInterface}> */
    private function activities(): Collection
    {
        $bookings = Booking::query()->with(['property:id,name', 'room:id,code'])->latest()->limit(6)->get()
            ->map(fn (Booking $b) => [
                'icon' => 'calendar-check',
                'tone' => 'bg-brand-50 text-brand-600',
                'text' => 'Pengajuan sewa ' . $b->customer_name . ' — kamar ' . $b->room->code . ' (' . $b->property->name . '), status ' . mb_strtolower($b->status->label()) . '.',
                'time' => $b->created_at,
            ]);

        $payments = Payment::query()->with(['booking:id,customer_name', 'invoice:id,period_start'])->latest()->limit(6)->get()
            ->map(fn (Payment $p) => [
                'icon' => $p->status === PaymentStatus::Verified ? 'check-circle-2' : 'receipt',
                'tone' => $p->status === PaymentStatus::Verified ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600',
                'text' => ($p->invoice ? 'Bukti bayar tagihan ' . $p->invoice->period_start->translatedFormat('F') : 'Pembayaran awal') . ' dari ' . $p->booking->customer_name . ' — ' . mb_strtolower($p->status->label()) . '.',
                'time' => $p->created_at,
            ]);

        return $bookings->concat($payments)->sortByDesc('time')->take(7)->values();
    }
}
