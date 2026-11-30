@extends('frontend.layout')

@section('title', $property->name . ' — ' . $property->city)
@section('meta_description', Str::limit(($property->tagline ? $property->tagline . '. ' : '') . $availableTotal . ' kamar tersedia mulai ' . \App\Support\Money::idr($property->roomTypes->min('price_monthly')) . '/bulan di ' . $property->fullAddress() . '.', 155))
@if ($property->images->isNotEmpty())
    @section('og_image', $property->images->first()->url)
@endif

@push('head')
    @php
        $ld = [
            '@context' => 'https://schema.org',
            '@type' => 'LodgingBusiness',
            'name' => $property->name,
            'description' => $property->tagline ?: Str::limit((string) $property->description, 200),
            'url' => route('kos.show', $property->slug),
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $property->address,
                'addressLocality' => $property->city,
                'addressCountry' => 'ID',
            ],
            'priceRange' => \App\Support\Money::idr($property->roomTypes->min('price_monthly')) . ' – ' . \App\Support\Money::idr($property->roomTypes->max('price_monthly')) . ' / bulan',
            'amenityFeature' => $property->facilities->map(fn ($f) => ['@type' => 'LocationFeatureSpecification', 'name' => $f->name, 'value' => true])->values()->all(),
        ];
        if ($property->images->isNotEmpty()) {
            $ld['image'] = $property->images->pluck('url')->all();
        }
    @endphp
    <script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
    {{-- Header kos --}}
    <section class="bg-navy-950 pb-28 pt-8 text-white">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <nav aria-label="Breadcrumb" class="text-xs text-slate-400">
                <ol class="flex items-center gap-2">
                    <li><a href="{{ route('home') }}" class="hover:text-white">Beranda</a></li>
                    <li aria-hidden="true">/</li>
                    <li><a href="{{ route('home') }}#kos" class="hover:text-white">Daftar Kos</a></li>
                    <li aria-hidden="true">/</li>
                    <li class="text-slate-200" aria-current="page">{{ $property->name }}</li>
                </ol>
            </nav>
            <div class="mt-5 flex flex-col justify-between gap-6 md:flex-row md:items-end">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full bg-brand-600/30 px-3 py-1 text-xs font-bold text-brand-200 ring-1 ring-brand-400/30">{{ $property->gender_type->label() }}</span>
                        <span @class([
                            'rounded-full px-3 py-1 text-xs font-bold',
                            'bg-accent-400/15 text-accent-300 ring-1 ring-accent-400/30' => $availableTotal > 0,
                            'bg-white/10 text-slate-300' => $availableTotal === 0,
                        ])>{{ $availableTotal > 0 ? $availableTotal . ' kamar tersedia' : 'Kamar penuh' }}</span>
                    </div>
                    <h1 class="mt-3 text-3xl font-extrabold tracking-tight sm:text-4xl">{{ $property->name }}</h1>
                    @if ($property->tagline)
                        <p class="mt-2 text-slate-300">{{ $property->tagline }}</p>
                    @endif
                    <p class="mt-3 flex items-start gap-1.5 text-sm text-slate-400">
                        <svg class="mt-0.5 size-4 shrink-0 text-brand-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0Z" /><circle cx="12" cy="10" r="3" /></svg>
                        {{ $property->fullAddress() }}
                        @if ($property->maps_url)
                            · <a href="{{ $property->maps_url }}" target="_blank" rel="noopener nofollow" class="font-semibold text-brand-300 hover:text-white">Buka di Maps</a>
                        @endif
                    </p>
                </div>
                <div class="text-left md:text-right">
                    <p class="text-xs text-slate-400">Mulai dari</p>
                    <p class="text-3xl font-extrabold">{{ \App\Support\Money::idr($property->roomTypes->min('price_monthly')) }}<span class="text-base font-semibold text-slate-400">/bulan</span></p>
                </div>
            </div>
        </div>
    </section>

    <div class="mx-auto -mt-20 grid max-w-7xl grid-cols-1 gap-8 px-4 sm:px-6 lg:grid-cols-[minmax(0,1fr)_340px] lg:px-8">
        <div class="min-w-0 space-y-8">
            {{-- Galeri --}}
            @php $photos = $property->images; @endphp
            <div class="overflow-hidden rounded-3xl bg-white shadow-xl ring-1 ring-slate-200/70" x-data="gallery({{ max(1, $photos->count()) }})">
                <div class="relative aspect-[16/9]">
                    @forelse ($photos as $i => $photo)
                        <div x-show="index === {{ $i }}" @if ($i > 0) x-cloak @endif class="absolute inset-0">
                            <x-frontend.photo :src="$photo->url" :alt="$photo->caption ?: 'Foto ' . $property->name . ' ' . ($i + 1)" :eager="$i === 0" width="1280" height="720" />
                        </div>
                    @empty
                        <x-frontend.photo :alt="'Ilustrasi ' . $property->name" :seed="$property->id" />
                    @endforelse
                    @if ($photos->count() > 1)
                        <button type="button" @click="prev" class="absolute left-3 top-1/2 flex size-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 shadow hover:bg-white" aria-label="Foto sebelumnya">‹</button>
                        <button type="button" @click="next" class="absolute right-3 top-1/2 flex size-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 shadow hover:bg-white" aria-label="Foto berikutnya">›</button>
                        <p class="absolute bottom-3 right-3 rounded-full bg-black/60 px-3 py-1 text-xs font-semibold text-white"><span x-text="index + 1"></span>/{{ $photos->count() }}</p>
                    @endif
                </div>
            </div>

            {{-- Tentang --}}
            @if ($property->description || $property->facilities->isNotEmpty())
                <section class="card p-6 sm:p-8" aria-labelledby="tentang-kos">
                    <h2 id="tentang-kos" class="text-xl font-extrabold text-slate-900">Tentang {{ $property->name }}</h2>
                    @if ($property->description)
                        <div class="mt-3 space-y-2 text-sm leading-relaxed text-slate-600">
                            @foreach (preg_split('/\R+/', $property->description) as $paragraph)
                                <p>{{ $paragraph }}</p>
                            @endforeach
                        </div>
                    @endif
                    @if ($property->facilities->isNotEmpty())
                        <h3 class="mt-6 text-sm font-bold uppercase tracking-wider text-slate-500">Fasilitas bersama</h3>
                        <ul class="mt-3 grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($property->facilities as $facility)
                                <li class="flex items-center gap-2.5 rounded-xl bg-slate-50 px-3 py-2.5 text-sm font-medium text-slate-700">
                                    <span class="flex size-8 items-center justify-center rounded-lg bg-brand-100 text-brand-700"><x-facility-icon :name="$facility->icon" /></span>
                                    {{ $facility->name }}
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endif

            {{-- Tipe kamar --}}
            <section aria-labelledby="pilih-kamar" id="kamar" class="scroll-mt-24">
                <h2 id="pilih-kamar" class="text-2xl font-extrabold text-slate-900">Pilih Tipe &amp; Nomor Kamar</h2>
                <p class="mt-1 text-sm text-slate-600">Klik nomor kamar yang masih tersedia untuk langsung mengajukan sewa.</p>

                <div class="mt-5 space-y-5">
                    @forelse ($property->roomTypes as $type)
                        <article class="card overflow-hidden">
                            <div class="grid md:grid-cols-[260px_1fr]">
                                <div class="relative aspect-[4/3] md:aspect-auto">
                                    <x-frontend.photo :src="$type->coverUrl()" :alt="'Foto ' . $type->name" :seed="$type->id + 1" class="md:absolute md:inset-0" />
                                </div>
                                <div class="p-5 sm:p-6">
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <div>
                                            <h3 class="text-lg font-extrabold text-slate-900">{{ $type->name }}</h3>
                                            <p class="mt-1 flex flex-wrap gap-x-3 gap-y-1 text-xs font-medium text-slate-500">
                                                @if ($type->size)<span>📐 {{ $type->size }}</span>@endif
                                                <span>👤 Maks. {{ $type->capacity }} orang</span>
                                                <span>{{ $type->rooms_count }} kamar total</span>
                                            </p>
                                        </div>
                                        <div class="text-right">
                                            <p class="text-xl font-extrabold text-brand-700">{{ \App\Support\Money::idr($type->price_monthly) }}<span class="text-xs font-semibold text-slate-500">/bln</span></p>
                                            @if ($type->deposit > 0)
                                                <p class="text-xs text-slate-500">Deposit {{ \App\Support\Money::idr($type->deposit) }}</p>
                                            @endif
                                        </div>
                                    </div>

                                    @if ($type->description)
                                        <p class="mt-3 text-sm text-slate-600">{{ $type->description }}</p>
                                    @endif

                                    @if ($type->facilities->isNotEmpty())
                                        <ul class="mt-4 flex flex-wrap gap-1.5" aria-label="Fasilitas kamar">
                                            @foreach ($type->facilities as $facility)
                                                <li class="chip"><x-facility-icon :name="$facility->icon" class="size-3.5 text-brand-600" />{{ $facility->name }}</li>
                                            @endforeach
                                        </ul>
                                    @endif

                                    <div class="mt-5 border-t border-slate-100 pt-4">
                                        @if ($type->availableRooms->isEmpty())
                                            <p class="text-sm font-semibold text-slate-500">Semua kamar tipe ini sedang terisi.
                                                @if ($waLink)<a href="{{ $waLink }}" target="_blank" rel="noopener" class="text-brand-700 hover:underline">Tanya daftar tunggu</a>@endif
                                            </p>
                                        @else
                                            <p class="text-xs font-bold uppercase tracking-wider text-accent-700">{{ $type->available_rooms_count }} kamar tersedia — pilih nomor:</p>
                                            <div class="mt-2.5 flex flex-wrap gap-2">
                                                @foreach ($type->availableRooms as $room)
                                                    <a href="{{ route('kos.booking.create', ['property' => $property->slug, 'kamar' => $room->id]) }}"
                                                        class="inline-flex min-w-16 items-center justify-center rounded-xl border-2 border-brand-200 bg-brand-50 px-3 py-2 text-sm font-bold text-brand-700 transition hover:border-brand-600 hover:bg-brand-600 hover:text-white"
                                                        aria-label="Sewa kamar {{ $room->code }}">
                                                        {{ $room->code }}
                                                        @if ($room->price_override)
                                                            <span class="ml-1.5 text-[10px] font-semibold opacity-80">{{ \App\Support\Money::short($room->price_override) }}</span>
                                                        @endif
                                                    </a>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="card p-8 text-center text-slate-500">Tipe kamar belum ditambahkan.</div>
                    @endforelse
                </div>
            </section>

            {{-- Peraturan --}}
            @if ($property->rules)
                <section class="card p-6 sm:p-8" aria-labelledby="peraturan">
                    <h2 id="peraturan" class="text-xl font-extrabold text-slate-900">Peraturan Kos</h2>
                    <ul class="mt-4 space-y-2 text-sm text-slate-600">
                        @foreach (preg_split('/\R+/', $property->rules) as $rule)
                            <li class="flex gap-2.5"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-brand-500"></span>{{ $rule }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>

        {{-- Sidebar --}}
        <aside class="lg:pt-0">
            <div class="card sticky top-24 p-6">
                <p class="text-sm font-semibold text-slate-500">Mulai dari</p>
                <p class="text-3xl font-extrabold text-slate-900">{{ \App\Support\Money::idr($property->roomTypes->min('price_monthly')) }}<span class="text-sm font-semibold text-slate-500">/bulan</span></p>
                <dl class="mt-5 space-y-2.5 border-t border-slate-100 pt-5 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Tipe kamar</dt><dd class="font-semibold">{{ $property->roomTypes->count() }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Kamar tersedia</dt><dd class="font-semibold text-accent-700">{{ $availableTotal }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Peruntukan</dt><dd class="font-semibold">{{ $property->gender_type->label() }}</dd></div>
                </dl>
                @if ($availableTotal > 0)
                    <a href="{{ route('kos.booking.create', $property->slug) }}" class="btn-primary mt-6 w-full">Ajukan Sewa Sekarang</a>
                @endif
                @if ($waLink)
                    <a href="{{ $waLink }}" target="_blank" rel="noopener" class="btn-whatsapp mt-3 w-full"><x-frontend.wa-icon /> Tanya Pemilik via WA</a>
                @endif
                <p class="mt-4 text-center text-xs text-slate-500">Gratis, tanpa daftar akun. Konfirmasi via WhatsApp &amp; email.</p>
            </div>
        </aside>
    </div>
@endsection
