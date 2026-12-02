@extends('owner.layout')

@section('title', 'Pemesanan')
@section('eyebrow', 'Pemesanan')
@section('heading', 'Pengajuan Sewa & Penghuni')

@section('content')
    <div class="card p-4 sm:p-5">
        <form method="GET" class="grid gap-3 md:grid-cols-12">
            <div class="relative md:col-span-5">
                <label for="q" class="sr-only">Cari</label>
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400"><i data-lucide="search" class="size-4"></i></span>
                <input id="q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari kode, nama, email, atau nomor WA…" class="form-input !pl-10" />
            </div>
            <div class="md:col-span-3">
                <label for="property" class="sr-only">Kos</label>
                <select id="property" name="property" class="form-input">
                    <option value="">Semua kos</option>
                    @foreach ($properties as $p)
                        <option value="{{ $p->id }}" @selected((int) ($filters['property'] ?? 0) === $p->id)>{{ $p->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-3">
                <label for="status" class="sr-only">Status</label>
                <select id="status" name="status" class="form-input">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $s)
                        <option value="{{ $s->value }}" @selected(($filters['status'] ?? null) === $s->value)>{{ $s->label() }} ({{ $counts[$s->value] ?? 0 }})</option>
                    @endforeach
                </select>
            </div>
            <button class="btn-primary md:col-span-1" type="submit" aria-label="Terapkan filter"><i data-lucide="sliders-horizontal" class="size-4"></i></button>
        </form>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-slate-200/80 bg-slate-50/80 text-xs uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3.5 font-semibold">Penyewa</th>
                        <th class="px-5 py-3.5 font-semibold">Kos / Kamar</th>
                        <th class="px-5 py-3.5 font-semibold">Mulai &amp; Durasi</th>
                        <th class="px-5 py-3.5 font-semibold">Tagihan Awal</th>
                        <th class="px-5 py-3.5 font-semibold">Status</th>
                        <th class="px-5 py-3.5"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($bookings as $booking)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-4">
                                <p class="font-bold text-slate-900">{{ $booking->customer_name }}</p>
                                <p class="font-mono text-[11px] text-slate-500">{{ $booking->code }} · {{ $booking->created_at->diffForHumans() }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-800">{{ $booking->property->name }}</p>
                                <p class="text-xs text-slate-500">Kamar {{ $booking->room->code }} · {{ $booking->roomType->name }}</p>
                            </td>
                            <td class="px-5 py-4 text-slate-700">{{ $booking->start_date->translatedFormat('d M Y') }}<span class="block text-xs text-slate-500">{{ $booking->duration_months }} bulan</span></td>
                            <td class="px-5 py-4 font-bold text-slate-900">{{ \App\Support\Money::idr($booking->total_amount) }}</td>
                            <td class="px-5 py-4"><x-owner.badge :tone="$booking->status->color()" class="!text-xs">{{ $booking->status->label() }}</x-owner.badge></td>
                            <td class="px-5 py-4 text-right"><a href="{{ route('bookings.show', $booking) }}" class="btn-light !px-3 !py-1.5 !text-xs">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-14 text-center text-sm text-slate-500">Belum ada pemesanan yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($bookings->hasPages())
            <div class="border-t border-slate-100 p-4">{{ $bookings->links() }}</div>
        @endif
    </div>
@endsection
