<?php

namespace App\Http\Controllers\Backend\Kos;

use App\Exceptions\BookingStateException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Kos\StoreRoomTypeRequest;
use App\Http\Requests\Kos\UpdateRoomTypeRequest;
use App\Models\Facility;
use App\Models\Property;
use App\Models\RoomType;
use App\Services\RoomTypeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Kelola tipe kamar per kos: harga, ukuran, kapasitas, fasilitas, foto.
 */
class RoomTypeController extends Controller
{
    public function __construct(private readonly RoomTypeService $service) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', RoomType::class);

        $propertyId = $request->integer('property') ?: null;

        return view('backend.kos.room_types.index', [
            'roomTypes' => RoomType::query()
                ->with(['property', 'facilities', 'images'])
                ->withCount(['rooms', 'availableRooms as available_rooms_count'])
                ->when($propertyId, fn ($q) => $q->where('property_id', $propertyId))
                ->orderBy('property_id')->orderBy('sort_order')->orderBy('price_monthly')
                ->get(),
            'properties' => Property::query()->ordered()->get(['id', 'name']),
            'propertyId' => $propertyId,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', RoomType::class);

        return view('backend.kos.room_types.form', $this->formData(new RoomType([
            'property_id' => $request->integer('property') ?: null,
            'capacity' => 1,
        ])));
    }

    public function store(StoreRoomTypeRequest $request): RedirectResponse
    {
        $data = $request->safe()->only(['property_id', 'name', 'description', 'size', 'capacity', 'price_monthly', 'deposit', 'sort_order']);
        $data['deposit'] ??= 0;
        $data['sort_order'] ??= 0;

        $roomType = $this->service->save(
            new RoomType,
            $data,
            array_map('intval', $request->validated('facilities', [])),
            $request->file('photos', []),
            [
                'count' => $request->validated('generate_count'),
                'prefix' => $request->validated('generate_prefix'),
                'floor' => $request->validated('generate_floor'),
            ],
        );

        return redirect()->route('properties.show', $roomType->property_id)
            ->with('success', 'Tipe kamar "' . $roomType->name . '" ditambahkan.');
    }

    public function edit(RoomType $roomType): View
    {
        Gate::authorize('update', $roomType);
        $roomType->load(['images', 'facilities']);

        return view('backend.kos.room_types.form', $this->formData($roomType));
    }

    public function update(UpdateRoomTypeRequest $request, RoomType $roomType): RedirectResponse
    {
        $data = $request->safe()->only(['property_id', 'name', 'description', 'size', 'capacity', 'price_monthly', 'deposit', 'sort_order']);
        $data['deposit'] ??= 0;
        $data['sort_order'] ??= 0;

        $this->service->save(
            $roomType,
            $data,
            array_map('intval', $request->validated('facilities', [])),
            $request->file('photos', []),
            [
                'count' => $request->validated('generate_count'),
                'prefix' => $request->validated('generate_prefix'),
                'floor' => $request->validated('generate_floor'),
            ],
        );

        return redirect()->route('properties.show', $roomType->property_id)->with('success', 'Tipe kamar diperbarui.');
    }

    public function destroy(RoomType $roomType): RedirectResponse
    {
        Gate::authorize('delete', $roomType);

        try {
            $this->service->delete($roomType);
        } catch (BookingStateException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('properties.show', $roomType->property_id)->with('success', 'Tipe kamar dihapus.');
    }

    /** @return array<string, mixed> */
    private function formData(RoomType $roomType): array
    {
        return [
            'roomType' => $roomType,
            'properties' => Property::query()->ordered()->get(['id', 'name']),
            'facilities' => Facility::query()->forRoom()->ordered()->get(),
            'selectedFacilities' => old('facilities', $roomType->exists ? $roomType->facilities->modelKeys() : []),
        ];
    }
}
