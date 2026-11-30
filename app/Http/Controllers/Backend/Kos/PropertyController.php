<?php

namespace App\Http\Controllers\Backend\Kos;

use App\Enums\BookingStatus;
use App\Enums\PropertyGender;
use App\Exceptions\BookingStateException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Kos\StorePropertyRequest;
use App\Http\Requests\Kos\UpdatePropertyRequest;
use App\Models\Facility;
use App\Models\Property;
use App\Services\PropertyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Kelola properti kos (Kos A, Kos B, ...): data, fasilitas bersama, galeri.
 */
class PropertyController extends Controller
{
    public function __construct(private readonly PropertyService $service) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Property::class);

        return view('backend.kos.properties.index', [
            'properties' => Property::query()
                ->with('images')
                ->withListingStats()
                ->withCount(['roomTypes', 'bookings as open_bookings_count' => fn ($q) => $q->whereIn('status', [
                    BookingStatus::Pending->value, BookingStatus::AwaitingPayment->value, BookingStatus::PaymentReview->value,
                ])])
                ->ordered()
                ->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Property::class);

        return view('backend.kos.properties.form', $this->formData(new Property(['is_published' => true, 'gender_type' => PropertyGender::Mixed])));
    }

    public function store(StorePropertyRequest $request): RedirectResponse
    {
        $property = $this->service->save(
            new Property,
            $request->safe()->except(['facilities', 'photos']),
            array_map('intval', $request->validated('facilities', [])),
            $request->file('photos', []),
        );

        return redirect()->route('properties.show', $property)
            ->with('success', 'Kos "' . $property->name . '" berhasil dibuat. Lanjutkan dengan menambah tipe kamar.');
    }

    /** Ringkasan kos: tipe kamar, unit kamar dan galeri. */
    public function show(Property $property): View
    {
        Gate::authorize('view', $property);

        $property->load([
            'images',
            'facilities',
            'roomTypes' => fn ($q) => $q->withCount(['rooms', 'availableRooms as available_rooms_count'])->with(['facilities', 'images']),
            'rooms' => fn ($q) => $q->with(['roomType', 'currentBooking'])->orderBy('code'),
        ]);

        return view('backend.kos.properties.show', ['property' => $property]);
    }

    public function edit(Property $property): View
    {
        Gate::authorize('update', $property);
        $property->load(['images', 'facilities']);

        return view('backend.kos.properties.form', $this->formData($property));
    }

    public function update(UpdatePropertyRequest $request, Property $property): RedirectResponse
    {
        $this->service->save(
            $property,
            $request->safe()->except(['facilities', 'photos']),
            array_map('intval', $request->validated('facilities', [])),
            $request->file('photos', []),
        );

        return redirect()->route('properties.show', $property)->with('success', 'Data kos diperbarui.');
    }

    public function destroy(Property $property): RedirectResponse
    {
        Gate::authorize('delete', $property);

        try {
            $this->service->delete($property);
        } catch (BookingStateException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('properties.index')->with('success', 'Kos dihapus.');
    }

    /** @return array<string, mixed> */
    private function formData(Property $property): array
    {
        return [
            'property' => $property,
            'genders' => PropertyGender::options(),
            'facilities' => Facility::query()->forProperty()->ordered()->get(),
            'selectedFacilities' => old('facilities', $property->exists ? $property->facilities->modelKeys() : []),
        ];
    }
}
