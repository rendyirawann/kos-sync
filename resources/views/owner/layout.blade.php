<!DOCTYPE html>
<html lang="id" class="scroll-smooth">

<head>
    @include('partials.seo', ['noindex' => true])
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" />
    @vite(['resources/css/app.css', 'resources/js/frontend.js'])
</head>

<body class="flex min-h-screen flex-col overflow-x-clip font-sans antialiased">
    @include('frontend.partials.header', ['mode' => 'owner'])

    @php
        $user = auth()->user();
        $nav = array_filter([
            $user->can('owner.access') ? ['owner.dashboard', 'owner.dashboard', 'pie-chart', 'Ringkasan', null] : null,
            $user->can('kos.manage') ? ['properties.index', 'properties.*|room-types.*', 'building-2', 'Kos & Tipe Kamar', null] : null,
            $user->can('kos.manage') ? ['rooms.index', 'rooms.*', 'door-open', 'Manajemen Kamar', null] : null,
            $user->can('booking.manage') ? ['bookings.index', 'bookings.*', 'calendar-check', 'Pemesanan', $ownerBadges['bookings'] ?: null] : null,
            $user->can('booking.manage') ? ['invoices.index', 'invoices.*', 'receipt', 'Tagihan & Pembayaran', $ownerBadges['invoices'] ?: null] : null,
            $user->can('kos.manage') ? ['facilities.index', 'facilities.*', 'list-checks', 'Fasilitas', null] : null,
            $user->can('kos.manage') ? ['kos-settings.edit', 'kos-settings.*', 'settings', 'Pengaturan Kos', null] : null,
        ]);
    @endphp

    <main id="konten" class="flex-1">
        <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
            <div class="mb-6 flex flex-col justify-between gap-4 md:flex-row md:items-center">
                <div>
                    <div class="mb-1 flex items-center gap-2">
                        <span class="rounded-md bg-brand-100 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider text-brand-700">@yield('eyebrow', 'Kelola Kos')</span>
                        <span class="text-xs text-slate-500">Periode: {{ now()->translatedFormat('F Y') }}</span>
                    </div>
                    <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">@yield('heading')</h1>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">@yield('actions')</div>
            </div>

            <div class="flex flex-col gap-6 lg:flex-row">
                <aside class="shrink-0 lg:w-64">
                    <nav class="no-scrollbar flex gap-1 overflow-x-auto rounded-2xl border border-slate-200/80 bg-white p-2 shadow-sm lg:flex-col" aria-label="Menu Kelola Kos">
                        @foreach ($nav as [$route, $pattern, $icon, $label, $badge])
                            @php $active = request()->routeIs(...explode('|', $pattern)); @endphp
                            <a href="{{ route($route) }}" @class([
                                'flex items-center gap-3 whitespace-nowrap rounded-xl px-4 py-3 text-sm font-semibold transition-all',
                                'bg-brand-50 text-brand-700' => $active,
                                'text-slate-600 hover:bg-slate-50 hover:text-slate-900' => ! $active,
                            ]) @if ($active) aria-current="page" @endif>
                                <i data-lucide="{{ $icon }}" class="size-4"></i>
                                <span class="flex-1">{{ $label }}</span>
                                @if ($badge)
                                    <span class="rounded-full bg-rose-500 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white">{{ $badge }}</span>
                                @endif
                            </a>
                        @endforeach
                        @role('Superadmin|superadmin')
                            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 whitespace-nowrap rounded-xl px-4 py-3 text-sm font-semibold text-slate-500 hover:bg-slate-50 hover:text-slate-900 lg:mt-1 lg:border-t lg:border-slate-100 lg:pt-4">
                                <i data-lucide="shield-check" class="size-4"></i> <span>Panel Sistem</span>
                            </a>
                        @endrole
                    </nav>

                    <div class="mt-4 hidden rounded-2xl bg-linear-to-br from-slate-900 to-slate-800 p-5 text-white shadow-sm lg:block">
                        <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-brand-400">
                            <i data-lucide="sparkles" class="size-4"></i><span>Penagihan Otomatis</span>
                        </div>
                        <p class="mb-3 text-xs leading-relaxed text-slate-300">
                            Pengingat dikirim otomatis H-{{ str_replace(',', ', H-', (string) \App\Support\KosSettings::get('reminder_days_before')) }} sebelum jatuh tempo dan berkala saat terlambat. Anda tidak perlu menagih langsung.
                        </p>
                        @can('booking.manage')
                            <a href="{{ route('invoices.index') }}" class="block w-full rounded-lg bg-white/10 py-2 text-center text-xs font-semibold transition-colors hover:bg-white/20">Cek Tagihan Sekarang</a>
                        @endcan
                    </div>
                </aside>

                <div class="min-w-0 flex-1 space-y-6">
                    @if ($errors->any())
                        <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert">
                            <p class="font-bold">Mohon periksa kembali isian berikut:</p>
                            <ul class="mt-1 list-inside list-disc">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    @yield('content')
                </div>
            </div>
        </div>
    </main>

    <footer class="mt-12 border-t border-slate-200/80 bg-white">
        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-4 py-6 text-xs text-slate-500 sm:flex-row sm:px-6 lg:px-8">
            <div class="flex items-center gap-2"><span class="font-bold text-slate-800">{{ config('app.name') }}</span><span>•</span><span>Panel Pemilik Kos</span></div>
            <p>&copy; {{ now()->year }} {{ config('app.name') }}. All rights reserved.</p>
        </div>
    </footer>

    @include('frontend.partials.toasts')
    @stack('scripts')
</body>

</html>
