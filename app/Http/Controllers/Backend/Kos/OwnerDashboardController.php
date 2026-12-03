<?php

namespace App\Http\Controllers\Backend\Kos;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\OwnerSummaryService;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Ringkasan panel "Kelola Kos": KPI, tren pendapatan, tagihan jatuh tempo,
 * dan aktivitas terbaru.
 */
class OwnerDashboardController extends Controller
{
    public function __construct(private readonly OwnerSummaryService $summary) {}

    public function __invoke(): View
    {
        return view('owner.dashboard', [
            'kpi' => $this->summary->kpi(),
            'chart' => $this->summary->revenueChart(),
            'dueSoon' => $this->summary->dueSoon(),
            'activities' => $this->activities(),
        ]);
    }

    /** @return Collection<int, array{icon: string, tone: string, text: string, time: CarbonInterface}> */
    private function activities(): Collection
    {
        $bookings = Booking::query()->with(['property:id,name', 'room:id,code'])->latest()->limit(6)->get()
            ->map(fn (Booking $b) => [
                'icon' => 'calendar-check',
                'tone' => 'bg-brand-50 text-brand-600',
                'text' => 'Pengajuan sewa '.$b->customer_name.' — kamar '.$b->room->code.' ('.$b->property->name.'), status '.mb_strtolower($b->status->label()).'.',
                'time' => $b->created_at,
            ]);

        $payments = Payment::query()->with(['booking:id,customer_name', 'invoice:id,period_start'])->latest()->limit(6)->get()
            ->map(fn (Payment $p) => [
                'icon' => $p->status === PaymentStatus::Verified ? 'check-circle-2' : 'receipt',
                'tone' => $p->status === PaymentStatus::Verified ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600',
                'text' => ($p->invoice ? 'Bukti bayar tagihan '.$p->invoice->period_start->translatedFormat('F') : 'Pembayaran awal').' dari '.$p->booking->customer_name.' — '.mb_strtolower($p->status->label()).'.',
                'time' => $p->created_at,
            ]);

        return $bookings->concat($payments)->sortByDesc('time')->take(7)->values();
    }
}
