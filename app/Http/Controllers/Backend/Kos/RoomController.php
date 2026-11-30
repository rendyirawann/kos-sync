<?php

namespace App\Http\Controllers\Backend\Kos;

use App\Enums\RoomStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Kos\StoreRoomRequest;
use App\Http\Requests\Kos\UpdateRoomRequest;
use App\Models\Property;
use App\Models\Room;
use App\Models\RoomType;
use App\Support\ActivityRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Kelola unit kamar dan statusnya (tersedia/dipesan/terisi/perbaikan).
 */
class RoomController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Room::class);

        $filters = $request->validate([
            'property' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::enum(RoomStatus::class)],
        ]);

        return view('backend.kos.rooms.index', [
            'rooms' => Room::query()
                ->with(['property', 'roomType', 'currentBooking'])
                ->when($filters['property'] ?? null, fn ($q, $id) => $q->where('property_id', $id))
                ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
                ->orderBy('property_id')->orderBy('code')
                ->paginate(50)
                ->withQueryString(),
            'properties' => Property::query()->ordered()->get(['id', 'name']),
            'statuses' => RoomStatus::options(),
            'filters' => $filters,
            'summary' => Room::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Room::class);

        return view('backend.kos.rooms.form', $this->formData(new Room([
            'room_type_id' => $request->integer('room_type') ?: null,
            'status' => RoomStatus::Available,
        ])));
    }

    public function store(StoreRoomRequest $request): RedirectResponse
    {
        $room = Room::create($request->validated());
        ActivityRecorder::created('kamar', 'Menambah kamar ' . $room->code, $room->only(['code', 'room_type_id', 'status']), $room);

        return redirect()->route('properties.show', $room->property_id)->with('success', 'Kamar ' . $room->code . ' ditambahkan.');
    }

    public function edit(Room $room): View
    {
        Gate::authorize('update', $room);

        return view('backend.kos.rooms.form', $this->formData($room));
    }

    public function update(UpdateRoomRequest $request, Room $room): RedirectResponse
    {
        $before = $room->only(['code', 'room_type_id', 'status', 'price_override', 'floor', 'notes']);
        $room->update($request->validated());
        ActivityRecorder::updated('kamar', 'Mengubah kamar ' . $room->code, $before, $room->only(array_keys($before)), $room);

        return redirect()->route('properties.show', $room->property_id)->with('success', 'Kamar ' . $room->code . ' diperbarui.');
    }

    /** Ubah status cepat dari tabel (mis. tandai Perbaikan / Tersedia). */
    public function updateStatus(Request $request, Room $room): RedirectResponse
    {
        Gate::authorize('update', $room);

        $validated = $request->validate(['status' => ['required', Rule::enum(RoomStatus::class)]], [], ['status' => 'status kamar']);
        $new = RoomStatus::from($validated['status']);

        // Kamar yang sedang ditahan pesanan aktif hanya berubah lewat alur pemesanan.
        if ($room->currentBooking()->exists() && $new === RoomStatus::Available) {
            return back()->with('error', 'Kamar ' . $room->code . ' masih terikat pesanan berjalan. Selesaikan/batalkan pesanannya terlebih dahulu.');
        }

        $before = ['status' => $room->status->value];
        $room->update(['status' => $new]);
        ActivityRecorder::updated('kamar', 'Mengubah status kamar ' . $room->code, $before, ['status' => $new->value], $room);

        return back()->with('success', 'Status kamar ' . $room->code . ' menjadi ' . $new->label() . '.');
    }

    public function destroy(Room $room): RedirectResponse
    {
        Gate::authorize('delete', $room);

        if ($room->bookings()->exists()) {
            return back()->with('error', 'Kamar ' . $room->code . ' memiliki riwayat pemesanan sehingga tidak bisa dihapus. Ubah statusnya menjadi Perbaikan bila tidak disewakan.');
        }

        $room->delete();
        ActivityRecorder::deleted('kamar', 'Menghapus kamar ' . $room->code, $room->only(['code', 'room_type_id']));

        return back()->with('success', 'Kamar dihapus.');
    }

    /** @return array<string, mixed> */
    private function formData(Room $room): array
    {
        return [
            'room' => $room,
            'roomTypes' => RoomType::query()->with('property:id,name')->orderBy('property_id')->orderBy('sort_order')->get(),
            'statuses' => RoomStatus::options(),
        ];
    }
}
