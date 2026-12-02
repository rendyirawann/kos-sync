<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Enums\RoomStatus;
use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Room;
use App\Models\User;
use App\Services\BillingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Contoh pemesanan (tanpa mengirim email/WA) supaya dashboard & landing page
 * terlihat hidup saat demo. Hanya untuk environment local.
 */
class DemoBookingSeeder extends Seeder
{
    public function run(): void
    {
        if (Booking::query()->exists()) {
            $this->command->info('Pemesanan sudah ada, demo pemesanan dilewati.');

            return;
        }

        /** @var list<array{0: string, 1: string, 2: BookingStatus, 3: RoomStatus|null, 4: bool, 5: \Illuminate\Support\Carbon}> $samples */
        $samples = [
            // [kode kamar, nama, status booking, status kamar, bayar?, mulai sewa]
            ['K-01', 'Rizky Maulana', BookingStatus::Active, RoomStatus::Occupied, true, now()->subMonthsNoOverflow(2)->subDays(5)],
            ['K-02', 'Fajar Nugroho', BookingStatus::Active, RoomStatus::Occupied, true, now()->subMonthNoOverflow()->addDays(2)],
            ['B-01', 'Nadia Putri', BookingStatus::Active, RoomStatus::Occupied, true, now()->subMonthNoOverflow()->subDay()],
            ['A-02', 'Salsa Ramadhani', BookingStatus::AwaitingPayment, RoomStatus::Reserved, false, now()->addDays(4)],
            ['V-01', 'Dimas Pratama', BookingStatus::Pending, null, false, now()->addDays(8)],
            ['A-01', 'Ayu Lestari', BookingStatus::Pending, null, false, now()->addDays(10)],
        ];

        foreach ($samples as $i => [$code, $name, $status, $roomStatus, $paid, $start]) {
            $room = Room::query()->with('roomType')->where('code', $code)->first();

            if ($room === null) {
                continue;
            }

            $monthly = $room->monthlyPrice();
            $deposit = $room->roomType->deposit;

            $booking = Booking::create([
                'code' => 'KS-'.now()->subDays(6 - $i)->format('ymd').'-'.Str::upper(Str::random(5)),
                'property_id' => $room->property_id,
                'room_type_id' => $room->room_type_id,
                'room_id' => $room->id,
                'customer_name' => $name,
                'customer_phone' => '62812000000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'customer_email' => Str::slug($name, '.').'@example.test',
                'start_date' => $start->toDateString(),
                'duration_months' => [6, 12, 3, 6, 1, 3][$i],
                'monthly_price' => $monthly,
                'deposit' => $deposit,
                'total_amount' => $monthly + $deposit,
                'status' => $status,
                'confirmed_at' => $status !== BookingStatus::Pending ? now()->subDays(3) : null,
                'payment_due_at' => $status === BookingStatus::AwaitingPayment ? now()->addHours(20) : null,
                'paid_at' => $paid ? now()->subDays(2) : null,
            ]);

            if ($paid) {
                $booking->payments()->create([
                    'payer_name' => $name,
                    'payment_method' => 'Transfer Bank',
                    'amount' => $monthly + $deposit,
                    'transferred_at' => now()->subDays(2)->toDateString(),
                    'status' => PaymentStatus::Verified,
                    'reviewed_at' => now()->subDays(2),
                ]);
            }

            if ($roomStatus instanceof RoomStatus) {
                $room->update(['status' => $roomStatus]);
            }
        }

        // Tagihan bulanan untuk penghuni aktif + variasi status untuk demo.
        $billing = app(BillingService::class);
        $billing->generateDue();

        $owner = User::query()->first();
        Invoice::query()->whereHas('booking', fn ($q) => $q->where('customer_name', 'Rizky Maulana'))
            ->orderBy('period_start')->limit(1)->get()
            ->each(fn (Invoice $invoice) => $owner ? $billing->markPaid($invoice, $owner, 'Transfer Bank') : null);
        Invoice::query()->whereHas('booking', fn ($q) => $q->where('customer_name', 'Nadia Putri'))->get()
            ->each(fn (Invoice $invoice) => $invoice->update(['status' => InvoiceStatus::Paid, 'paid_at' => now()->subDay(), 'paid_via' => 'Transfer Bank']));

        $this->command->info('Contoh pemesanan & tagihan dibuat.');
    }
}
