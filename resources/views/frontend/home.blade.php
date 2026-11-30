@extends('frontend.layout')

@section('meta_description', $brand['description'])

@section('content')
    @php

        // Dua kata terakhir judul diberi gradien seperti desain ("Satu Aplikasi").
        $words = preg_split('/\s+/', trim($heroTitle)) ?: [];
        $highlight = implode(' ', array_slice($words, -2));
        $titleHead = implode(' ', array_slice($words, 0, max(0, count($words) - 2)));
        $featured = $properties->first();
    @endphp

    {{-- ================= HERO ================= --}}
    <section class="relative overflow-hidden bg-navy-950 pb-36 text-white lg:pb-44">
        <div class="pointer-events-none absolute inset-0" aria-hidden="true">
            <div class="absolute -top-40 left-1/3 size-[40rem] rounded-full bg-brand-600/25 blur-[120px]"></div>
            <div class="absolute -bottom-40 -left-20 size-[28rem] rounded-full bg-brand-800/40 blur-[100px]"></div>
            <div class="absolute bottom-0 right-0 h-[70%] w-[38%] opacity-[0.22] [mask-image:linear-gradient(to_left,black,transparent)]">
                <x-frontend.building :variant="2" :night="true" />
            </div>
        </div>

        <div class="relative mx-auto grid max-w-7xl items-center gap-14 px-4 pt-14 sm:px-6 lg:grid-cols-[1.05fr_1fr] lg:px-8 lg:pt-20">
            <div>
                <p class="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-3.5 py-1.5 text-xs font-semibold text-slate-200 backdrop-blur">
                    <span class="size-2 rounded-full bg-accent-400 shadow-[0_0_10px] shadow-accent-400"></span>
                    Kos Lebih Mudah, Hidup Lebih Nyaman
                </p>

                <h1 class="mt-6 text-4xl font-extrabold leading-[1.08] tracking-tight sm:text-5xl lg:text-[3.6rem]">
                    {{ $titleHead }}
                    <span class="bg-linear-to-r from-brand-400 via-brand-300 to-[#a78bfa] bg-clip-text text-transparent">{{ $highlight }}</span>
                </h1>

                <p class="mt-6 max-w-xl text-base leading-relaxed text-slate-300 sm:text-lg">{{ $heroSubtitle }}</p>

                <div class="mt-9 flex flex-wrap items-center gap-4">
                    <a href="#kos" class="btn-primary !rounded-2xl !px-7 !py-4 !text-base">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" stroke-linecap="round" /></svg>
                        Lihat Kamar Tersedia
                    </a>
                    <a href="#cara-sewa" class="btn !rounded-2xl border border-white/25 !px-6 !py-4 !text-base text-white hover:bg-white/10">
                        <span class="flex size-7 items-center justify-center rounded-full border-2 border-white/80">
                            <svg class="ml-0.5 size-3" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 4v16l13-8z" /></svg>
                        </span>
                        Cara Sewa
                    </a>
                </div>

                <ul class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-sm font-medium text-slate-300">
                    <li class="flex items-center gap-2"><x-frontend.wa-icon class="size-4 text-[#25d366]" /> Konfirmasi via WhatsApp</li>
                    <li class="flex items-center gap-2">
                        <svg class="size-4 text-brand-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2" /><path d="m3 7 9 6 9-6" /></svg>
                        Notifikasi email
                    </li>
                    <li class="flex items-center gap-2">
                        <svg class="size-4 text-accent-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z" /><path d="m9 12 2 2 4-4" /></svg>
                        Tanpa daftar akun
                    </li>
                </ul>
            </div>

            {{-- ---------- Mockup 2 ponsel (data asli) ---------- --}}
            <div class="relative mx-auto h-[540px] w-full max-w-[520px] origin-top max-sm:-mb-28 max-sm:scale-[.8]" aria-hidden="true">
                {{-- Ponsel penyewa --}}
                <div class="absolute left-0 top-6 w-[250px] rotate-[-7deg] rounded-[2.6rem] bg-slate-900 p-2.5 shadow-2xl shadow-brand-950/60 ring-1 ring-white/10 sm:w-[270px]">
                    <div class="overflow-hidden rounded-[2.1rem] bg-[#f6f6fb] text-slate-800">
                        <div class="flex items-center justify-between px-5 pt-3 text-[10px] font-semibold"><span>9:41</span><span class="h-4 w-16 rounded-full bg-slate-900"></span><span>●●●</span></div>
                        <div class="px-4 pt-3">
                            <p class="text-[9px] text-slate-400">Lokasi Kamu</p>
                            <p class="text-[11px] font-bold">{{ $featured?->city ?? 'Indonesia' }} ▾</p>
                            <div class="mt-2.5 flex items-center gap-2 rounded-xl bg-white px-3 py-2 text-[10px] text-slate-400 shadow-sm">
                                <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></svg>
                                Cari kos di sekitar…
                            </div>
                            <div class="relative mt-3 overflow-hidden rounded-2xl bg-linear-to-r from-brand-600 to-brand-800 p-3 text-white">
                                <p class="w-28 text-[11px] font-extrabold italic leading-tight">Kos Nyaman, Harga Bersahabat</p>
                                <span class="mt-2 inline-block rounded-full bg-white px-2 py-0.5 text-[8px] font-bold text-brand-700">Cari Sekarang →</span>
                                <div class="absolute -right-2 bottom-0 h-16 w-24"><x-frontend.building :variant="0" /></div>
                            </div>
                            <div class="mt-3 grid grid-cols-4 gap-1.5 text-center text-[7.5px] font-semibold text-slate-500">
                                @foreach ([['Kos Terdekat', 'bg-brand-100 text-brand-600'], ['Fasilitas', 'bg-violet-100 text-violet-600'], ['Harga Terbaik', 'bg-amber-100 text-amber-600'], ['Pesanan', 'bg-accent-100 text-accent-600']] as [$label, $tone])
                                    <div><span class="mx-auto mb-1 flex size-8 items-center justify-center rounded-xl {{ $tone }}">●</span>{{ $label }}</div>
                                @endforeach
                            </div>
                            <div class="mt-3 flex items-center justify-between text-[10px] font-bold">Rekomendasi Kos <span class="text-[8px] text-brand-600">Lihat Semua →</span></div>
                            <div class="mt-2 mb-4 flex gap-2 rounded-xl bg-white p-2 shadow-sm">
                                <div class="h-14 w-16 shrink-0 overflow-hidden rounded-lg"><x-frontend.building :variant="1" /></div>
                                <div class="min-w-0 text-[9px]">
                                    <p class="truncate font-bold">{{ $featured?->name ?? 'Kos Pilihan' }}</p>
                                    <p class="font-bold text-brand-700">{{ \App\Support\Money::idr($featured?->room_types_min_price_monthly ?? 0) }} <span class="font-normal text-slate-400">/ bulan</span></p>
                                    <p class="text-slate-400">{{ (int) ($featured?->available_rooms_count ?? 0) }} kamar tersedia</p>
                                </div>
                            </div>
                        </div>
                        <div class="flex justify-around border-t border-slate-200 bg-white py-2 text-[8px] text-slate-400"><span class="font-bold text-brand-600">Beranda</span><span>Favorit</span><span>Pesanan</span><span>Profil</span></div>
                    </div>
                </div>

                {{-- Ponsel pemilik --}}
                <div class="absolute right-0 top-0 w-[250px] rotate-[8deg] rounded-[2.6rem] bg-slate-800 p-2.5 shadow-2xl shadow-brand-950/60 ring-1 ring-white/10 sm:w-[270px]">
                    <div class="overflow-hidden rounded-[2.1rem] bg-white px-4 pb-6 text-slate-800">
                        <div class="flex items-center justify-between pt-3 text-[10px] font-semibold"><span>9:41</span><span class="h-4 w-16 rounded-full bg-slate-900"></span><span>●●●</span></div>
                        <p class="mt-4 text-sm font-extrabold">Halo, Pemilik!</p>
                        <p class="text-[9px] text-slate-400">Kelola kosmu dengan mudah</p>
                        <div class="mt-3 flex items-center justify-between rounded-2xl bg-slate-50 p-3 ring-1 ring-slate-100">
                            <div>
                                <p class="text-[9px] text-slate-400">Total Kamar</p>
                                <p class="text-2xl font-extrabold">{{ $owner['rooms'] }}</p>
                                <p class="text-[8px] font-semibold text-accent-600">{{ $stats['available'] }} tersedia</p>
                            </div>
                            <span class="flex size-10 items-center justify-center rounded-xl bg-brand-100 text-brand-600">
                                <svg class="size-5" viewBox="0 0 24 24" fill="currentColor"><path d="M12 3 2 11h3v9h5v-6h4v6h5v-9h3z" /></svg>
                            </span>
                        </div>
                        <div class="mt-2.5 grid grid-cols-2 gap-2.5">
                            <div class="rounded-2xl bg-linear-to-br from-brand-500 to-brand-700 p-3 text-white">
                                <p class="text-[9px] opacity-80">Penghuni Aktif</p>
                                <p class="text-xl font-extrabold">{{ $owner['occupied'] }}</p>
                            </div>
                            <div class="rounded-2xl bg-linear-to-br from-accent-400 to-accent-600 p-3 text-white">
                                <p class="text-[9px] opacity-80">Pending</p>
                                <p class="text-xl font-extrabold">{{ $owner['pending'] }}</p>
                            </div>
                        </div>
                        <div class="mt-2.5 rounded-2xl bg-slate-50 p-3 ring-1 ring-slate-100">
                            <p class="text-[9px] text-slate-400">Transaksi Bulan Ini</p>
                            <p class="text-sm font-extrabold">{{ \App\Support\Money::idr($owner['revenue']) }}</p>
                            <svg viewBox="0 0 120 30" class="mt-1 h-7 w-full"><path d="M0 26 L20 22 L38 24 L58 15 L78 18 L98 8 L120 3" fill="none" stroke="#5b4ff5" stroke-width="2.5" stroke-linecap="round" /><path d="M0 26 L20 22 L38 24 L58 15 L78 18 L98 8 L120 3 V30 H0Z" fill="#5b4ff5" opacity=".08" /></svg>
                        </div>
                        <p class="mt-3 text-[10px] font-bold">Menu Cepat</p>
                        <div class="mt-2 grid grid-cols-4 gap-1.5 text-center text-[7px] font-semibold text-slate-500">
                            @foreach (['Kelola Kamar', 'Pembayaran', 'Laporan', 'Pengaturan'] as $label)
                                <div><span class="mx-auto mb-1 flex size-8 items-center justify-center rounded-xl bg-brand-50 text-brand-600">■</span>{{ $label }}</div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- lengkung bawah --}}
        <svg class="absolute -bottom-px left-0 h-16 w-full text-[#f7f7fc] sm:h-24" viewBox="0 0 1440 100" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0 100V40C240 90 480 100 720 70S1200 0 1440 30v70z" fill="currentColor" />
        </svg>
    </section>

    {{-- ================= STRIP FITUR ================= --}}
    <section id="fitur" class="relative z-10 mx-auto -mt-28 max-w-7xl scroll-mt-24 px-4 sm:px-6 lg:-mt-32 lg:px-8">
        @php
            $features = [
                ['Pencarian Mudah', 'Lihat kos & kamar yang benar-benar masih tersedia', 'text-brand-600 bg-brand-50', '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>'],
                ['Transaksi Aman', 'Form konfirmasi & bukti bayar terverifikasi pemilik', 'text-emerald-600 bg-emerald-50', '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>'],
                ['Notifikasi Cepat', 'Update status lewat WhatsApp & email', 'text-violet-600 bg-violet-50', '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>'],
                ['Manajemen Lengkap', 'Kamar, harga, fasilitas & penghuni dalam satu panel', 'text-indigo-600 bg-indigo-50', '<path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/>'],
                ['Respon Cepat', 'Tanya apa saja langsung ke pemilik via WhatsApp', 'text-sky-600 bg-sky-50', '<path d="M3 14h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-7a9 9 0 0 1 18 0v7a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3"/>'],
            ];
        @endphp
        <ul class="grid grid-cols-2 gap-px overflow-hidden rounded-3xl bg-slate-200/70 shadow-[0_25px_60px_-20px_rgba(30,27,90,.35)] ring-1 ring-slate-200/70 md:grid-cols-5">
            @foreach ($features as $i => [$title, $text, $tone, $icon])
                <li @class(['flex flex-col items-center bg-white px-4 py-7 text-center', 'col-span-2 md:col-span-1' => $i === 4])>
                    <span class="flex size-12 items-center justify-center rounded-2xl {{ $tone }}">
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icon !!}</svg>
                    </span>
                    <h2 class="mt-4 text-sm font-bold text-slate-900">{{ $title }}</h2>
                    <p class="mt-1.5 text-xs leading-relaxed text-slate-500">{{ $text }}</p>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- ================= PENYEWA & PEMILIK ================= --}}
    <section id="tentang" class="mx-auto mt-20 grid max-w-7xl scroll-mt-24 gap-6 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
        {{-- Untuk penyewa --}}
        <div class="relative overflow-hidden rounded-3xl bg-white p-7 ring-1 ring-slate-200/70 sm:p-9">
            <div class="absolute -right-16 -top-16 size-64 rounded-full bg-brand-100/70" aria-hidden="true"></div>
            <div class="relative grid gap-8 sm:grid-cols-[1.2fr_1fr]">
                <div>
                    <span class="rounded-full bg-brand-100 px-3 py-1 text-xs font-bold text-brand-700">Untuk Penyewa</span>
                    <h2 class="mt-4 text-2xl font-extrabold leading-tight text-slate-900 sm:text-[1.7rem]">Cari Kos Favoritmu dengan Mudah</h2>
                    <p class="mt-3 text-sm leading-relaxed text-slate-600">Lihat foto, fasilitas, dan harga tiap tipe kamar secara transparan, lalu pilih nomor kamar yang masih kosong. Ajukan sewa cukup dengan beberapa klik.</p>
                    <ul class="mt-5 space-y-2.5 text-sm text-slate-700">
                        @foreach (['Filter kos putra, putri, atau campur', 'Harga & fasilitas jelas per kamar', 'Ajukan sewa & bayar lewat form online'] as $item)
                            <li class="flex items-center gap-2.5">
                                <span class="flex size-5 items-center justify-center rounded-full bg-brand-600 text-white"><svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5"><path d="M20 6 9 17l-5-5" /></svg></span>
                                {{ $item }}
                            </li>
                        @endforeach
                    </ul>
                    <a href="#kos" class="btn-primary mt-7 !rounded-full !py-2.5">Mulai Cari Kos <span aria-hidden="true">→</span></a>
                </div>
                <div class="relative hidden min-h-64 sm:block" aria-hidden="true">
                    <div class="absolute inset-x-2 top-4 bottom-4 rounded-[2rem] bg-linear-to-br from-brand-200 to-brand-400/60"></div>
                    <div class="absolute left-0 top-0 w-36 rotate-[-4deg] rounded-2xl bg-white p-2 shadow-xl">
                        <div class="h-20 overflow-hidden rounded-xl"><x-frontend.building :variant="0" /></div>
                        <p class="mt-1.5 text-[11px] font-extrabold">{{ \App\Support\Money::idr($stats['min_price'] ?? 0) }} <span class="font-medium text-slate-400">/ bln</span></p>
                        <p class="text-[10px] font-semibold text-accent-600">{{ $stats['available'] }} kamar kosong</p>
                    </div>
                    <div class="absolute bottom-6 right-0 flex items-center gap-2 rounded-2xl bg-white px-3 py-2 shadow-xl">
                        <span class="flex size-8 items-center justify-center rounded-full bg-accent-100 text-accent-600">
                            <svg class="size-4" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a8 8 0 0 0-8 8c0 6 8 12 8 12s8-6 8-12a8 8 0 0 0-8-8zm0 11a3 3 0 1 1 0-6 3 3 0 0 1 0 6z" /></svg>
                        </span>
                        <div class="text-[11px]"><p class="font-bold">{{ $featured?->city ?? 'Lokasi strategis' }}</p><p class="text-slate-400">{{ $stats['properties'] }} lokasi kos</p></div>
                    </div>
                    <div class="absolute right-6 top-12 rounded-2xl bg-white px-3 py-2 text-[11px] font-bold shadow-xl">
                        <span class="text-[#1da851]">●</span> Dikonfirmasi via WA
                    </div>
                </div>
            </div>
        </div>

        {{-- Untuk pemilik --}}
        <div class="relative overflow-hidden rounded-3xl bg-linear-to-br from-accent-50 to-white p-7 ring-1 ring-accent-100 sm:p-9">
            <div class="absolute -bottom-20 -right-10 size-72 rounded-full bg-accent-100" aria-hidden="true"></div>
            <div class="relative grid gap-8 sm:grid-cols-[1.2fr_1fr]">
                <div>
                    <span class="rounded-full bg-accent-100 px-3 py-1 text-xs font-bold text-accent-700">Untuk Pemilik Kos</span>
                    <h2 class="mt-4 text-2xl font-extrabold leading-tight text-slate-900 sm:text-[1.7rem]">Kelola Kosmu dengan Lebih Mudah</h2>
                    <p class="mt-3 text-sm leading-relaxed text-slate-600">Pasang iklan kamar kosong, terima pengajuan sewa, verifikasi pembayaran, hingga pantau penghuni dalam satu dashboard.</p>
                    <ul class="mt-5 space-y-2.5 text-sm text-slate-700">
                        @foreach (['Kelola kos, tipe kamar & fasilitas', 'Konfirmasi sewa & bayar via WhatsApp', 'Status kamar otomatis ter-update'] as $item)
                            <li class="flex items-center gap-2.5">
                                <span class="flex size-5 items-center justify-center rounded-full bg-accent-600 text-white"><svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5"><path d="M20 6 9 17l-5-5" /></svg></span>
                                {{ $item }}
                            </li>
                        @endforeach
                    </ul>
                    <a href="{{ route('login') }}" class="btn mt-7 !rounded-full bg-accent-600 !py-2.5 text-white shadow-lg shadow-accent-600/25 hover:bg-accent-700">Masuk Panel Pemilik <span aria-hidden="true">→</span></a>
                </div>
                <div class="relative hidden min-h-64 sm:block" aria-hidden="true">
                    <div class="absolute inset-x-2 top-6 bottom-2 rounded-[2rem] bg-linear-to-br from-accent-300 to-accent-500/70"></div>
                    <div class="absolute right-0 top-0 w-44 rounded-2xl bg-white p-3 shadow-xl">
                        <p class="text-[10px] text-slate-400">Transaksi Bulan Ini</p>
                        <p class="text-sm font-extrabold">{{ \App\Support\Money::idr($owner['revenue']) }}</p>
                        <div class="mt-2 flex h-12 items-end gap-1.5">
                            @foreach ([35, 50, 42, 65, 58, 80, 95] as $h)
                                <span class="w-full rounded-t bg-accent-500" style="height: {{ $h }}%"></span>
                            @endforeach
                        </div>
                    </div>
                    <div class="absolute bottom-4 left-0 w-40 rounded-2xl bg-white p-3 shadow-xl">
                        <p class="text-[10px] text-slate-400">Okupansi</p>
                        @php $occupancy = $owner['rooms'] > 0 ? (int) round($owner['occupied'] / $owner['rooms'] * 100) : 0; @endphp
                        <p class="text-lg font-extrabold">{{ $occupancy }}%</p>
                        <div class="mt-1.5 h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full bg-brand-600" style="width: {{ max(4, $occupancy) }}%"></div></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ================= DAFTAR KOS ================= --}}
    <section id="kos" class="relative mt-24 scroll-mt-24">
        <div class="pointer-events-none absolute -left-10 top-6 hidden h-72 w-64 overflow-hidden rounded-r-[3rem] opacity-90 xl:block" aria-hidden="true">
            <x-frontend.building :variant="1" />
        </div>
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 xl:pl-64">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                <div>
                    <span class="rounded-full bg-brand-100 px-3 py-1 text-xs font-bold text-brand-700">Pilihan Terbaik</span>
                    <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900">Kos Populer &amp; Kamar Tersedia</h2>
                    <p class="mt-2 text-sm text-slate-600">Jumlah kamar kosong diperbarui langsung oleh pemilik. Klik kos untuk memilih nomor kamar.</p>
                </div>
                <a href="{{ route('booking.lookup') }}" class="btn-ghost !rounded-full !py-2.5">Cek Pesanan Saya <span aria-hidden="true">→</span></a>
            </div>

            @if ($properties->isEmpty())
                <div class="card mt-8 p-10 text-center">
                    <p class="text-lg font-semibold text-slate-800">Belum ada kos yang dipublikasikan.</p>
                    <p class="mt-2 text-slate-500">Silakan kembali lagi nanti atau hubungi kami via WhatsApp.</p>
                </div>
            @else
                <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($properties as $property)
                        <x-frontend.property-card :property="$property" />
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- ================= CARA SEWA ================= --}}
    <section id="cara-sewa" class="mx-auto mt-24 max-w-7xl scroll-mt-24 px-4 sm:px-6 lg:px-8">
        <div class="text-center">
            <span class="rounded-full bg-brand-100 px-3 py-1 text-xs font-bold text-brand-700">Cara Sewa</span>
            <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900">Empat langkah sampai pegang kunci</h2>
        </div>
        @php
            $steps = [
                ['Pilih kamar', 'Bandingkan tipe kamar, fasilitas, dan harga, lalu pilih nomor kamar yang masih tersedia.'],
                ['Ajukan sewa', 'Isi form singkat: nama, nomor WhatsApp, email, tanggal masuk, dan lama sewa.'],
                ['Konfirmasi WA & email', 'Pemilik mengecek ketersediaan lalu mengirim konfirmasi & instruksi pembayaran.'],
                ['Bayar & isi form', 'Transfer, unggah bukti di form konfirmasi pembayaran. Setelah diverifikasi, kamar siap!'],
            ];
        @endphp
        <ol class="relative mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            <div class="absolute left-[12%] right-[12%] top-7 hidden h-0.5 bg-linear-to-r from-brand-200 via-brand-400 to-accent-300 lg:block" aria-hidden="true"></div>
            @foreach ($steps as $i => [$title, $text])
                <li class="relative text-center">
                    <span class="relative mx-auto flex size-14 items-center justify-center rounded-2xl bg-linear-to-br from-brand-500 to-brand-700 text-xl font-extrabold text-white shadow-lg shadow-brand-600/30">{{ $i + 1 }}</span>
                    <h3 class="mt-5 font-bold text-slate-900">{{ $title }}</h3>
                    <p class="mx-auto mt-2 max-w-60 text-sm leading-relaxed text-slate-600">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- ================= TESTIMONI ================= --}}
    @if (! empty($testimonials))
        <section class="mx-auto mt-24 grid max-w-7xl items-center gap-8 px-4 sm:px-6 lg:grid-cols-[0.8fr_2fr] lg:px-8">
            <div>
                <span class="rounded-full bg-brand-100 px-3 py-1 text-xs font-bold text-brand-700">Apa Kata Mereka?</span>
                <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900">Pengalaman Penghuni</h2>
                <p class="mt-2 text-sm text-slate-600">Cerita penghuni yang sudah merasakan mudahnya sewa kamar di sini.</p>
            </div>
            <div class="grid gap-5 md:grid-cols-3">
                @foreach ($testimonials as $i => $testimonial)
                    <figure class="card flex flex-col p-5">
                        <div class="flex items-center gap-3">
                            <span @class([
                                'flex size-11 shrink-0 items-center justify-center rounded-full text-sm font-extrabold text-white',
                                'bg-linear-to-br from-brand-400 to-brand-700' => $i % 3 === 0,
                                'bg-linear-to-br from-accent-400 to-accent-700' => $i % 3 === 1,
                                'bg-linear-to-br from-violet-400 to-fuchsia-600' => $i % 3 === 2,
                            ])>{{ Str::upper(Str::substr($testimonial['name'], 0, 1)) }}</span>
                            <figcaption>
                                <p class="text-sm font-bold text-slate-900">{{ $testimonial['name'] }}</p>
                                <p class="text-xs text-slate-500">{{ $testimonial['role'] }}</p>
                            </figcaption>
                        </div>
                        <blockquote class="mt-4 flex-1 text-sm leading-relaxed text-slate-600">“{{ $testimonial['quote'] }}”</blockquote>
                        <p class="mt-4 text-sm tracking-widest text-amber-400" aria-label="5 dari 5 bintang">★★★★★</p>
                    </figure>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ================= FAQ ================= --}}
    <section id="faq" class="mx-auto mt-24 max-w-3xl scroll-mt-24 px-4 sm:px-6">
        <div class="text-center">
            <span class="rounded-full bg-brand-100 px-3 py-1 text-xs font-bold text-brand-700">FAQ</span>
            <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900">Pertanyaan yang sering ditanyakan</h2>
        </div>
        @php
            $faqs = [
                ['Apakah saya perlu membuat akun?', 'Tidak. Cukup isi form pengajuan sewa. Anda akan menerima kode pesanan dan link status pesanan lewat email.'],
                ['Kapan kamar dianggap sudah jadi milik saya?', 'Setelah pemilik mengonfirmasi, kamar ditahan untuk Anda sampai batas waktu pembayaran. Setelah pembayaran diverifikasi, kamar resmi Anda tempati.'],
                ['Bagaimana cara membayar?', 'Instruksi rekening/e-wallet dikirim setelah pengajuan dikonfirmasi. Setelah transfer, isi form konfirmasi pembayaran, unggah bukti transfer, lalu kirim notifikasi via WhatsApp.'],
                ['Saya kehilangan link status pesanan.', 'Buka menu "Cek Pesanan", lalu masukkan kode pesanan dan nomor WhatsApp yang Anda pakai saat mengajukan.'],
                ['Boleh survei lokasi dulu?', 'Tentu. Hubungi pemilik lewat tombol WhatsApp untuk mengatur jadwal survei.'],
            ];
        @endphp
        <div class="mt-10 divide-y divide-slate-200 overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200/70">
            @foreach ($faqs as [$q, $a])
                <details class="group p-5 [&_summary::-webkit-details-marker]:hidden">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-slate-900">
                        {{ $q }}
                        <svg class="size-5 shrink-0 text-brand-500 transition group-open:rotate-45" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14" stroke-linecap="round" /></svg>
                    </summary>
                    <p class="mt-3 text-sm leading-relaxed text-slate-600">{{ $a }}</p>
                </details>
            @endforeach
        </div>
    </section>

    {{-- ================= CTA ================= --}}
    <section class="mx-auto mt-24 max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="relative overflow-hidden rounded-[2rem] bg-navy-950 text-white">
            <div class="absolute inset-y-0 right-0 hidden w-[42%] opacity-80 [mask-image:linear-gradient(to_left,black_55%,transparent)] md:block" aria-hidden="true">
                <x-frontend.building :variant="3" :night="true" />
            </div>
            <div class="absolute -left-20 -top-20 size-72 rounded-full bg-brand-600/30 blur-3xl" aria-hidden="true"></div>
            <div class="relative flex flex-col gap-6 px-7 py-10 sm:px-10 md:max-w-[62%] md:flex-row md:items-center">
                <img src="{{ $brand['logo_url'] }}" alt="" width="64" height="64" class="size-16 shrink-0 rounded-2xl" />
                <div class="flex-1">
                    <h2 class="text-2xl font-extrabold">Mulai Sekarang, Temukan Kamarmu!</h2>
                    <p class="mt-1.5 text-sm text-slate-300">Pilih kamar yang masih kosong dan ajukan sewa hari ini juga.</p>
                    <div class="mt-5 flex flex-wrap gap-3">
                        <a href="#kos" class="btn !rounded-xl bg-white !py-2.5 text-navy-950 hover:bg-brand-50">Lihat Kamar Tersedia</a>
                        @if ($waLink)
                            <a href="{{ $waLink }}" target="_blank" rel="noopener" class="btn-whatsapp !rounded-xl !py-2.5"><x-frontend.wa-icon /> Chat WhatsApp</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
