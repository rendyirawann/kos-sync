@props(['property', 'eager' => false])
@php
    /** @var \App\Models\Property $property */
    $available = (int) $property->available_rooms_count;
@endphp
<article class="group relative flex flex-col overflow-hidden rounded-2xl bg-white shadow-[0_10px_40px_-15px_rgba(30,27,90,.25)] ring-1 ring-slate-200/70 transition hover:-translate-y-1 hover:shadow-[0_20px_50px_-15px_rgba(91,79,245,.35)]">
    <div class="relative aspect-[16/10] overflow-hidden">
        <x-frontend.photo :src="$property->coverUrl()" :alt="'Foto ' . $property->name" :seed="$property->id" :eager="$eager"
            class="transition duration-500 group-hover:scale-105" />
        <span class="absolute right-3 top-3 rounded-full bg-white/95 px-2.5 py-1 text-[11px] font-bold text-brand-700 shadow-sm">
            {{ $property->gender_type->label() }}
        </span>
    </div>

    <div class="flex flex-1 flex-col p-4">
        <p @class([
            'inline-flex w-fit items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-bold',
            'bg-accent-50 text-accent-700' => $available > 0,
            'bg-slate-100 text-slate-500' => $available === 0,
        ])>
            <span @class(['size-1.5 rounded-full', 'bg-accent-500' => $available > 0, 'bg-slate-400' => $available === 0])></span>
            {{ $available > 0 ? $available . ' kamar tersedia' : 'Kamar penuh' }}
        </p>
        <h3 class="mt-2 font-bold text-slate-900">
            <a href="{{ route('kos.show', $property->slug) }}" class="after:absolute after:inset-0 focus:outline-none">{{ $property->name }}</a>
        </h3>
        <p class="mt-1 text-sm text-slate-700">
            <span class="font-extrabold text-slate-900">{{ \App\Support\Money::idr($property->room_types_min_price_monthly) }}</span>
            <span class="text-slate-500">/ bulan</span>
        </p>
        <p class="mt-2 flex items-center gap-1 text-xs text-slate-500">
            <svg class="size-3.5 shrink-0 text-brand-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0Z" /><circle cx="12" cy="10" r="3" /></svg>
            {{ $property->district ? $property->district . ', ' : '' }}{{ $property->city }}
        </p>
        @if ($property->facilities->isNotEmpty())
            <p class="mt-3 line-clamp-1 border-t border-slate-100 pt-3 text-xs text-slate-500">
                {{ $property->facilities->take(3)->pluck('name')->implode(' · ') }}{{ $property->facilities->count() > 3 ? ' · +' . ($property->facilities->count() - 3) : '' }}
            </p>
        @endif
    </div>
</article>
