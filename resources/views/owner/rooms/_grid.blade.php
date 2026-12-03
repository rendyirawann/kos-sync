{{-- Grid kartu unit kamar. Butuh relasi roomType & currentBooking (eager loaded). --}}
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
    @forelse ($rooms as $room)
        @php
            $booking = $room->currentBooking;
            $tone = match ($room->status->value) {
                'available' => 'sky', 'reserved' => 'amber', 'occupied' => 'emerald', default => 'slate',
            };
        @endphp
        <div class="card flex flex-col justify-between p-5">
            <div>
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="text-base font-extrabold text-slate-900">Kamar {{ $room->code }}</h3>
                    <x-owner.badge :tone="$tone">{{ $room->status->label() }}</x-owner.badge>
                </div>
                <p class="mb-3 text-xs font-medium text-slate-500">
                    @isset($showProperty){{ $room->property->name }} · @endisset{{ $room->roomType->name }}{{ $room->floor ? ' · Lt. ' . $room->floor : '' }} •
                    <span class="font-bold text-slate-800">{{ \App\Support\Money::idr($room->monthlyPrice()) }}/bln</span>
                </p>
                <div class="mb-4 space-y-1.5 rounded-xl border border-slate-100 bg-slate-50 p-3 text-xs">
                    <div class="flex justify-between gap-2"><span class="text-slate-500">Penghuni:</span><span class="truncate font-semibold text-slate-800">{{ $booking?->customer_name ?? '-' }}</span></div>
                    <div class="flex justify-between gap-2"><span class="text-slate-500">Sewa s.d.:</span><span class="font-semibold text-slate-800">{{ $booking ? $booking->endDate()->translatedFormat('d M Y') : '-' }}</span></div>
                    @if ($room->notes)<p class="pt-1 text-slate-500">{{ $room->notes }}</p>@endif
                </div>
            </div>
            <div class="flex items-center gap-2 border-t border-slate-100 pt-3">
                <form method="POST" action="{{ route('rooms.status', $room) }}" class="flex flex-1 gap-2">
                    @csrf @method('PATCH')
                    <label for="st-{{ $room->id }}" class="sr-only">Status kamar {{ $room->code }}</label>
                    <select id="st-{{ $room->id }}" name="status" class="form-input !py-2 !text-xs" onchange="this.form.requestSubmit()">
                        @foreach (\App\Enums\RoomStatus::cases() as $status)
                            <option value="{{ $status->value }}" @selected($room->status === $status)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </form>
                @if ($booking)
                    <a href="{{ route('bookings.show', $booking) }}" class="btn-light !px-2.5 !py-2 !text-xs" title="Lihat pesanan"><i data-lucide="file-text" class="size-3.5"></i></a>
                @endif
                <a href="{{ route('rooms.edit', $room) }}" class="btn-light !px-2.5 !py-2 !text-xs" aria-label="Ubah kamar {{ $room->code }}"><i data-lucide="pencil" class="size-3.5"></i></a>
            </div>
        </div>
    @empty
        <div class="card col-span-full p-10 text-center text-sm text-slate-500">Belum ada unit kamar.</div>
    @endforelse
</div>
