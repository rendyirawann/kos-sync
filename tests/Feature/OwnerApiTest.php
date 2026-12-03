<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\InvoiceStatus;
use App\Enums\RoomStatus;
use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use App\Services\BillingService;
use Database\Seeders\FacilitySeeder;
use Database\Seeders\KosDemoSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * API pemilik kos untuk aplikasi mobile (token Sanctum, /api/v1/owner/*).
 */
class OwnerApiTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolePermissionSeeder::class, FacilitySeeder::class, KosDemoSeeder::class]);
        Notification::fake();
        Storage::fake('local');

        $this->owner = User::factory()->create(['email' => 'pemilik@example.test', 'password' => 'Rahasia#2026']);
        $this->owner->assignRole(Role::findByName('Superadmin'));
    }

    private function login(): string
    {
        return $this->postJson('/api/v1/auth/login', ['email' => 'pemilik@example.test', 'password' => 'Rahasia#2026', 'device_name' => 'Test'])
            ->assertOk()
            ->assertJsonStructure(['data' => ['token', 'token_type', 'user' => ['name', 'email', 'roles']]])
            ->json('data.token');
    }

    /** @return array<string, string> */
    private function bearer(string $token): array
    {
        return ['Authorization' => 'Bearer '.$token];
    }

    public function test_login_rejects_wrong_password_non_owner_and_banned_accounts(): void
    {
        $this->postJson('/api/v1/auth/login', ['email' => 'pemilik@example.test', 'password' => 'salah'])
            ->assertStatus(422)->assertJsonValidationErrors('email');

        User::factory()->create(['email' => 'biasa@example.test', 'password' => 'Rahasia#2026']);
        $this->postJson('/api/v1/auth/login', ['email' => 'biasa@example.test', 'password' => 'Rahasia#2026'])
            ->assertStatus(422)->assertJsonPath('errors.email.0', 'Akun ini tidak memiliki akses pengelola kos.');

        $this->owner->forceFill(['is_active' => false])->save();
        $this->postJson('/api/v1/auth/login', ['email' => 'pemilik@example.test', 'password' => 'Rahasia#2026'])
            ->assertStatus(422)->assertJsonValidationErrors('email');
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_owner_endpoints_require_a_valid_owner_token(): void
    {
        $this->getJson('/api/v1/owner/dashboard')->assertUnauthorized();

        // Token tanpa ability "owner" (mis. dibuat untuk keperluan lain) ditolak.
        $other = $this->owner->createToken('lain', ['read'])->plainTextToken;
        $this->getJson('/api/v1/owner/dashboard', $this->bearer($other))->assertForbidden();

        $this->app['auth']->forgetGuards();
        $token = $this->login();
        $this->getJson('/api/v1/owner/dashboard', $this->bearer($token))
            ->assertOk()
            ->assertJsonStructure(['data' => ['kpi' => ['revenue', 'occupancy', 'pending_bookings', 'overdue_count'], 'chart', 'due_soon']]);
    }

    public function test_logout_and_deactivation_revoke_the_token(): void
    {
        $token = $this->login();
        $this->postJson('/api/v1/auth/logout', [], $this->bearer($token))->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $token = $this->login();
        $this->owner->forceFill(['banned_at' => now()])->save();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/auth/me', $this->bearer($token))->assertForbidden();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_owner_confirms_booking_and_verifies_payment_from_the_app(): void
    {
        $room = Room::query()->where('status', RoomStatus::Available->value)->firstOrFail();
        $slug = $room->property()->value('slug');

        $code = $this->postJson("/api/v1/properties/{$slug}/bookings", [
            'room_id' => $room->id, 'customer_name' => 'Rani Lestari', 'customer_phone' => '081299990001',
            'customer_email' => 'rani@example.test', 'start_date' => now()->addDays(3)->toDateString(),
            'duration_months' => 2, 'agree' => true,
        ])->assertCreated()->json('data.code');

        $auth = $this->bearer($this->login());

        $this->getJson('/api/v1/owner/bookings?status=pending', $auth)
            ->assertOk()->assertJsonPath('data.0.code', $code)->assertJsonPath('data.0.actions.confirm', true);
        $this->getJson('/api/v1/owner/bookings?status=salah', $auth)->assertStatus(422);

        $this->postJson("/api/v1/owner/bookings/{$code}/confirm", [], $auth)
            ->assertOk()->assertJsonPath('data.status.value', 'awaiting_payment');
        // Konfirmasi dua kali → pesan status yang jelas, bukan 500.
        $this->postJson("/api/v1/owner/bookings/{$code}/confirm", [], $auth)->assertStatus(422)->assertJsonValidationErrors('action');

        $this->postJson("/api/v1/bookings/{$code}/payments", [
            'phone' => '081299990001', 'payer_name' => 'Rani', 'payment_method' => 'Transfer Bank',
            'amount' => '500000', 'transferred_at' => now()->toDateString(), 'proof' => UploadedFile::fake()->image('b.jpg'),
        ])->assertCreated();

        $payment = $this->getJson("/api/v1/owner/bookings/{$code}", $auth)->assertOk()->json('data.payments.0');
        $this->assertTrue($payment['is_pending']);
        $this->get($payment['proof_url'], $auth)->assertOk();
        $this->app['auth']->forgetGuards();
        $this->getJson($payment['proof_url'])->assertUnauthorized();

        // Menolak bukti wajib memberi alasan.
        $this->postJson("/api/v1/owner/bookings/{$code}/payments/{$payment['id']}/reject", [], $auth)
            ->assertStatus(422)->assertJsonValidationErrors('note');

        $this->postJson("/api/v1/owner/bookings/{$code}/payments/{$payment['id']}/verify", [], $auth)
            ->assertOk()->assertJsonPath('data.status.value', 'active');
        $this->assertSame(BookingStatus::Active, Booking::query()->where('code', $code)->value('status'));
    }

    public function test_payment_must_belong_to_the_booking_in_the_url(): void
    {
        $auth = $this->bearer($this->login());
        [$first, $second] = Booking::factory()->count(2)->create(['status' => BookingStatus::PaymentReview]);
        $payment = $second->payments()->create([
            'payer_name' => 'X', 'payment_method' => 'Transfer Bank', 'amount' => 1000, 'transferred_at' => now(), 'status' => 'pending',
        ]);

        $this->postJson("/api/v1/owner/bookings/{$first->code}/payments/{$payment->id}/verify", [], $auth)->assertNotFound();
    }

    public function test_owner_lists_marks_paid_and_reminds_invoices(): void
    {
        Carbon::setTestNow('2027-01-30 08:00:00');
        $room = Room::query()->firstOrFail();
        $booking = Booking::factory()->create([
            'room_id' => $room->id, 'property_id' => $room->property_id, 'room_type_id' => $room->room_type_id,
            'customer_phone' => '6281299990002', 'customer_email' => 'penghuni@example.test', 'start_date' => '2027-01-01',
            'duration_months' => 3, 'monthly_price' => 1000000, 'deposit' => 0, 'total_amount' => 1000000, 'status' => BookingStatus::Active,
        ]);
        app(BillingService::class)->generateFor($booking);
        $invoice = $booking->invoices()->firstOrFail();
        $auth = $this->bearer($this->login());

        $this->getJson('/api/v1/owner/invoices', $auth)
            ->assertOk()
            ->assertJsonPath('data.0.number', $invoice->number)
            ->assertJsonStructure(['data' => [['whatsapp_reminder_url', 'customer_name', 'status' => ['label', 'tone']]], 'meta' => ['counts']]);

        $this->postJson("/api/v1/owner/invoices/{$invoice->number}/remind", [], $auth)->assertOk();

        $this->postJson("/api/v1/owner/invoices/{$invoice->number}/mark-paid", ['paid_via' => 'Bitcoin'], $auth)
            ->assertStatus(422)->assertJsonValidationErrors('paid_via');
        $this->postJson("/api/v1/owner/invoices/{$invoice->number}/mark-paid", ['paid_via' => 'Tunai'], $auth)
            ->assertOk()->assertJsonPath('data.status.value', 'paid');
        $this->assertSame(InvoiceStatus::Paid, $invoice->refresh()->status);

        $this->postJson("/api/v1/owner/invoices/{$invoice->number}/remind", [], $auth)->assertStatus(422)->assertJsonValidationErrors('action');
    }
}
