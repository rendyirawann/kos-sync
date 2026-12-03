@extends('frontend.layout')

@section('meta_description', $brand['description'])

@section('content')
    @php
        // Kata ke-3 & 4 judul diberi gradien seperti desain ("Kelola Properti").
        $words = preg_split('/\s+/', trim($heroTitle)) ?: [];
        $head = implode(' ', array_slice($words, 0, 2));
        $mid = implode(' ', array_slice($words, 2, 2));
        $tail = implode(' ', array_slice($words, 4));

        // Chip fasilitas: fasilitas yang paling sering dimiliki kos & tipe kamar.
        $chips = $properties->flatMap(fn ($p) => $p->facilities->pluck('name')->merge($p->roomTypes->flatMap->facilities->pluck('name'))->unique())
            ->countBy()->sortDesc()->keys()->take(6);
    @endphp

    <div x-data="kosSearch({ total: {{ $properties->count() }} })">
        {{-- ================= HERO + PENCARIAN ================= --}}
        <section class="relative overflow-hidden border-b border-slate-200/60 bg-linear-to-b from-brand-50/90 via-white to-[#f8fafc]">
            <div class="pointer-events-none absolute -right-24 -top-24 size-96 rounded-full bg-brand-200/30 blur-3xl"></div>
            <div class="pointer-events-none absolute -left-20 top-12 size-72 rounded-full bg-amber-100/40 blur-3xl"></div>

            <div class="relative pb-12 pt-10 sm:pb-16 sm:pt-14 w-full px-4 sm:px-6 lg:px-10 2xl:px-16">
                <div class="mx-auto mb-8 max-w-3xl text-center sm:mb-10">
                    <p class="mb-4 inline-flex items-center gap-2 rounded-full border border-brand-200/80 bg-white px-3.5 py-1.5 text-xs font-semibold text-brand-700 shadow-sm">
                        <span class="size-2 animate-pulse rounded-full bg-brand-500"></span>
                        {{ $stats['available'] }} kamar siap huni di {{ $stats['properties'] }} lokasi kos
                    </p>
                    <h1 class="mb-4 text-3xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                        {{ $head }} <span class="bg-linear-to-r from-brand-600 to-brand-700 bg-clip-text text-transparent">{{ $mid }}</span> {{ $tail }}
                    </h1>
                    <p class="mx-auto max-w-2xl text-sm text-slate-600 sm:text-base">{{ $heroSubtitle }}</p>
                </div>

                {{-- Search bar --}}
                <div class="mx-auto max-w-6xl rounded-2xl border border-slate-200/80 bg-white p-3 shadow-lg shadow-slate-200/60 sm:p-4" role="search">
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                        <div class="relative md:col-span-5">
                            <label for="search-input" class="sr-only">Cari lokasi, nama kos, atau fasilitas</label>
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400"><i data-lucide="map-pin" class="size-4"></i></span>
                            <input id="search-input" type="search" x-model="q" @input.debounce.150ms="apply()"
                                placeholder="Cari lokasi, nama kos, atau fasilitas…"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 py-3 pl-10 pr-4 text-sm text-slate-800 placeholder:text-slate-400 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/30" />
                        </div>
                        <div class="relative md:col-span-3">
                            <label for="filter-type" class="sr-only">Tipe kos</label>
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400"><i data-lucide="users" class="size-4"></i></span>
                            <select id="filter-type" x-model="type" @change="apply()"
                                class="w-full cursor-pointer appearance-none rounded-xl border border-slate-200 bg-slate-50 py-3 pl-10 pr-8 text-sm font-medium text-slate-700 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                                <option value="all">Semua Tipe Kos</option>
                                @foreach (\App\Enums\PropertyGender::options() as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400"><i data-lucide="chevron-down" class="size-4"></i></span>
                        </div>
                        <div class="relative md:col-span-4">
                            <label for="filter-price" class="sr-only">Rentang harga</label>
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400"><i data-lucide="wallet" class="size-4"></i></span>
                            <select id="filter-price" x-model="price" @change="apply()"
                                class="w-full cursor-pointer appearance-none rounded-xl border border-slate-200 bg-slate-50 py-3 pl-10 pr-8 text-sm font-medium text-slate-700 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                                <option value="all">Semua Rentang Harga</option>
                                <option value="low">&lt; Rp 1 Juta / bulan</option>
                                <option value="mid">Rp 1 Jt – Rp 1,5 Jt / bulan</option>
                                <option value="high">&gt; Rp 1,5 Juta / bulan</option>
                            </select>
                            <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400"><i data-lucide="chevron-down" class="size-4"></i></span>
                        </div>
                    </div>
                </div>

                {{-- Chip fasilitas --}}
                @if ($chips->isNotEmpty())
                    <div class="no-scrollbar mx-auto mt-5 flex max-w-6xl items-center gap-2 overflow-x-auto pb-1">
                        <button type="button" @click="chip = 'all'; apply()"
                            :class="chip === 'all' ? 'bg-brand-600 text-white border-brand-600 shadow-sm' : 'bg-white text-slate-600 border-slate-200 hover:border-brand-500 hover:text-brand-600'"
                            class="shrink-0 rounded-full border px-4 py-2 text-xs font-semibold transition-all">Semua Fasilitas</button>
                        @foreach ($chips as $chipName)
                            <button type="button" @click="chip = @js($chipName); apply()"
                                :class="chip === @js($chipName) ? 'bg-brand-600 text-white border-brand-600 shadow-sm' : 'bg-white text-slate-600 border-slate-200 hover:border-brand-500 hover:text-brand-600'"
                                class="shrink-0 rounded-full border px-4 py-2 text-xs font-semibold transition-all">{{ $chipName }}</button>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        {{-- ================= DAFTAR KOS ================= --}}
        <section id="kos" class="scroll-mt-20 py-8 sm:py-10 w-full px-4 sm:px-6 lg:px-10 2xl:px-16">
            <div class="mb-6 flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
                <div>
                    <h2 class="text-xl font-bold text-slate-900">Kos Pilihan &amp; Kamar Tersedia</h2>
                    <p class="text-sm text-slate-500" x-text="filtered ? `Menampilkan ${visible} kos sesuai pencarian` : `Menampilkan ${visible} kos milik kami`">Menampilkan {{ $properties->count() }} kos milik kami</p>
                </div>
                <button type="button" x-cloak x-show="filtered" @click="reset()"
                    class="flex items-center gap-1 self-start rounded-lg bg-brand-50 px-3 py-1.5 text-xs font-semibold text-brand-600 hover:text-brand-700 sm:self-auto">
                    <i data-lucide="rotate-ccw" class="size-3.5"></i> Reset Filter
                </button>
            </div>

            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5">
                @foreach ($properties as $property)
                    @php
                        $facilitySet = $property->facilities->pluck('name')->merge($property->roomTypes->flatMap->facilities->pluck('name'))->unique();
                        $searchText = mb_strtolower(implode(' ', [$property->name, $property->city, $property->district, $property->address, $property->tagline, $property->gender_type->label(), $facilitySet->implode(' ')]));
                    @endphp
                    <x-frontend.property-card :property="$property" :eager="$loop->index < 2"
                        data-kos-card
                        data-search="{{ $searchText }}"
                        data-type="{{ $property->gender_type->value }}"
                        data-price="{{ (int) $property->room_types_min_price_monthly }}"
                        data-facilities="{{ $facilitySet->implode('|') }}" />
                @endforeach
            </div>

            <div x-cloak x-show="visible === 0" class="rounded-2xl border border-slate-200/80 bg-white px-4 py-16 text-center">
                <div class="mx-auto mb-4 flex size-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400"><i data-lucide="search-x" class="size-8"></i></div>
                <h3 class="mb-1 text-lg font-bold text-slate-900">Kos tidak ditemukan</h3>
                <p class="mx-auto mb-5 max-w-md text-sm text-slate-500">Tidak ada kos yang cocok dengan kata kunci atau filter Anda. Coba ubah kriteria pencarian.</p>
                <button type="button" @click="reset()" class="btn-primary">Tampilkan Semua Kos</button>
            </div>
        </section>
    </div>

    {{-- ================= CARA SEWA ================= --}}
    <section id="cara-sewa" class="pb-4 w-full px-4 sm:px-6 lg:px-10 2xl:px-16">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm sm:p-8">
            <h2 class="text-xl font-bold text-slate-900">Cara sewa kamar</h2>
            <p class="text-sm text-slate-500">Tanpa daftar akun — konfirmasi langsung dari pemilik via WhatsApp &amp; email.</p>
            @php
                $steps = [
                    ['search', 'Pilih kamar', 'Bandingkan tipe kamar, fasilitas, harga, lalu pilih nomor kamar yang kosong.'],
                    ['calendar-check', 'Ajukan sewa', 'Isi nama, nomor WhatsApp, email, tanggal masuk, dan lama sewa.'],
                    ['message-circle', 'Dikonfirmasi pemilik', 'Pemilik mengecek ketersediaan dan mengirim instruksi pembayaran.'],
                    ['receipt', 'Bayar & tagihan otomatis', 'Unggah bukti bayar. Tagihan bulan berikutnya diingatkan otomatis.'],
                ];
            @endphp
            <ol class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($steps as $i => [$icon, $title, $text])
                    <li class="flex gap-3 rounded-xl bg-slate-50 p-4">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><i data-lucide="{{ $icon }}" class="size-5"></i></span>
                        <div>
                            <p class="text-sm font-bold text-slate-900">{{ $i + 1 }}. {{ $title }}</p>
                            <p class="mt-0.5 text-xs leading-relaxed text-slate-500">{{ $text }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- ================= TESTIMONI ================= --}}
    @if (! empty($testimonials))
        <section class="pt-8 w-full px-4 sm:px-6 lg:px-10 2xl:px-16">
            <h2 class="mb-4 text-xl font-bold text-slate-900">Kata penghuni</h2>
            <div class="grid gap-4 md:grid-cols-3">
                @foreach ($testimonials as $testimonial)
                    <figure class="card p-5">
                        <div class="mb-2 flex gap-0.5 text-amber-400" aria-label="5 dari 5 bintang">@for ($s = 0; $s < 5; $s++)<i data-lucide="star" class="size-4 fill-amber-400"></i>@endfor</div>
                        <blockquote class="text-sm leading-relaxed text-slate-600">“{{ $testimonial['quote'] }}”</blockquote>
                        <figcaption class="mt-4 flex items-center gap-2.5">
                            <span class="flex size-9 items-center justify-center rounded-full bg-brand-600 text-sm font-bold text-white">{{ Str::upper(Str::substr($testimonial['name'], 0, 1)) }}</span>
                            <span><span class="block text-xs font-bold text-slate-900">{{ $testimonial['name'] }}</span><span class="block text-[11px] text-slate-500">{{ $testimonial['role'] }}</span></span>
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ================= FAQ ================= --}}
    <section id="faq" class="mx-auto max-w-3xl scroll-mt-20 px-4 pt-12 sm:px-6">
        <h2 class="mb-4 text-center text-xl font-bold text-slate-900">Pertanyaan yang sering ditanyakan</h2>
        @php
            $faqs = [
                ['Apakah saya perlu membuat akun?', 'Tidak. Cukup isi form pengajuan sewa. Kode pesanan dan link status pesanan dikirim ke email Anda.'],
                ['Kapan kamar resmi jadi milik saya?', 'Setelah pemilik mengonfirmasi, kamar ditahan sampai batas waktu pembayaran. Setelah pembayaran diverifikasi, kamar resmi Anda tempati.'],
                ['Bagaimana dengan pembayaran bulan berikutnya?', 'Sistem mengirim tagihan dan pengingat otomatis (H-3, H-1, dan hari jatuh tempo) lewat email/WhatsApp, lengkap dengan link untuk mengunggah bukti bayar.'],
                ['Saya kehilangan link status pesanan.', 'Buka menu "Cek Pesanan", lalu masukkan kode pesanan dan nomor WhatsApp yang Anda pakai saat mengajukan.'],
            ];
        @endphp
        <div class="divide-y divide-slate-100 overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            @foreach ($faqs as [$q, $a])
                <details class="group p-5 [&_summary::-webkit-details-marker]:hidden">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-sm font-semibold text-slate-900">
                        {{ $q }}
                        <i data-lucide="chevron-down" class="size-4 shrink-0 text-slate-400 transition group-open:rotate-180"></i>
                    </summary>
                    <p class="mt-3 text-sm leading-relaxed text-slate-600">{{ $a }}</p>
                </details>
            @endforeach
        </div>
    </section>
@endsection
