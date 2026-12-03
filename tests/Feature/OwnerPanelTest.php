<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Facility;
use App\Models\Image;
use App\Models\Property;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use Database\Seeders\DemoBookingSeeder;
use Database\Seeders\DemoPhotoSeeder;
use Database\Seeders\FacilitySeeder;
use Database\Seeders\KosDemoSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Semua halaman panel "Kelola Kos" tampil tanpa error, dan CRUD utama berjalan.
 */
class OwnerPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        Storage::fake('public');
        $this->seed([RolePermissionSeeder::class, FacilitySeeder::class, KosDemoSeeder::class]);
        $this->owner = User::factory()->create();
        $this->owner->assignRole(Role::findByName('Superadmin'));
        $this->seed(DemoBookingSeeder::class);
    }

    public function test_every_owner_page_renders(): void
    {
        $property = Property::query()->firstOrFail();
        $booking = Booking::query()->firstOrFail();

        $pages = [
            route('owner.dashboard'),
            route('properties.index'),
            route('properties.create'),
            route('properties.show', $property),
            route('properties.edit', $property),
            route('room-types.index'),
            route('room-types.create'),
            route('room-types.edit', RoomType::query()->firstOrFail()),
            route('rooms.index'),
            route('rooms.index', ['status' => 'occupied']),
            route('rooms.create'),
            route('rooms.edit', Room::query()->firstOrFail()),
            route('facilities.index'),
            route('facilities.edit', Facility::query()->firstOrFail()),
            route('bookings.index'),
            route('bookings.index', ['status' => 'pending', 'q' => 'a']),
            route('bookings.show', $booking),
            route('invoices.index'),
            route('invoices.index', ['status' => 'all']),
            route('kos-settings.edit'),
        ];

        foreach ($pages as $url) {
            $this->actingAs($this->owner)->get($url)->assertOk();
        }
    }

    public function test_owner_creates_property_room_type_and_generates_rooms(): void
    {
        $this->actingAs($this->owner)->post(route('properties.store'), [
            'name' => 'Kos Anggrek',
            'gender_type' => 'campur',
            'address' => 'Jl. Anggrek 1',
            'city' => 'Malang',
            'is_published' => '1',
            'facilities' => [Facility::query()->firstOrFail()->id],
            'photos' => [UploadedFile::fake()->image('depan.jpg', 800, 600)],
        ])->assertRedirect();

        $property = Property::query()->where('name', 'Kos Anggrek')->firstOrFail();
        $this->assertSame('kos-anggrek', $property->slug);
        $this->assertCount(1, $property->images);

        $this->actingAs($this->owner)->post(route('room-types.store'), [
            'property_id' => $property->id,
            'name' => 'Kamar Ekonomi',
            'capacity' => 1,
            'price_monthly' => '800.000',
            'generate_count' => 3,
            'generate_prefix' => 'E-',
        ])->assertRedirect();

        $this->assertSame(['E-01', 'E-02', 'E-03'], $property->rooms()->orderBy('code')->pluck('code')->all());
        $this->assertSame(800000, $property->roomTypes()->first()->price_monthly);
        $this->get(route('kos.show', 'kos-anggrek'))->assertOk()->assertSee('E-02');
    }

    public function test_demo_photo_seeder_attaches_licensed_photos_once(): void
    {
        $this->seed(DemoPhotoSeeder::class);
        $this->seed(DemoPhotoSeeder::class);

        $this->assertSame(18, Image::query()->count());
        $this->assertStringContainsString('Wikimedia Commons', (string) Image::query()->value('caption'));
        Storage::disk('public')->assertExists(Image::query()->value('path'));
    }

    public function test_settings_can_be_updated(): void
    {
        $this->actingAs($this->owner)->put(route('kos-settings.update'), [
            'whatsapp' => '0812-1111-2222',
            'notification_email' => 'pemilik@example.test',
            'payment_instructions' => 'BCA 123',
            'payment_scheme' => 'first_month',
            'payment_deadline_hours' => 24,
            'min_duration_months' => 1,
            'max_duration_months' => 12,
            'hero_title' => 'Kos nyaman',
            'hero_subtitle' => 'Sewa mudah',
            'invoice_lookahead_days' => 5,
            'reminder_days_before' => '3, 1, 0',
            'overdue_reminder_every_days' => 2,
            'overdue_max_reminders' => 4,
            'owner_daily_digest' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('6281211112222', \App\Support\KosSettings::get('whatsapp'));
        $this->assertSame(5, \App\Support\KosSettings::get('invoice_lookahead_days'));
    }
}
