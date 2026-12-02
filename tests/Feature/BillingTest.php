<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\InvoiceStatus;
use App\Enums\RoomStatus;
use App\Http\Middleware\ProtectAgainstSpam;
use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Room;
use App\Models\User;
use App\Notifications\InvoiceReminder;
use App\Notifications\OwnerBillingDigest;
use App\Services\BillingService;
use Database\Seeders\FacilitySeeder;
use Database\Seeders\KosDemoSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Tagihan bulanan & pengingat jatuh tempo otomatis.
 */
class BillingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolePermissionSeeder::class, FacilitySeeder::class, KosDemoSeeder::class]);
        Notification::fake();
        Storage::fake('local');
        config(['kos.notification_email' => 'pemilik@example.test', 'kos.reminder_days_before' => '3,1,0']);
    }

    /** Penghuni aktif 3 bulan, bulan pertama sudah dibayar saat pemesanan. */
    private function activeBooking(string $start): Booking
    {
        $room = Room::query()->with('roomType')->where('status', RoomStatus::Available->value)->firstOrFail();
        $room->update(['status' => RoomStatus::Occupied]);

        return Booking::create([
            'code' => 'KS-TEST-' . $room->id,
            'property_id' => $room->property_id,
            'room_type_id' => $room->room_type_id,
            'room_id' => $room->id,
            'customer_name' => 'Penghuni Uji',
            'customer_phone' => '6281200000001',
            'customer_email' => 'penghuni@example.test',
            'start_date' => $start,
            'duration_months' => 3,
            'monthly_price' => 1000000,
            'deposit' => 200000,
            'total_amount' => 1200000,
            'status' => BookingStatus::Active,
        ]);
    }

    public function test_invoices_are_generated_only_for_unpaid_months_within_lookahead(): void
    {
        Carbon::setTestNow('2027-01-28 08:00:00');
        $booking = $this->activeBooking('2027-01-01');

        $created = app(BillingService::class)->generateDue();

        // Bulan Januari dibayar saat pemesanan; Februari (1 Feb) masuk jendela 7 hari; Maret belum.
        $this->assertSame(1, $created);
        $this->assertSame('2027-02-01', $booking->invoices()->first()->due_date->toDateString());

        // Idempoten: dijalankan ulang tidak membuat tagihan ganda.
        $this->assertSame(0, app(BillingService::class)->generateDue());
    }

    public function test_reminders_follow_schedule_and_are_sent_once_per_day(): void
    {
        Carbon::setTestNow('2027-01-29 08:00:00'); // H-3 dari 1 Feb
        $this->activeBooking('2027-01-01');
        $billing = app(BillingService::class);
        $billing->generateDue();

        $this->assertSame(1, $billing->sendScheduledReminders());
        $this->assertSame(0, $billing->sendScheduledReminders(), 'tidak boleh dobel di hari yang sama');
        Notification::assertSentOnDemand(InvoiceReminder::class);

        Carbon::setTestNow('2027-01-30 08:00:00'); // H-2: tidak dijadwalkan
        $this->assertSame(0, $billing->sendScheduledReminders());

        Carbon::setTestNow('2027-02-01 08:00:00'); // hari H
        $this->assertSame(1, $billing->sendScheduledReminders());

        Carbon::setTestNow('2027-02-03 08:00:00'); // terlambat 2 hari (interval default 2)
        $this->assertSame(1, $billing->sendScheduledReminders());
        $this->assertSame(3, Invoice::query()->first()->reminder_count);

        $this->assertTrue($billing->sendOwnerDigest());
        Notification::assertSentOnDemand(OwnerBillingDigest::class);
    }

    public function test_tenant_pays_invoice_and_owner_verifies(): void
    {
        Carbon::setTestNow('2027-01-30 08:00:00');
        $booking = $this->activeBooking('2027-01-01');
        app(BillingService::class)->generateDue();
        $invoice = $booking->invoices()->firstOrFail();

        $this->get(route('invoice.show', $invoice->number))->assertForbidden();
        $this->get($invoice->payUrl())->assertOk()->assertSee($invoice->periodLabel());

        $this->post($invoice->paymentFormUrl(), [
            'payer_name' => 'Penghuni Uji',
            'payment_method' => 'Transfer Bank',
            'amount' => '1.000.000',
            'transferred_at' => '2027-01-30',
            'proof' => UploadedFile::fake()->image('bukti.png'),
            ProtectAgainstSpam::HONEYPOT_FIELD => '',
            ProtectAgainstSpam::TIMESTAMP_FIELD => Crypt::encryptString((string) (time() - 10)),
        ])->assertRedirect();
        $this->assertSame(InvoiceStatus::PaymentReview, $invoice->refresh()->status);

        $owner = User::factory()->create();
        $owner->givePermissionTo('booking.manage');
        $payment = $invoice->payments()->firstOrFail();
        $this->actingAs($owner)->post(route('bookings.payments.verify', [$booking, $payment]))->assertRedirect();

        $this->assertSame(InvoiceStatus::Paid, $invoice->refresh()->status);
        $this->assertSame(BookingStatus::Active, $booking->refresh()->status);
    }

    public function test_owner_can_mark_paid_manually_and_cancel_on_checkout(): void
    {
        Carbon::setTestNow('2027-01-30 08:00:00');
        $booking = $this->activeBooking('2026-12-01');
        app(BillingService::class)->generateDue();
        [$jan, $feb] = $booking->invoices()->orderBy('period_start')->get()->all();

        $owner = User::factory()->create();
        $owner->givePermissionTo('booking.manage');
        $this->actingAs($owner)->post(route('invoices.paid', $jan), ['paid_via' => 'Tunai'])->assertRedirect();
        $this->assertSame(InvoiceStatus::Paid, $jan->refresh()->status);

        $this->actingAs($owner)->post(route('bookings.complete', $booking))->assertRedirect();
        $this->assertSame(InvoiceStatus::Cancelled, $feb->refresh()->status);
    }

    public function test_billing_command_runs(): void
    {
        $this->artisan('billing:run --no-digest')->assertSuccessful();
    }
}
