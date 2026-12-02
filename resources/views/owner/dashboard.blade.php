@extends('owner.layout')

@section('title', 'Ringkasan Kelola Kos')
@section('eyebrow', 'Ringkasan')
@section('heading', 'Halo, ' . Str::before(auth()->user()->name, ' ') . ' 👋')

@section('actions')
    @can('kos.manage')
        <a href="{{ route('rooms.create') }}" class="btn-primary"><i data-lucide="plus" class="size-4"></i> Tambah Kamar</a>
    @endcan
@endsection

@section('content')
    @php $money = fn ($v) => \App\Support\Money::idr($v); @endphp

    {{-- Alert penagihan --}}
    @if ($kpi['overdue_count'] > 0 || $kpi['payment_review'] > 0 || $kpi['pending_bookings'] > 0)
        <div class="grid gap-3 md:grid-cols-3">
            @if ($kpi['overdue_count'] > 0)
                <a href="{{ route('invoices.index', ['status' => 'overdue']) }}" class="flex items-center gap-3 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 hover:bg-rose-100">
                    <i data-lucide="bell-ring" class="size-5 shrink-0"></i><span><b>{{ $kpi['overdue_count'] }} tagihan terlambat</b> — pengingat otomatis tetap berjalan.</span>
                </a>
            @endif
            @if ($kpi['payment_review'] > 0)
                <a href="{{ route('invoices.index', ['status' => 'payment_review']) }}" class="flex items-center gap-3 rounded-2xl border border-sky-200 bg-sky-50 p-4 text-sm text-sky-800 hover:bg-sky-100">
                    <i data-lucide="receipt" class="size-5 shrink-0"></i><span><b>{{ $kpi['payment_review'] }} bukti bayar</b> menunggu verifikasi Anda.</span>
                </a>
            @endif
            @if ($kpi['pending_bookings'] > 0)
                <a href="{{ route('bookings.index', ['status' => 'pending']) }}" class="flex items-center gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800 hover:bg-amber-100">
                    <i data-lucide="inbox" class="size-5 shrink-0"></i><span><b>{{ $kpi['pending_bookings'] }} pengajuan sewa</b> baru perlu dikonfirmasi.</span>
                </a>
            @endif
        </div>
    @endif

    {{-- KPI --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['Pendapatan Bulan Ini', $money($kpi['revenue']), 'banknote', 'bg-brand-50 text-brand-600', 'Pembayaran terverifikasi', 'text-emerald-600'],
            ['Tingkat Okupansi', $kpi['occupancy'] . '%', 'building-2', 'bg-blue-50 text-blue-600', $kpi['occupied'] . ' dari ' . $kpi['rooms'] . ' kamar terisi', 'text-slate-500'],
            ['Tagihan Belum Lunas', $money($kpi['unpaid_amount']), 'clock', 'bg-amber-50 text-amber-600', $kpi['unpaid_count'] . ' tagihan · ' . $kpi['overdue_count'] . ' terlambat', 'text-amber-600'],
            ['Pengajuan Sewa Baru', $kpi['pending_bookings'] . ' Pengajuan', 'inbox', 'bg-rose-50 text-rose-600', $kpi['available'] . ' kamar masih kosong', 'text-slate-500'],
        ] as [$label, $value, $icon, $tone, $sub, $subTone])
            <div class="card p-5">
                <div class="mb-3 flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">{{ $label }}</span>
                    <span class="flex size-9 items-center justify-center rounded-xl {{ $tone }}"><i data-lucide="{{ $icon }}" class="size-4"></i></span>
                </div>
                <p class="text-xl font-extrabold tracking-tight text-slate-900 sm:text-2xl">{{ $value }}</p>
                <p class="mt-1 text-xs font-medium {{ $subTone }}">{{ $sub }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
        {{-- Grafik pendapatan --}}
        <div class="card p-6 xl:col-span-7">
            <div class="mb-6">
                <h2 class="text-base font-bold text-slate-900">Tren Pendapatan (6 Bulan Terakhir)</h2>
                <p class="text-xs text-slate-500">Pembayaran sewa terverifikasi per bulan</p>
            </div>
            @php $max = max(1, collect($chart)->max('value')); @endphp
            <div class="flex h-56 items-end justify-between gap-3 border-b border-slate-100 pb-2 pt-6 sm:gap-5">
                @foreach ($chart as $bar)
                    @php $pct = max(6, (int) round($bar['value'] / $max * 100)); @endphp
                    <div class="group flex h-full flex-1 flex-col items-center justify-end gap-2">
                        <span class="text-[11px] font-bold {{ $bar['current'] ? 'text-brand-700' : 'text-slate-500' }}">{{ \App\Support\Money::short($bar['value']) }}</span>
                        <div class="w-full max-w-[44px] rounded-t-xl transition-all duration-500 {{ $bar['current'] ? 'bg-linear-to-t from-brand-700 to-brand-500 shadow-md shadow-brand-600/20' : 'bg-slate-200 group-hover:bg-brand-200' }}" style="height: {{ $pct }}%"></div>
                        <span class="text-xs font-semibold {{ $bar['current'] ? 'text-slate-900' : 'text-slate-400' }}">{{ $bar['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Jatuh tempo terdekat --}}
        <div class="card flex flex-col p-6 xl:col-span-5">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-900">Jatuh Tempo Terdekat</h2>
                @can('booking.manage')
                    <a href="{{ route('invoices.index') }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700">Semua tagihan →</a>
                @endcan
            </div>
            <div class="max-h-64 flex-1 space-y-3 overflow-y-auto pr-1">
                @forelse ($dueSoon as $invoice)
                    @php $st = $invoice->displayStatus(); @endphp
                    <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 p-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold text-slate-900">{{ $invoice->booking->customer_name }}</p>
                            <p class="text-xs text-slate-500">{{ $invoice->room->code }} · {{ $invoice->property->name }} · {{ $money($invoice->amount) }}</p>
                        </div>
                        <x-owner.badge :tone="$st['tone']">{{ $st['label'] }}</x-owner.badge>
                    </div>
                @empty
                    <div class="flex flex-1 flex-col items-center justify-center py-8 text-center">
                        <i data-lucide="check-check" class="mb-2 size-8 text-emerald-500"></i>
                        <p class="text-sm font-semibold text-slate-700">Tidak ada tagihan mendesak</p>
                        <p class="text-xs text-slate-500">Tagihan dalam 3 hari ke depan akan muncul di sini.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Aktivitas --}}
    <div class="card p-6">
        <h2 class="mb-4 text-base font-bold text-slate-900">Aktivitas Terbaru</h2>
        <div class="space-y-3.5">
            @forelse ($activities as $act)
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-lg {{ $act['tone'] }}"><i data-lucide="{{ $act['icon'] }}" class="size-4"></i></span>
                    <div class="min-w-0">
                        <p class="text-xs font-medium leading-snug text-slate-800">{{ $act['text'] }}</p>
                        <span class="text-[11px] text-slate-400">{{ $act['time']->diffForHumans() }}</span>
                    </div>
                </div>
            @empty
                <p class="text-sm text-slate-500">Belum ada aktivitas.</p>
            @endforelse
        </div>
    </div>
@endsection
