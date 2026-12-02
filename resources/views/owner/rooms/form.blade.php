@extends('owner.layout')

@php $editing = $room->exists; @endphp

@section('title', $editing ? 'Ubah Kamar ' . $room->code : 'Tambah Kamar')
@section('eyebrow', 'Kamar')
@section('heading', $editing ? 'Ubah Kamar ' . $room->code : 'Tambah Kamar Baru')

@section('actions')
    <a href="{{ route('rooms.index') }}" class="btn-light"><i data-lucide="arrow-left" class="size-4"></i> Kembali</a>
@endsection

@section('content')
    @if ($roomTypes->isEmpty())
        <div class="card p-10 text-center">
            <p class="font-bold text-slate-800">Buat tipe kamar terlebih dahulu</p>
            <p class="mt-1 text-sm text-slate-500">Kamar mengikuti harga & fasilitas dari tipe kamarnya.</p>
            <a href="{{ route('room-types.create') }}" class="btn-primary mt-5">Tambah Tipe Kamar</a>
        </div>
    @else
        <form method="POST" action="{{ $editing ? route('rooms.update', $room) : route('rooms.store') }}" class="card max-w-2xl space-y-4 p-6" novalidate>
            @csrf
            @if ($editing) @method('PUT') @endif
            <div>
                <label for="room_type_id" class="form-label">Kos &amp; tipe kamar <span class="text-rose-600">*</span></label>
                <select id="room_type_id" name="room_type_id" @class(['form-input', 'is-invalid' => $errors->has('room_type_id')])>
                    <option value="">— Pilih tipe kamar —</option>
                    @foreach ($roomTypes->groupBy(fn ($t) => $t->property->name) as $propertyName => $types)
                        <optgroup label="{{ $propertyName }}">
                            @foreach ($types as $type)
                                <option value="{{ $type->id }}" @selected((int) old('room_type_id', $room->room_type_id) === $type->id)>{{ $type->name }} — {{ \App\Support\Money::idr($type->price_monthly) }}/bln</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                @error('room_type_id') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-owner.field name="code" label="Nomor / kode kamar" :value="$room->code" required placeholder="mis. A-05" />
                <x-owner.field name="floor" label="Lantai" :value="$room->floor" placeholder="mis. 2" />
                <div>
                    <label for="status" class="form-label">Status <span class="text-rose-600">*</span></label>
                    <select id="status" name="status" @class(['form-input', 'is-invalid' => $errors->has('status')])>
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $room->status?->value) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('status') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div x-data="moneyInput(@js(old('price_override', $room->price_override)))">
                    <label for="price_override" class="form-label">Harga khusus / bulan (opsional)</label>
                    <input id="price_override" name="price_override" inputmode="numeric" x-model="display" @input="format($event)"
                        value="{{ old('price_override', $room->price_override) ? number_format((int) old('price_override', $room->price_override), 0, ',', '.') : '' }}"
                        placeholder="Kosongkan = harga tipe" @class(['form-input', 'is-invalid' => $errors->has('price_override')]) />
                    @error('price_override') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <x-owner.field name="notes" label="Catatan" :value="$room->notes" class="sm:col-span-2" placeholder="mis. dekat tangga, jendela menghadap timur" />
            </div>
            <div class="flex items-center justify-between border-t border-slate-100 pt-4">
                @if ($editing)
                    <button type="submit" form="delete-room" class="btn-danger !text-xs"><i data-lucide="trash-2" class="size-3.5"></i> Hapus</button>
                @else
                    <span></span>
                @endif
                <button type="submit" class="btn-primary"><i data-lucide="check" class="size-4"></i> Simpan Kamar</button>
            </div>
        </form>
        @if ($editing)
            <form id="delete-room" method="POST" action="{{ route('rooms.destroy', $room) }}" onsubmit="return confirm('Hapus kamar {{ $room->code }}?')" class="hidden">@csrf @method('DELETE')</form>
        @endif
    @endif
@endsection
