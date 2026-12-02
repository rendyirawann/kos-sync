<?php

namespace App\Http\Controllers\Frontend;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\RoomStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Room;
use App\Support\KosSettings;
use App\Support\WhatsApp;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/**
 * Landing page: daftar kos yang dipublikasikan beserta jumlah kamar tersedia,
 * plus ringkasan angka untuk ilustrasi dashboard pemilik.
 */
class HomeController extends Controller
{
    public function __invoke(): View
    {
        $properties = Property::query()
            ->published()
            ->with(['images', 'facilities', 'roomTypes.facilities'])
            ->withListingStats()
            ->ordered()
            ->get();

        $publishedIds = $properties->modelKeys();

        return view('frontend.home', [
            'properties' => $properties,
            'stats' => [
                'properties' => $properties->count(),
                'available' => Room::query()->whereIn('property_id', $publishedIds)->where('status', RoomStatus::Available->value)->count(),
                'cities' => $properties->pluck('city')->unique()->count(),
                'min_price' => $properties->min('room_types_min_price_monthly'),
            ],
            'owner' => $this->ownerSnapshot(),
            'heroTitle' => (string) KosSettings::get('hero_title'),
            'heroSubtitle' => (string) KosSettings::get('hero_subtitle'),
            'testimonials' => config('kos.testimonials', []),
            'waLink' => WhatsApp::link(WhatsApp::ownerNumber(), 'Halo, saya ingin bertanya tentang kamar kos yang tersedia.'),
        ]);
    }

    /**
     * Angka agregat (tanpa data pribadi) untuk mockup dashboard pemilik. Dicache 5 menit.
     *
     * @return array{rooms: int, occupied: int, pending: int, revenue: int}
     */
    private function ownerSnapshot(): array
    {
        return Cache::remember('home.owner-snapshot', 300, fn (): array => [
            'rooms' => Room::query()->count(),
            'occupied' => Room::query()->where('status', RoomStatus::Occupied->value)->count(),
            'pending' => Booking::query()->where('status', BookingStatus::Pending->value)->count(),
            'revenue' => (int) Payment::query()
                ->where('status', PaymentStatus::Verified->value)
                ->where('reviewed_at', '>=', now()->startOfMonth())
                ->sum('amount'),
        ]);
    }
}
