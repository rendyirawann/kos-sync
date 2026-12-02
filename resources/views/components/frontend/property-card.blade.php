@props(['property', 'eager' => false])
@php
    /** @var \App\Models\Property $property */
    $available = (int) $property->available_rooms_count;
    $location = collect([$property->district, $property->city])->filter()->implode(', ');
    $typeColor = match ($property->gender_type->value) {
        'putra' => 'border-sky-200 bg-sky-50 text-sky-700',
        'putri' => 'border-rose-200 bg-rose-50 text-rose-700',
        default => 'border-violet-200 bg-violet-50 text-violet-700',
    };
    $fav = [
        'slug' => $property->slug,
        'name' => $property->name,
        'location' => $location,
        'price' => (int) $property->room_types_min_price_monthly,
        'url' => route('kos.show', $property->slug),
    ];
    $facilityNames = $property->facilities->pluck('name');
@endphp
<article {{ $attributes->merge(['class' => 'group relative flex flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-slate-200/60']) }}>
    <div class="relative aspect-[4/3] overflow-hidden bg-slate-100">
        <x-frontend.photo :src="$property->coverUrl()" :alt="'Foto ' . $property->name" :seed="$property->id" :eager="$eager"
            class="transition-transform duration-500 group-hover:scale-105" />
        <span @class([
            'absolute left-3 top-3 rounded-lg px-2.5 py-1 text-[11px] font-bold shadow-sm',
            'bg-emerald-500 text-white' => $available > 2,
            'bg-amber-400 text-amber-950' => $available > 0 && $available <= 2,
            'bg-slate-800 text-white' => $available === 0,
        ])>{{ $available > 2 ? $available . ' Kamar Tersedia' : ($available > 0 ? 'Sisa ' . $available . ' Kamar' : 'Penuh') }}</span>
        <button type="button" x-data @click.prevent.stop="$store.favorites.toggle(@js($fav))"
            class="absolute right-3 top-3 z-10 flex size-9 items-center justify-center rounded-full bg-white/90 shadow-sm backdrop-blur-sm transition-transform hover:scale-110"
            :title="$store.favorites.has(@js($property->slug)) ? 'Hapus dari favorit' : 'Simpan ke favorit'" aria-label="Simpan {{ $property->name }} ke favorit">
            <svg viewBox="0 0 24 24" class="size-4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"
                :class="$store.favorites.has(@js($property->slug)) ? 'fill-rose-500 stroke-rose-500' : 'fill-none stroke-slate-600'">
                <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z" />
            </svg>
        </button>
    </div>

    <div class="flex flex-1 flex-col p-4">
        <div class="mb-2 flex items-center justify-between gap-2">
            <span class="rounded-md border px-2.5 py-0.5 text-[11px] font-bold {{ $typeColor }}">{{ $property->gender_type->label() }}</span>
            <span class="flex items-center gap-1 text-xs font-semibold text-slate-500">
                <i data-lucide="door-open" class="size-3.5 text-brand-600"></i>{{ $property->rooms_count }} kamar
            </span>
        </div>

        <h3 class="mb-1 line-clamp-1 text-base font-bold text-slate-900 transition-colors group-hover:text-brand-600">
            <a href="{{ route('kos.show', $property->slug) }}" class="after:absolute after:inset-0 focus:outline-none">{{ $property->name }}</a>
        </h3>
        <p class="mb-3 flex items-center gap-1 text-xs text-slate-500">
            <i data-lucide="map-pin" class="size-3.5 shrink-0 text-slate-400"></i>
            <span class="line-clamp-1">{{ $location }}</span>
        </p>

        <div class="mb-4 flex flex-wrap gap-1.5">
            @foreach ($facilityNames->take(3) as $name)
                <span class="chip">{{ $name }}</span>
            @endforeach
            @if ($facilityNames->count() > 3)
                <span class="chip text-slate-500">+{{ $facilityNames->count() - 3 }}</span>
            @endif
        </div>

        <div class="mt-auto flex items-baseline justify-between border-t border-slate-100 pt-3">
            <div>
                <span class="text-base font-extrabold text-brand-700">{{ \App\Support\Money::idr($property->room_types_min_price_monthly) }}</span>
                <span class="text-xs text-slate-400"> / bulan</span>
            </div>
            <span class="inline-flex items-center gap-0.5 text-xs font-semibold text-brand-600 transition-transform group-hover:translate-x-0.5">
                Detail <i data-lucide="chevron-right" class="size-3.5"></i>
            </span>
        </div>
    </div>
</article>
