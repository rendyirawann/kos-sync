<!DOCTYPE html>
<html lang="id">

<head>
    @include('partials.seo')

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" />

    @vite(['resources/css/app.css', 'resources/js/frontend.js'])

    @php
        $jsonLd = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'Organization',
                    '@id' => url('/') . '#organization',
                    'name' => $brand['name'],
                    'url' => url('/'),
                    'logo' => asset('android-chrome-512x512.png'),
                ],
                [
                    '@type' => 'WebSite',
                    '@id' => url('/') . '#website',
                    'name' => $brand['name'],
                    'url' => url('/'),
                    'description' => $brand['description'],
                    'inLanguage' => 'id-ID',
                    'publisher' => ['@id' => url('/') . '#organization'],
                ],
                [
                    '@type' => 'WebApplication',
                    'name' => $brand['name'],
                    'url' => url('/'),
                    'applicationCategory' => 'LifestyleApplication',
                    'operatingSystem' => 'Web',
                    'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'IDR'],
                ],
            ],
        ];
        $navLinks = [
            ['Beranda', route('home'), request()->routeIs('home')],
            ['Daftar Kos', route('home') . '#kos', request()->routeIs('kos.*')],
            ['Cara Sewa', route('home') . '#cara-sewa', false],
            ['FAQ', route('home') . '#faq', false],
            ['Cek Pesanan', route('booking.lookup'), request()->routeIs('booking.*')],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @stack('head')
</head>

<body class="flex min-h-dvh flex-col overflow-x-clip font-sans">
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:shadow">Lewati ke konten</a>

    <header x-data="{ open: false }" class="sticky top-0 z-40 border-b border-white/5 bg-navy-950/90 text-white backdrop-blur-md">
        <div class="mx-auto flex h-[72px] max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5" aria-label="{{ $brand['name'] }} — beranda">
                <img src="{{ $brand['logo_url'] }}" alt="{{ $brand['name'] }}" width="40" height="40" class="size-10 rounded-xl" />
                <span class="text-lg font-extrabold tracking-tight">{{ $brand['name'] }}</span>
            </a>

            <nav class="hidden items-center gap-8 text-sm font-semibold md:flex" aria-label="Navigasi utama">
                @foreach ($navLinks as [$label, $href, $active])
                    <a href="{{ $href }}" @class([
                        'relative py-2 transition hover:text-white',
                        'text-white after:absolute after:inset-x-0 after:-bottom-0.5 after:h-0.5 after:rounded-full after:bg-brand-400' => $active,
                        'text-slate-300' => ! $active,
                    ])>{{ $label }}</a>
                @endforeach
            </nav>

            <div class="flex items-center gap-2">
                <a href="{{ route('home') }}#kos" class="btn-primary hidden !rounded-full !px-5 !py-2.5 sm:inline-flex">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" stroke-linecap="round" /></svg>
                    Cari Kamar
                </a>
                <button type="button" class="inline-flex size-10 items-center justify-center rounded-lg text-white hover:bg-white/10 md:hidden"
                    @click="open = !open" :aria-expanded="open.toString()" aria-controls="menu-mobile" aria-label="Buka menu">
                    <svg x-show="!open" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" stroke-linecap="round" /></svg>
                    <svg x-show="open" x-cloak class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" stroke-linecap="round" /></svg>
                </button>
            </div>
        </div>

        <nav id="menu-mobile" x-show="open" x-cloak x-transition.opacity class="border-t border-white/10 bg-navy-950 md:hidden" aria-label="Navigasi seluler">
            <div class="mx-auto grid max-w-7xl gap-1 px-4 py-3 text-sm font-semibold">
                @foreach ($navLinks as [$label, $href])
                    <a @click="open = false" href="{{ $href }}" class="rounded-lg px-3 py-2.5 text-slate-200 hover:bg-white/10">{{ $label }}</a>
                @endforeach
            </div>
        </nav>
    </header>

    @if (session('success') || session('error'))
        <div class="mx-auto mt-4 w-full max-w-7xl px-4 sm:px-6 lg:px-8" role="status">
            @if (session('success'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">{{ session('error') }}</div>
            @endif
        </div>
    @endif

    <main id="konten" class="flex-1">
        @yield('content')
    </main>

    <footer class="mt-24 bg-navy-950 text-slate-300">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 md:grid-cols-[1.4fr_1fr_1fr] lg:px-8">
            <div>
                <img src="{{ $brand['logo_light_url'] }}" alt="{{ $brand['name'] }}" width="174" height="48" class="h-11 w-auto" loading="lazy" />
                <p class="mt-4 max-w-sm text-sm leading-relaxed text-slate-400">{{ $brand['description'] }}</p>
            </div>
            <div>
                <h2 class="text-sm font-bold uppercase tracking-wider text-white">Jelajahi</h2>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a href="{{ route('home') }}#kos" class="hover:text-white">Daftar kos &amp; kamar tersedia</a></li>
                    <li><a href="{{ route('home') }}#cara-sewa" class="hover:text-white">Cara menyewa</a></li>
                    <li><a href="{{ route('booking.lookup') }}" class="hover:text-white">Cek status pesanan</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-white">Masuk panel pemilik</a></li>
                </ul>
            </div>
            <div>
                <h2 class="text-sm font-bold uppercase tracking-wider text-white">Hubungi Pemilik</h2>
                <p class="mt-4 text-sm text-slate-400">Tanya kamar, harga, atau jadwal survei lokasi langsung ke pemilik.</p>
                @php $footerWa = \App\Support\WhatsApp::link(\App\Support\WhatsApp::ownerNumber(), 'Halo, saya ingin bertanya tentang kamar kos.'); @endphp
                @if ($footerWa)
                    <a href="{{ $footerWa }}" target="_blank" rel="noopener" class="btn-whatsapp mt-4 !rounded-full !py-2.5">
                        <x-frontend.wa-icon /> Chat WhatsApp
                    </a>
                @endif
            </div>
        </div>
        <div class="border-t border-white/10">
            <p class="mx-auto max-w-7xl px-4 py-5 text-xs text-slate-500 sm:px-6 lg:px-8">
                &copy; {{ now()->year }} {{ config('app.name') }}. All rights reserved.
            </p>
        </div>
    </footer>

    @stack('scripts')
</body>

</html>
