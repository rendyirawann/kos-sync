{{-- Header bersama: halaman publik ("Cari Kos") & panel pemilik ("Kelola Kos"). $mode: search|owner --}}
@php
    $mode = $mode ?? 'search';
    $user = auth()->user();
    $pill = 'flex items-center gap-1.5 whitespace-nowrap rounded-full px-3 py-1.5 text-xs font-semibold transition-all duration-200 sm:px-5 sm:py-2 sm:text-sm';
@endphp
<header class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/90 backdrop-blur-md">
    <div class="w-full px-4 sm:px-6 lg:px-10 2xl:px-16">
        <div class="flex h-16 items-center justify-between gap-3">
            <a href="{{ route('home') }}" class="group flex shrink-0 items-center gap-2.5" aria-label="{{ $brand['name'] }} — beranda">
                <img src="{{ $brand['logo_url'] }}" alt="{{ $brand['name'] }}" width="40" height="40"
                    class="size-10 rounded-xl shadow-sm shadow-brand-600/20 transition-transform group-hover:scale-105" />
                {{-- Di layar < 420px hanya logo yang tampil agar pilihan mode tidak terlipat. --}}
                <span class="hidden text-left min-[420px]:block">
                    <span class="block text-xl font-extrabold leading-none tracking-tight text-slate-900">Kos<span class="text-brand-600">Sync</span></span>
                    <span class="hidden text-[11px] font-medium text-slate-500 sm:block">{{ $brand['tagline'] }}</span>
                </span>
            </a>

            <nav class="flex shrink-0 items-center rounded-full border border-slate-200/80 bg-slate-100 p-1 shadow-inner" aria-label="Mode">
                <a href="{{ route('home') }}" @class([$pill, 'bg-brand-600 text-white shadow-sm' => $mode === 'search', 'text-slate-600 hover:text-slate-900' => $mode !== 'search'])
                    @if ($mode === 'search') aria-current="page" @endif>
                    <i data-lucide="search" class="hidden size-3.5 min-[360px]:block sm:size-4"></i><span>Cari Kos</span>
                </a>
                <a href="{{ route('owner.dashboard') }}" @class([$pill, 'bg-brand-600 text-white shadow-sm' => $mode === 'owner', 'text-slate-600 hover:text-slate-900' => $mode !== 'owner'])
                    @if ($mode === 'owner') aria-current="page" @endif>
                    <i data-lucide="layout-dashboard" class="hidden size-3.5 min-[360px]:block sm:size-4"></i><span>Kelola Kos</span>
                </a>
            </nav>

            <div class="flex items-center gap-2 sm:gap-3">
                @if ($mode === 'search')
                    <button type="button" @click="$store.favorites.open = true; $nextTick(() => window.renderIcons())"
                        class="relative rounded-xl p-2.5 text-slate-600 transition-colors hover:bg-brand-50 hover:text-brand-600" title="Kos Tersimpan" aria-label="Kos tersimpan">
                        <i data-lucide="heart" class="size-5"></i>
                        <span x-cloak x-show="$store.favorites.count > 0" x-text="$store.favorites.count"
                            class="absolute -right-0.5 -top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-500 px-1 text-[11px] font-bold text-white shadow-sm"></span>
                    </button>
                @endif

                @if ($user)
                    <div class="flex items-center gap-2.5 sm:border-l sm:border-slate-200 sm:pl-2">
                        <span class="hidden size-9 items-center justify-center rounded-full border border-brand-200 sm:flex bg-brand-100 text-sm font-bold text-brand-700">{{ $user->initials }}</span>
                        <span class="hidden text-left md:block">
                            <span class="block text-xs font-bold leading-tight text-slate-800">{{ Str::limit($user->name, 18) }}</span>
                            <span class="block text-[11px] text-slate-500">{{ $mode === 'owner' ? 'Pemilik Kos' : 'Masuk sebagai pengelola' }}</span>
                        </span>
                        @if ($mode === 'owner')
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-rose-600" title="Keluar" aria-label="Keluar">
                                    <i data-lucide="log-out" class="size-4"></i>
                                </button>
                            </form>
                        @endif
                    </div>
                @else
                    <a href="{{ route('booking.lookup') }}" class="hidden items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100 hover:text-slate-900 sm:inline-flex">
                        <i data-lucide="receipt" class="size-4"></i> Cek Pesanan
                    </a>
                @endif
            </div>
        </div>
    </div>
</header>
