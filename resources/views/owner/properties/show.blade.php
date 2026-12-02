@extends('owner.layout')

@section('title', $property->name)
@section('eyebrow', $property->is_published ? 'Tayang' : 'Draft')
@section('heading', $property->name)

@section('actions')
    <a href="{{ route('properties.edit', $property) }}" class="btn-light"><i data-lucide="pencil" class="size-4"></i> Ubah Kos</a>
    <a href="{{ route('room-types.create', ['property' => $property->id]) }}" class="btn-outline"><i data-lucide="tags" class="size-4"></i> Tambah Tipe Kamar</a>
    <a href="{{ route('rooms.create') }}" class="btn-primary"><i data-lucide="plus" class="size-4"></i> Tambah Kamar</a>
@endsection

@section('content')
    <div class="card p-5">
        <p class="flex items-center gap-1.5 text-sm text-slate-600"><i data-lucide="map-pin" class="size-4 text-brand-600"></i>{{ $property->fullAddress() }} · {{ $property->gender_type->label() }}</p>
        @if ($property->facilities->isNotEmpty())
            <div class="mt-3 flex flex-wrap gap-1.5">
                @foreach ($property->facilities as $f)<span class="chip"><x-facility-icon :name="$f->icon" class="size-3 text-brand-600" />{{ $f->name }}</span>@endforeach
            </div>
        @endif
        <div class="mt-4"><x-owner.gallery :images="$property->images" /></div>
    </div>

    {{-- Tipe kamar --}}
    <div>
        <h2 class="mb-3 text-lg font-bold text-slate-900">Tipe Kamar</h2>
        <div class="grid gap-4 md:grid-cols-2">
            @forelse ($property->roomTypes as $type)
                <article class="card p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 class="text-base font-extrabold text-slate-900">{{ $type->name }}</h3>
                            <p class="text-xs text-slate-500">{{ $type->size ?: 'Ukuran -' }} · maks. {{ $type->capacity }} orang · {{ $type->images->count() }} foto</p>
                        </div>
                        <p class="text-right text-base font-extrabold text-brand-700">{{ \App\Support\Money::idr($type->price_monthly) }}<span class="text-xs font-medium text-slate-500">/bln</span></p>
                    </div>
                    <div class="mt-3 flex flex-wrap gap-1.5">
                        @foreach ($type->facilities as $f)<span class="chip">{{ $f->name }}</span>@endforeach
                    </div>
                    <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-xs">
                        <span><b class="text-emerald-600">{{ $type->available_rooms_count }}</b> kosong dari <b>{{ $type->rooms_count }}</b> kamar</span>
                        <span class="flex gap-2">
                            <a href="{{ route('rooms.create', ['room_type' => $type->id]) }}" class="font-semibold text-brand-600 hover:underline">+ Kamar</a>
                            <a href="{{ route('room-types.edit', $type) }}" class="font-semibold text-slate-600 hover:underline">Ubah</a>
                        </span>
                    </div>
                </article>
            @empty
                <div class="card col-span-full p-8 text-center text-sm text-slate-500">
                    Belum ada tipe kamar. <a href="{{ route('room-types.create', ['property' => $property->id]) }}" class="font-semibold text-brand-600">Tambah tipe kamar</a> lalu buat unit kamarnya sekaligus.
                </div>
            @endforelse
        </div>
    </div>

    {{-- Unit kamar --}}
    <div>
        <h2 class="mb-3 text-lg font-bold text-slate-900">Unit Kamar ({{ $property->rooms->count() }})</h2>
        @include('owner.rooms._grid', ['rooms' => $property->rooms])
    </div>
@endsection
