@extends('frontend.layout')

@php
    $minPrice = $property->roomTypes->min('price_monthly');
    $location = collect([$property->district, $property->city])->filter()->implode(', ');
    $photos = $property->images;
@endphp

@section('title', $property->name . ' — ' . $property->city)
@section('meta_description', Str::limit(($property->tagline ? $property->tagline . '. ' : '') . $availableTotal . ' kamar tersedia mulai ' . \App\Support\Money::idr($minPrice) . '/bulan di ' . $property->fullAddress() . '.', 155))
@if ($photos->isNotEmpty())
    @section('og_image', $photos->first()->url)
@endif

@push('head')
    @php
        $ld = [
            '@context' => 'https://schema.org',
            '@type' => 'LodgingBusiness',
            'name' => $property->name,
            'description' => $property->tagline ?: Str::limit((string) $property->description, 200),
            'url' => route('kos.show', $property->slug),
            'address' => ['@type' => 'PostalAddress', 'streetAddress' => $property->address, 'addressLocality' => $property->city, 'addressCountry' => 'ID'],
            'priceRange' => \App\Support\Money::idr($minPrice) . ' – ' . \App\Support\Money::idr($property->roomTypes->max('price_monthly')) . ' / bulan',
            'amenityFeature' => $property->facilities->map(fn ($f) => ['@type' => 'LocationFeatureSpecification', 'name' => $f->name, 'value' => true])->values()->all(),
        ];
        if ($photos->isNotEmpty()) {
            $ld['image'] = $photos->pluck('url')->all();
        }
    @endphp
    <script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
    <div class="py-6 sm:py-8 w-full px-4 sm:px-6 lg:px-10 2xl:px-16">
        <nav aria-label="Breadcrumb" class="mb-4 text-xs text-slate-500">
            <ol class="flex items-center gap-1.5">
                <li><a href="{{ route('home') }}" class="hover:text-brand-700">Beranda</a></li>
                <li aria-hidden="true"><i data-lucide="chevron-right" class="size-3"></i></li>
                <li class="font-semibold text-slate-700" aria-current="page">{{ $property->name }}</li>
            </ol>
        </nav>

        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="grid grid-cols-1 lg:grid-cols-12">
                {{-- ===== Kiri: foto & detail ===== --}}
                <div class="min-w-0 border-b border-slate-200/80 p-5 sm:p-6 lg:col-span-7 lg:border-b-0 lg:border-r">
                    <div class="relative mb-5 aspect-[16/10] overflow-hidden rounded-xl bg-slate-100" x-data="gallery({{ max(1, $photos->count()) }})">
                        @forelse ($photos as $i => $photo)
                            <div x-show="index === {{ $i }}" @if ($i > 0) x-cloak @endif class="absolute inset-0">
                                <x-frontend.photo :src="$photo->url" :alt="'Foto ' . $property->name . ' ' . ($i + 1)" :eager="$i === 0" width="1280" height="800" />
                                @if ($photo->caption)
                                    {{-- Atribusi foto (wajib untuk lisensi CC BY/BY-SA) --}}
                                    <span class="absolute bottom-3 right-3 max-w-[70%] truncate rounded-md bg-slate-900/60 px-2 py-0.5 text-[10px] text-white/90">{{ $photo->caption }}</span>
                                @endif
                            </div>
                        @empty
                            <x-frontend.photo :alt="'Ilustrasi ' . $property->name" :seed="$property->id" />
                        @endforelse
                        @if ($photos->count() > 1)
                            <button type="button" @click="prev" class="absolute left-3 top-1/2 flex size-9 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 shadow-md hover:bg-white" aria-label="Foto sebelumnya"><i data-lucide="chevron-left" class="size-5"></i></button>
                            <button type="button" @click="next" class="absolute right-3 top-1/2 flex size-9 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 shadow-md hover:bg-white" aria-label="Foto berikutnya"><i data-lucide="chevron-right" class="size-5"></i></button>
                        @endif
                        <span class="absolute bottom-3 left-3 rounded-lg bg-slate-900/75 px-3 py-1 text-xs font-semibold text-white backdrop-blur-sm">
                            {{ $property->gender_type->label() }} • {{ $availableTotal > 0 ? $availableTotal . ' kamar tersedia' : 'Penuh' }}
                        </span>
                    </div>

                    <div class="mb-2 flex items-start justify-between gap-3">
                        <h1 class="text-xl font-extrabold text-slate-900 sm:text-2xl">{{ $property->name }}</h1>
                        <button type="button" x-data
                            @click="$store.favorites.toggle(@js(['slug' => $property->slug, 'name' => $property->name, 'location' => $location, 'price' => (int) $minPrice, 'url' => route('kos.show', $property->slug)]))"
                            class="flex shrink-0 items-center gap-1.5 rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-semibold text-slate-600 hover:border-rose-300 hover:text-rose-600">
                            <svg viewBox="0 0 24 24" class="size-4" stroke-width="2" aria-hidden="true" :class="$store.favorites.has(@js($property->slug)) ? 'fill-rose-500 stroke-rose-500' : 'fill-none stroke-current'"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z" /></svg>
                            <span x-text="$store.favorites.has(@js($property->slug)) ? 'Tersimpan' : 'Simpan'">Simpan</span>
                        </button>
                    </div>
                    <p class="mb-1 flex items-center gap-1.5 text-sm text-slate-500">
                        <i data-lucide="map-pin" class="size-4 text-brand-600"></i> {{ $property->fullAddress() }}
                    </p>
                    @if ($property->tagline)
                        <p class="mb-4 text-xs font-medium text-brand-700">{{ $property->tagline }}</p>
                    @endif
                    @if ($property->maps_url)
                        <a href="{{ $property->maps_url }}" target="_blank" rel="noopener nofollow" class="mb-4 inline-flex items-center gap-1 text-xs font-semibold text-brand-600 hover:text-brand-700">
                            <i data-lucide="external-link" class="size-3.5"></i> Buka di Google Maps
                        </a>
                    @endif

                    @if ($property->description)
                        <div class="mb-5 space-y-2 text-sm leading-relaxed text-slate-600">
                            @foreach (preg_split('/\R+/', $property->description) as $paragraph)
                                <p>{{ $paragraph }}</p>
                            @endforeach
                        </div>
                    @endif

                    @if ($property->facilities->isNotEmpty())
                        <div class="mb-6">
                            <h2 class="mb-2.5 text-xs font-bold uppercase tracking-wider text-slate-400">Fasilitas Umum</h2>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($property->facilities as $facility)
                                    <span class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200/80 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700">
                                        <x-facility-icon :name="$facility->icon" class="size-3.5 text-brand-600" /> {{ $facility->name }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Tipe & nomor kamar --}}
                    <div id="kamar" class="mb-6 scroll-mt-24">
                        <h2 class="mb-2.5 text-xs font-bold uppercase tracking-wider text-slate-400">Pilih Tipe &amp; Nomor Kamar</h2>
                        <div class="space-y-3">
                            @forelse ($property->roomTypes as $type)
                                <article class="rounded-xl border border-slate-200/80 p-4">
                                    @if ($type->images->isNotEmpty())
                                        <div class="no-scrollbar -mx-1 mb-3 flex gap-2 overflow-x-auto px-1">
                                            @foreach ($type->images as $img)
                                                <figure class="relative h-28 w-44 shrink-0 overflow-hidden rounded-lg bg-slate-100 sm:h-32 sm:w-52">
                                                    <img src="{{ $img->url }}" alt="Foto {{ $type->name }} {{ $loop->iteration }}" width="416" height="256" loading="lazy" decoding="async" class="h-full w-full object-cover" />
                                                    @if ($img->caption)
                                                        <figcaption class="absolute inset-x-0 bottom-0 truncate bg-slate-900/55 px-1.5 py-0.5 text-[9px] text-white/90">{{ $img->caption }}</figcaption>
                                                    @endif
                                                </figure>
                                            @endforeach
                                        </div>
                                    @endif
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <div>
                                            <h3 class="text-base font-extrabold text-slate-900">{{ $type->name }}</h3>
                                            <p class="mt-0.5 flex flex-wrap gap-x-3 text-xs text-slate-500">
                                                @if ($type->size)<span class="inline-flex items-center gap-1"><i data-lucide="ruler" class="size-3.5"></i>{{ $type->size }}</span>@endif
                                                <span class="inline-flex items-center gap-1"><i data-lucide="users" class="size-3.5"></i>Maks. {{ $type->capacity }} orang</span>
                                                <span class="inline-flex items-center gap-1"><i data-lucide="door-open" class="size-3.5"></i>{{ $type->rooms_count }} kamar</span>
                                            </p>
                                        </div>
                                        <p class="text-right">
                                            <span class="text-base font-extrabold text-brand-700">{{ \App\Support\Money::idr($type->price_monthly) }}</span><span class="text-xs text-slate-500">/bln</span>
                                            @if ($type->deposit > 0)<span class="block text-[11px] text-slate-500">Deposit {{ \App\Support\Money::idr($type->deposit) }}</span>@endif
                                        </p>
                                    </div>
                                    @if ($type->description)
                                        <p class="mt-2 text-xs text-slate-600">{{ $type->description }}</p>
                                    @endif
                                    @if ($type->facilities->isNotEmpty())
                                        <div class="mt-3 flex flex-wrap gap-1.5">
                                            @foreach ($type->facilities as $facility)
                                                <span class="chip"><x-facility-icon :name="$facility->icon" class="size-3 text-brand-600" />{{ $facility->name }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                    <div class="mt-3 border-t border-slate-100 pt-3">
                                        @if ($type->availableRooms->isEmpty())
                                            <p class="text-xs font-semibold text-slate-400">Semua kamar tipe ini sedang terisi.</p>
                                        @else
                                            <p class="mb-2 text-[11px] font-bold uppercase tracking-wider text-emerald-600">{{ $type->available_rooms_count }} kamar tersedia — klik untuk sewa</p>
                                            <div class="flex flex-wrap gap-2">
                                                @foreach ($type->availableRooms as $room)
                                                    <a href="{{ route('kos.booking.create', ['property' => $property->slug, 'kamar' => $room->id]) }}"
                                                        class="inline-flex min-w-14 items-center justify-center rounded-lg border border-brand-200 bg-brand-50 px-3 py-1.5 text-xs font-bold text-brand-700 transition hover:border-brand-600 hover:bg-brand-600 hover:text-white"
                                                        aria-label="Sewa kamar {{ $room->code }}">{{ $room->code }}</a>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </article>
                            @empty
                                <p class="text-sm text-slate-500">Tipe kamar belum ditambahkan.</p>
                            @endforelse
                        </div>
                    </div>

                    @if ($property->rules)
                        <div class="mb-5">
                            <h2 class="mb-2.5 text-xs font-bold uppercase tracking-wider text-slate-400">Peraturan Kos</h2>
                            <ul class="space-y-1.5 text-xs text-slate-600">
                                @foreach (preg_split('/\R+/', $property->rules) as $rule)
                                    <li class="flex items-start gap-2"><i data-lucide="shield-check" class="mt-0.5 size-4 shrink-0 text-slate-400"></i><span>{{ $rule }}</span></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="flex items-center justify-between rounded-xl border border-slate-200/80 bg-slate-50 p-3.5">
                        <div class="flex items-center gap-3">
                            <span class="flex size-10 items-center justify-center rounded-full bg-brand-600 text-sm font-bold text-white">{{ Str::upper(Str::substr($brand['owner'], 0, 1)) }}</span>
                            <div>
                                <p class="text-xs font-bold text-slate-900">{{ $brand['owner'] }}</p>
                                <p class="text-[11px] text-slate-500">Dikelola langsung oleh pemilik kos</p>
                            </div>
                        </div>
                        @if ($waLink)
                            <a href="{{ $waLink }}" target="_blank" rel="noopener" class="btn-whatsapp !px-3 !py-1.5 !text-xs"><i data-lucide="message-circle" class="size-3.5"></i> Chat</a>
                        @endif
                    </div>
                </div>

                {{-- ===== Kanan: panel sewa ===== --}}
                <aside class="flex flex-col justify-between bg-slate-50/70 p-5 sm:p-6 lg:col-span-5">
                    <div class="lg:sticky lg:top-24">
                        <p class="text-xs font-semibold text-slate-500">Harga Sewa Mulai</p>
                        <p class="mt-0.5 flex items-baseline gap-1"><span class="text-2xl font-extrabold text-brand-700">{{ \App\Support\Money::idr($minPrice) }}</span><span class="text-sm text-slate-500">/ bulan</span></p>

                        <div class="mt-5 space-y-2 rounded-xl border border-slate-200/80 bg-white p-4 text-xs">
                            @foreach ($property->roomTypes as $type)
                                <div class="flex justify-between gap-3 text-slate-600">
                                    <span>{{ $type->name }}</span>
                                    <span class="font-semibold {{ $type->available_rooms_count > 0 ? 'text-emerald-600' : 'text-slate-400' }}">{{ $type->available_rooms_count > 0 ? $type->available_rooms_count . ' tersedia' : 'Penuh' }}</span>
                                </div>
                            @endforeach
                            <div class="mt-2 flex items-center justify-between border-t border-slate-100 pt-2.5 text-sm">
                                <span class="font-bold text-slate-900">Total kamar kosong</span>
                                <span class="text-base font-extrabold text-brand-700">{{ $availableTotal }}</span>
                            </div>
                        </div>

                        @if ($availableTotal > 0)
                            <a href="{{ route('kos.booking.create', $property->slug) }}" class="btn-primary mt-5 w-full !py-3.5 !font-bold shadow-md">
                                <i data-lucide="calendar-check" class="size-4"></i> Ajukan Sewa Sekarang
                            </a>
                        @else
                            <p class="mt-5 rounded-xl bg-amber-50 p-3 text-center text-xs font-semibold text-amber-800">Kamar sedang penuh. Hubungi pemilik untuk daftar tunggu.</p>
                        @endif
                        @if ($waLink)
                            <a href="{{ $waLink }}" target="_blank" rel="noopener" class="btn-whatsapp-solid mt-3 w-full"><i data-lucide="message-circle" class="size-4"></i> Tanya Pemilik via WhatsApp</a>
                        @endif
                    </div>
                    <p class="mt-4 text-center text-[11px] text-slate-400">Gratis, tanpa daftar akun. Konfirmasi via WhatsApp &amp; email, tagihan bulanan diingatkan otomatis.</p>
                </aside>
            </div>
        </div>
    </div>
@endsection
