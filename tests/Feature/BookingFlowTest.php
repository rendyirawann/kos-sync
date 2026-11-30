<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\RoomStatus;
use App\Http\Middleware\ProtectAgainstSpam;
use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use App\Notifications\BookingStatusChanged;
use App\Notifications\OwnerBookingAlert;
use Database\Seeders\FacilitySeeder;
use Database\Seeders\KosDemoSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Alur bisnis utama: pengajuan sewa → konfirmasi → form pembayaran → verifikasi → selesai.
 */
class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolePermissionSeeder::class, FacilitySeeder::class, KosDemoSeeder::class]);
        Notification::fake();
        Storage::fake('local');
        config(['kos.whatsapp' => '6281200000000', 'kos.notification_email' => 'pemilik@example.test']);
    }

    /** @return array<string, string> */
    private function antiSpam(): array
    {
        return [
            ProtectAgainstSpam::HONEYPOT_FIELD => '',
            ProtectAgainstSpam::TIMESTAMP_FIELD => Crypt::encryptString((string) (time() - 10)),
        ];
    }

    private function availableRoom(): Room
    {
        return Room::query()->with('property')->where('status', RoomStatus::Available->value)->firstOrFail();
    }

    /** @return array<string, mixed> */
    private function bookingPayload(Room $room): array
    {
        return [
            'room_id' => $room->id,
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '0812-3456-7890',
            'customer_email' => 'budi@example.test',
            'start_date' => now()->addDays(5)->toDateString(),
            'duration_months' => 3,
            'agree' => '1',
        ] + $this->antiSpam();
    }

    public function test_landing_and_property_pages_show_available_rooms(): void
    {
        $room = $this->availableRoom();

        $this->get('/')->assertOk()->assertSee($room->property->name)->assertSee('kamar tersedia');
        $this->get(route('kos.show', $room->property->slug))->assertOk()->assertSee($room->code);
        $this->get(route('kos.booking.create', ['property' => $room->property->slug, 'kamar' => $room->id]))->assertOk();
    }

    public function test_full_booking_lifecycle(): void
    {
        $room = $this->availableRoom();

        // 1. Calon penyewa mengajukan sewa.
        $response = $this->post(route('kos.booking.store', $room->property->slug), $this->bookingPayload($room));
        $booking = Booking::query()->firstOrFail();
        $response->assertRedirect();
        $this->assertSame(BookingStatus::Pending, $booking->status);
        $this->assertSame('6281234567890', $booking->customer_phone);
        Notification::assertSentOnDemand(BookingStatusChanged::class);
        Notification::assertSentOnDemand(OwnerBookingAlert::class);

        // Halaman status hanya bisa dibuka dengan signed URL.
        $this->get(route('booking.track', $booking->code))->assertForbidden();
        $this->get($booking->trackingUrl())->assertOk()->assertSee($booking->code)->assertSee('wa.me');

        // 2. Pemilik mengonfirmasi → kamar ditahan.
        $owner = User::factory()->create();
        $owner->givePermissionTo('booking.manage');
        $this->actingAs($owner)->post(route('bookings.confirm', $booking))->assertRedirect();
        $this->assertSame(BookingStatus::AwaitingPayment, $booking->refresh()->status);
        $this->assertSame(RoomStatus::Reserved, $room->refresh()->status);
        auth()->logout();

        // 3. Penyewa mengisi form konfirmasi pembayaran.
        $this->post($booking->paymentUrl(), [
            'payer_name' => 'Budi Santoso',
            'payment_method' => 'Transfer Bank',
            'amount' => number_format($booking->total_amount, 0, ',', '.'),
            'transferred_at' => now()->toDateString(),
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ] + $this->antiSpam())->assertRedirect();
        $this->assertSame(BookingStatus::PaymentReview, $booking->refresh()->status);
        $payment = $booking->payments()->firstOrFail();
        Storage::disk('local')->assertExists($payment->proof_path);

        // 4. Pemilik memverifikasi → aktif, kamar terisi.
        $this->actingAs($owner)->get(route('bookings.payments.proof', [$booking, $payment]))->assertOk();
        $this->actingAs($owner)->post(route('bookings.payments.verify', [$booking, $payment]))->assertRedirect();
        $this->assertSame(BookingStatus::Active, $booking->refresh()->status);
        $this->assertSame(RoomStatus::Occupied, $room->refresh()->status);

        // 5. Selesai sewa → kamar kembali tersedia.
        $this->actingAs($owner)->post(route('bookings.complete', $booking))->assertRedirect();
        $this->assertSame(BookingStatus::Completed, $booking->refresh()->status);
        $this->assertSame(RoomStatus::Available, $room->refresh()->status);
    }

    public function test_confirming_one_booking_rejects_other_pending_requests_for_same_room(): void
    {
        $room = $this->availableRoom();
        $this->post(route('kos.booking.store', $room->property->slug), $this->bookingPayload($room));
        $this->post(route('kos.booking.store', $room->property->slug), ['customer_email' => 'lain@example.test'] + $this->bookingPayload($room));
        [$first, $second] = Booking::query()->orderBy('id')->get()->all();

        $owner = User::factory()->create();
        $owner->givePermissionTo('booking.manage');
        $this->actingAs($owner)->post(route('bookings.confirm', $first));

        $this->assertSame(BookingStatus::Rejected, $second->refresh()->status);
    }

    public function test_unavailable_room_cannot_be_booked(): void
    {
        $room = $this->availableRoom();
        $room->update(['status' => RoomStatus::Occupied]);

        $this->from(route('kos.booking.create', $room->property->slug))
            ->post(route('kos.booking.store', $room->property->slug), $this->bookingPayload($room))
            ->assertSessionHasErrors('room_id');
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_honeypot_silently_rejects_bots(): void
    {
        $room = $this->availableRoom();

        $this->post(route('kos.booking.store', $room->property->slug), [ProtectAgainstSpam::HONEYPOT_FIELD => 'http://spam.test'] + $this->bookingPayload($room))
            ->assertRedirect();
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_booking_validation_messages_are_indonesian(): void
    {
        $room = $this->availableRoom();

        $this->post(route('kos.booking.store', $room->property->slug), ['customer_phone' => '123'] + $this->antiSpam())
            ->assertSessionHasErrors(['room_id', 'customer_name', 'customer_phone', 'customer_email', 'start_date', 'agree']);

        $this->postJson(route('kos.booking.store', $room->property->slug), $this->antiSpam())
            ->assertStatus(422)
            ->assertJsonValidationErrors(['customer_name']);
    }

    public function test_guest_and_unauthorized_users_cannot_manage_bookings(): void
    {
        $this->get(route('bookings.index'))->assertRedirect(route('login'));

        $user = User::factory()->create();
        $this->actingAs($user)->get(route('bookings.index'))->assertForbidden();
        $this->actingAs($user)->get(route('properties.index'))->assertForbidden();
    }
}
