@extends('owner.layout')

@section('title', 'Kos Saya')
@section('eyebrow', 'Properti')
@section('heading', 'Kos & Tipe Kamar')

@section('actions')
    <a href="{{ route('properties.create') }}" class="btn-primary"><i data-lucide="plus" class="size-4"></i> Tambah Kos</a>
@endsection

@section('content')
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
        @forelse ($properties as $property)
            <article class="card flex flex-col overflow-hidden">
                <div class="relative aspect-[16/9] bg-slate-100">
                    <x-frontend.photo :src="$property->coverUrl()" :alt="'Foto ' . $property->name" :seed="$property->id" />
                    <span class="absolute left-3 top-3">
                        <x-owner.badge :tone="$property->is_published ? 'emerald' : 'slate'" class="!bg-white">{{ $property->is_published ? 'Tayang di landing page' : 'Draft' }}</x-owner.badge>
                    </span>
                </div>
                <div class="flex flex-1 flex-col p-5">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-extrabold text-slate-900">{{ $property->name }}</h2>
                        <span class="text-[11px] font-bold text-slate-500">{{ $property->gender_type->label() }}</span>
                    </div>
                    <p class="mt-0.5 flex items-center gap-1 text-xs text-slate-500"><i data-lucide="map-pin" class="size-3.5"></i>{{ $property->fullAddress() }}</p>
                    <dl class="mt-4 grid grid-cols-3 gap-2 text-center">
                        <div class="rounded-xl bg-slate-50 p-2"><dt class="text-[10px] text-slate-500">Tipe</dt><dd class="text-sm font-extrabold">{{ $property->room_types_count }}</dd></div>
                        <div class="rounded-xl bg-slate-50 p-2"><dt class="text-[10px] text-slate-500">Kamar</dt><dd class="text-sm font-extrabold">{{ $property->rooms_count }}</dd></div>
                        <div class="rounded-xl bg-emerald-50 p-2"><dt class="text-[10px] text-emerald-700">Kosong</dt><dd class="text-sm font-extrabold text-emerald-700">{{ $property->available_rooms_count }}</dd></div>
                    </dl>
                    <p class="mt-3 text-xs text-slate-500">Mulai <b class="text-brand-700">{{ \App\Support\Money::idr($property->room_types_min_price_monthly) }}</b>/bln
                        @if ($property->open_bookings_count) · <span class="font-semibold text-amber-600">{{ $property->open_bookings_count }} pesanan berjalan</span>@endif</p>
                    <div class="mt-auto flex gap-2 pt-4">
                        <a href="{{ route('properties.show', $property) }}" class="btn-primary flex-1 !py-2 !text-xs">Kelola</a>
                        <a href="{{ route('properties.edit', $property) }}" class="btn-light !py-2 !text-xs" aria-label="Ubah {{ $property->name }}"><i data-lucide="pencil" class="size-3.5"></i></a>
                        @if ($property->is_published)
                            <a href="{{ route('kos.show', $property->slug) }}" target="_blank" rel="noopener" class="btn-light !py-2 !text-xs" aria-label="Lihat halaman publik"><i data-lucide="external-link" class="size-3.5"></i></a>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="card col-span-full p-12 text-center">
                <i data-lucide="building-2" class="mx-auto mb-3 size-10 text-slate-300"></i>
                <p class="font-bold text-slate-800">Belum ada kos</p>
                <p class="mt-1 text-sm text-slate-500">Tambahkan kos pertama Anda, lalu buat tipe kamar dan unit kamarnya.</p>
                <a href="{{ route('properties.create') }}" class="btn-primary mt-5">Tambah Kos</a>
            </div>
        @endforelse
    </div>
@endsection
