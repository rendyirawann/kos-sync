<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\InvoiceStatus;
use App\Enums\RoomStatus;
use App\Models\Booking;
use App\Models\Room;
use App\Services\BillingService;
use Database\Seeders\FacilitySeeder;
use Database\Seeders\KosDemoSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * API publik /api/v1 untuk aplikasi mobile.
 */
class MobileApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolePermissionSeeder::class, FacilitySeeder::class, KosDemoSeeder::class]);
        Notification::fake();
        Storage::fake('local');
    }

    /** @return array<string, mixed> */
    private function bookingPayload(Room $room): array
    {
        return [
            'room_id' => $room->id,
            'customer_name' => 'Rani Lestari',
            'customer_phone' => '0812-9999-0001',
            'customer_email' => 'rani@example.test',
            'start_date' => now()->addDays(3)->toDateString(),
            'duration_months' => 2,
            'agree' => true,
        ];
    }

    public function test_config_and_property_listing(): void
    {
        $this->getJson('/api/v1/config')->assertOk()->assertJsonPath('success', true)->assertJsonStructure(['data' => ['app_name', 'payment_methods', 'genders']]);

        $this->getJson('/api/v1/properties')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure(['data' => [['slug', 'name', 'gender' => ['value', 'label'], 'min_price', 'available_rooms', 'facilities']]]);

        $this->getJson('/api/v1/properties?gender=putri')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'kos-melati');
        $this->getJson('/api/v1/properties?q=kenanga')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/properties?gender=salah')->assertStatus(422)->assertJsonStructure(['status', 'message', 'errors' => ['gender']]);
    }

    public function test_property_detail_includes_room_types_and_available_rooms(): void
    {
        $this->getJson('/api/v1/properties/kos-melati')
            ->assertOk()
            ->assertJsonStructure(['data' => ['description', 'rules', 'room_types' => [['name', 'price_monthly', 'available_rooms' => [['id', 'code']]]]]]);

        $this->getJson('/api/v1/properties/tidak-ada')->assertNotFound()->assertJsonPath('status', 'error');
    }

    public function test_tenant_books_looks_up_and_pays_via_api(): void
    {
        $room = Room::query()->where('status', RoomStatus::Available->value)->firstOrFail();
        $slug = $room->property()->value('slug');

        $code = $this->postJson("/api/v1/properties/{$slug}/bookings", $this->bookingPayload($room))
            ->assertCreated()
            ->assertJsonPath('data.status.value', 'pending')
            ->json('data.code');

        $this->postJson('/api/v1/bookings/lookup', ['code' => $code, 'phone' => '081299990001'])->assertOk()->assertJsonPath('data.code', $code);
        $this->postJson('/api/v1/bookings/lookup', ['code' => $code, 'phone' => '081200000000'])->assertStatus(422)->assertJsonValidationErrors('code');

        // Belum dikonfirmasi pemilik → pembayaran ditolak dengan pesan jelas.
        $this->postJson("/api/v1/bookings/{$code}/payments", [
            'phone' => '081299990001', 'payer_name' => 'Rani', 'payment_method' => 'Transfer Bank',
            'amount' => '500000', 'transferred_at' => now()->toDateString(), 'proof' => UploadedFile::fake()->image('b.jpg'),
        ])->assertStatus(422)->assertJsonValidationErrors('payment');

        Booking::query()->where('code', $code)->update(['status' => BookingStatus::AwaitingPayment]);

        $this->postJson("/api/v1/bookings/{$code}/payments", [
            'phone' => '081299990001', 'payer_name' => 'Rani', 'payment_method' => 'Transfer Bank',
            'amount' => '500.000', 'transferred_at' => now()->toDateString(), 'proof' => UploadedFile::fake()->image('b.jpg'),
        ])->assertCreated()->assertJsonPath('data.status.value', 'payment_review');
    }

    public function test_invoice_payment_requires_matching_phone(): void
    {
        Carbon::setTestNow('2027-01-30 08:00:00');
        $room = Room::query()->with('roomType')->firstOrFail();
        $booking = Booking::factory()->create([
            'room_id' => $room->id, 'property_id' => $room->property_id, 'room_type_id' => $room->room_type_id,
            'customer_phone' => '6281299990002', 'start_date' => '2027-01-01', 'duration_months' => 3,
            'monthly_price' => 1000000, 'deposit' => 0, 'total_amount' => 1000000, 'status' => BookingStatus::Active,
        ]);
        app(BillingService::class)->generateFor($booking);
        $invoice = $booking->invoices()->firstOrFail();

        $payload = ['payer_name' => 'Penghuni', 'payment_method' => 'Transfer Bank', 'amount' => '1000000', 'transferred_at' => '2027-01-30', 'proof' => UploadedFile::fake()->image('b.jpg')];

        $this->postJson("/api/v1/invoices/{$invoice->number}/payments", ['phone' => '081200000000'] + $payload)->assertStatus(422)->assertJsonValidationErrors('phone');
        $this->postJson("/api/v1/invoices/{$invoice->number}/payments", ['phone' => '081299990002'] + $payload)->assertCreated();
        $this->assertSame(InvoiceStatus::PaymentReview, $invoice->refresh()->status);
    }
}
