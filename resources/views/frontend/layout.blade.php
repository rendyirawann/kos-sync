<!DOCTYPE html>
<html lang="id" class="scroll-smooth">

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
    @endphp
    <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @stack('head')
</head>

<body class="flex min-h-screen flex-col overflow-x-clip font-sans antialiased">
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:shadow">Lewati ke konten</a>

    @include('frontend.partials.header', ['mode' => 'search'])

    <main id="konten" class="flex-1">
        @yield('content')
    </main>

    <footer class="mt-12 border-t border-slate-200/80 bg-white">
        <div class="flex flex-col items-center justify-between gap-4 py-6 text-xs text-slate-500 sm:flex-row w-full px-4 sm:px-6 lg:px-10 2xl:px-16">
            <div class="flex flex-wrap items-center justify-center gap-2">
                <span class="font-bold text-slate-800">{{ config('app.name') }}</span>
                <span aria-hidden="true">•</span>
                <span>{{ $brand['tagline'] }}</span>
                <span aria-hidden="true">•</span>
                <a href="{{ route('booking.lookup') }}" class="hover:text-brand-700">Cek Pesanan</a>
                @php $footerWa = \App\Support\WhatsApp::link(\App\Support\WhatsApp::ownerNumber(), 'Halo, saya ingin bertanya tentang kamar kos.'); @endphp
                @if ($footerWa)
                    <span aria-hidden="true">•</span>
                    <a href="{{ $footerWa }}" target="_blank" rel="noopener" class="hover:text-brand-700">Hubungi Pemilik (WhatsApp)</a>
                @endif
            </div>
            <p>&copy; {{ now()->year }} {{ config('app.name') }}. All rights reserved.</p>
        </div>
    </footer>

    {{-- Modal kos tersimpan --}}
    <div x-data x-cloak x-show="$store.favorites.open" x-transition.opacity @keydown.escape.window="$store.favorites.open = false"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="fav-title">
        <div @click.outside="$store.favorites.open = false" class="flex max-h-[80vh] w-full max-w-lg flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-100 p-5">
                <div class="flex items-center gap-2">
                    <i data-lucide="heart" class="size-5 fill-rose-500 text-rose-500"></i>
                    <h2 id="fav-title" class="text-lg font-bold text-slate-900">Kos Tersimpan</h2>
                </div>
                <button type="button" @click="$store.favorites.open = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700" aria-label="Tutup">
                    <i data-lucide="x" class="size-5"></i>
                </button>
            </div>
            <div class="flex-1 space-y-3 overflow-y-auto p-5">
                <template x-if="$store.favorites.count === 0">
                    <div class="py-8 text-center">
                        <p class="text-sm font-semibold text-slate-700">Belum ada kos tersimpan</p>
                        <p class="mt-1 text-xs text-slate-500">Klik ikon hati pada kartu kos untuk menyimpannya di sini.</p>
                    </div>
                </template>
                <template x-for="kos in $store.favorites.items" :key="kos.slug">
                    <div class="flex items-center gap-3 rounded-xl border border-slate-200/80 p-3 transition-colors hover:border-brand-300">
                        <div class="flex size-14 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-lg font-extrabold text-brand-700" x-text="kos.name.charAt(0)"></div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-bold text-slate-900" x-text="kos.name"></p>
                            <p class="truncate text-xs text-slate-500" x-text="kos.location"></p>
                            <p class="mt-1 text-xs font-bold text-brand-600" x-text="window.rupiah(kos.price) + ' / bulan'"></p>
                        </div>
                        <a :href="kos.url" class="rounded-lg bg-brand-50 px-3 py-1.5 text-xs font-semibold text-brand-700 hover:bg-brand-100">Lihat</a>
                    </div>
                </template>
            </div>
        </div>
    </div>

    @include('frontend.partials.toasts')
    @stack('scripts')
</body>

</html>
