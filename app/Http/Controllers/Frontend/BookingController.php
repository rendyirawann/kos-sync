<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StoreBookingRequest;
use App\Models\Property;
use App\Models\Room;
use App\Services\BookingService;
use App\Support\KosSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Form pengajuan sewa kamar oleh calon penyewa.
 */
class BookingController extends Controller
{
    public function __construct(private readonly BookingService $service) {}

    public function create(Request $request, Property $property): View
    {
        abort_unless($property->is_published, 404);

        $property->load(['roomTypes' => fn ($q) => $q->with('availableRooms')->withCount(['availableRooms as available_rooms_count'])]);

        $selectedRoomId = (int) old('room_id', (string) $request->integer('kamar'));

        return view('frontend.booking', [
            'property' => $property,
            'selectedRoomId' => $selectedRoomId ?: null,
            'minDuration' => (int) KosSettings::get('min_duration_months'),
            'maxDuration' => (int) KosSettings::get('max_duration_months'),
            'paymentScheme' => KosSettings::get('payment_scheme'),
            'maxStartDate' => now()->addDays((int) config('kos.max_start_days_ahead'))->toDateString(),
        ]);
    }

    public function store(StoreBookingRequest $request, Property $property): RedirectResponse
    {
        abort_unless($property->is_published, 404);

        $room = Room::query()->where('property_id', $property->getKey())->findOrFail($request->integer('room_id'));

        $booking = $this->service->submit($room, $request->safe()->except(['room_id', 'agree', 'cf-turnstile-response']), $request->ip());

        return redirect()->to($booking->trackingUrl())
            ->with('booking_created', true)
            ->with('success', 'Pengajuan sewa terkirim! Simpan kode pesanan Anda: '.$booking->code);
    }
}
