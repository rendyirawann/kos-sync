@extends('owner.layout')

@section('title', 'Tagihan & Pembayaran')
@section('eyebrow', 'Tagihan')
@section('heading', 'Tagihan & Pembayaran')

@section('actions')
    <form method="POST" action="{{ route('invoices.run') }}">
        @csrf
        <button type="submit" class="btn-outline"><i data-lucide="rotate-ccw" class="size-4"></i> Proses Tagihan Sekarang</button>
    </form>
@endsection

@section('content')
    {{-- Status otomatisasi --}}
    <div class="card flex flex-col gap-4 p-5 md:flex-row md:items-center">
        <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-brand-600"><i data-lucide="bell-ring" class="size-5"></i></span>
        <div class="flex-1 text-sm">
            <p class="font-bold text-slate-900">Penagihan otomatis aktif setiap hari pukul 08.00 WIB</p>
            <p class="text-slate-500">
                Tagihan dibuat {{ \App\Support\KosSettings::get('invoice_lookahead_days') }} hari sebelum jatuh tempo; pengingat dikirim H-{{ str_replace(',', ', H-', (string) \App\Support\KosSettings::get('reminder_days_before')) }}
                dan tiap {{ \App\Support\KosSettings::get('overdue_reminder_every_days') }} hari saat terlambat.
                Kanal: <b>Email</b>{!! $gatewayEnabled ? ' + <b>WhatsApp otomatis</b>' : ' · WhatsApp lewat tombol <b>Ingatkan WA</b> (gateway belum diaktifkan)' !!}.
            </p>
        </div>
        @can('kos.manage')
            <a href="{{ route('kos-settings.edit') }}#penagihan" class="btn-light shrink-0"><i data-lucide="settings" class="size-4"></i> Atur</a>
        @endcan
    </div>

    <div class="card overflow-hidden">
        <div class="flex flex-col justify-between gap-3 border-b border-slate-100 p-5 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Tagihan Bulanan Penghuni</h2>
                <p class="text-xs text-slate-500">Pantau pembayaran sewa dan kirim pengingat dengan satu klik.</p>
            </div>
            <div class="no-scrollbar flex items-center gap-1.5 overflow-x-auto">
                @foreach ([
                    'open' => 'Belum Lunas (' . $counts['open'] . ')',
                    'overdue' => 'Terlambat (' . $counts['overdue'] . ')',
                    'payment_review' => 'Bukti Dicek (' . $counts['payment_review'] . ')',
                    'paid' => 'Lunas',
                    'all' => 'Semua',
                ] as $key => $label)
                    <a href="{{ route('invoices.index', array_filter(['status' => $key, 'property' => $filters['property']])) }}" @class([
                        'whitespace-nowrap rounded-lg px-3.5 py-1.5 text-xs font-semibold',
                        'bg-brand-600 text-white' => $filters['status'] === $key,
                        'bg-slate-100 text-slate-600 hover:bg-slate-200' => $filters['status'] !== $key,
                    ])>{{ $label }}</a>
                @endforeach
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left">
                <thead>
                    <tr class="border-b border-slate-200/80 bg-slate-50/80 text-xs uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3.5 font-semibold">Penghuni &amp; Kamar</th>
                        <th class="px-5 py-3.5 font-semibold">Periode / Jatuh Tempo</th>
                        <th class="px-5 py-3.5 font-semibold">Nominal</th>
                        <th class="px-5 py-3.5 font-semibold">Status</th>
                        <th class="px-5 py-3.5 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse ($invoices as $invoice)
                        @php
                            $st = $invoice->displayStatus();
                            $pending = $invoice->payments->first(fn ($p) => $p->status->value === 'pending');
                        @endphp
                        <tr class="align-top transition-colors hover:bg-slate-50/70">
                            <td class="px-5 py-4">
                                <p class="font-bold text-slate-900">{{ $invoice->booking->customer_name }}</p>
                                <p class="text-xs text-slate-500">{{ $invoice->room->code }} · {{ $invoice->property->name }} · +{{ $invoice->booking->customer_phone }}</p>
                                <a href="{{ route('bookings.show', $invoice->booking_id) }}" class="text-[11px] font-semibold text-brand-600 hover:underline">{{ $invoice->booking->code }}</a>
                            </td>
                            <td class="px-5 py-4">
                                <p class="font-medium text-slate-700">{{ $invoice->periodLabel() }}</p>
                                <p class="text-xs text-slate-500">{{ $invoice->due_date->translatedFormat('d M Y') }}</p>
                                @if ($invoice->reminder_count > 0)
                                    <p class="mt-1 text-[11px] text-slate-400" title="Pengingat terakhir">
                                        <i data-lucide="send" class="size-3"></i> {{ $invoice->reminder_count }}× diingatkan · {{ $invoice->last_reminded_at?->diffForHumans() }}{{ $invoice->last_reminder_channels ? ' (' . $invoice->last_reminder_channels . ')' : '' }}
                                    </p>
                                @endif
                            </td>
                            <td class="px-5 py-4 font-bold text-slate-900">{{ \App\Support\Money::idr($invoice->amount) }}</td>
                            <td class="px-5 py-4">
                                <x-owner.badge :tone="$st['tone']" class="!text-xs">{{ $st['label'] }}</x-owner.badge>
                                @if ($invoice->paid_via && $invoice->status->value === 'paid')
                                    <p class="mt-1 text-[11px] text-slate-400">via {{ $invoice->paid_via }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right">
                                <div class="inline-flex flex-wrap items-center justify-end gap-2" x-data="{ pay: false }">
                                    @if ($pending)
                                        <a href="{{ route('bookings.payments.proof', [$invoice->booking_id, $pending]) }}" target="_blank" rel="noopener" class="btn-light !px-3 !py-1.5 !text-xs"><i data-lucide="eye" class="size-3.5"></i> Bukti</a>
                                        <form method="POST" action="{{ route('bookings.payments.verify', [$invoice->booking_id, $pending]) }}">
                                            @csrf
                                            <button type="submit" class="btn-primary !px-3 !py-1.5 !text-xs"><i data-lucide="check" class="size-3.5"></i> Verifikasi</button>
                                        </form>
                                        <form method="POST" action="{{ route('bookings.payments.reject', [$invoice->booking_id, $pending]) }}"
                                            onsubmit="const n = prompt('Alasan menolak bukti pembayaran:'); if (!n) return false; this.note.value = n;">
                                            @csrf
                                            <input type="hidden" name="note" />
                                            <button type="submit" class="btn-danger !px-3 !py-1.5 !text-xs">Tolak</button>
                                        </form>
                                    @elseif ($invoice->status->value === 'unpaid')
                                        <button type="button" @click="pay = !pay" class="btn-primary !px-3 !py-1.5 !text-xs">Tandai Lunas</button>
                                        @if ($waLinks[$invoice->id] ?? null)
                                            <a href="{{ $waLinks[$invoice->id] }}" target="_blank" rel="noopener" class="btn-whatsapp !px-3 !py-1.5 !text-xs"><i data-lucide="message-circle" class="size-3.5"></i> Ingatkan WA</a>
                                        @endif
                                        <form method="POST" action="{{ route('invoices.remind', $invoice) }}">
                                            @csrf
                                            <button type="submit" class="btn-light !px-3 !py-1.5 !text-xs" title="Kirim pengingat sekarang (email{{ $gatewayEnabled ? ' + WhatsApp' : '' }})"><i data-lucide="mail" class="size-3.5"></i> Kirim Pengingat</button>
                                        </form>
                                        <form method="POST" action="{{ route('invoices.paid', $invoice) }}" x-show="pay" x-cloak class="mt-2 flex w-full items-center justify-end gap-2">
                                            @csrf
                                            <label class="sr-only" for="via-{{ $invoice->id }}">Metode</label>
                                            <select id="via-{{ $invoice->id }}" name="paid_via" class="form-input !w-auto !py-1.5 !text-xs">
                                                @foreach (config('kos.payment_methods') as $method)
                                                    <option value="{{ $method }}" @selected($method === 'Tunai')>{{ $method }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="btn-primary !px-3 !py-1.5 !text-xs">Simpan</button>
                                        </form>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-xs font-medium text-slate-400"><i data-lucide="check-check" class="size-4 text-emerald-500"></i> {{ $invoice->status->value === 'paid' ? 'Terbayar' : $invoice->status->label() }}</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-14 text-center">
                                <i data-lucide="receipt" class="mx-auto mb-2 size-8 text-slate-300"></i>
                                <p class="text-sm font-semibold text-slate-700">Tidak ada tagihan di kategori ini</p>
                                <p class="text-xs text-slate-500">Tagihan bulanan dibuat otomatis untuk penghuni aktif menjelang jatuh tempo.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($invoices->hasPages())
            <div class="border-t border-slate-100 p-4">{{ $invoices->links() }}</div>
        @endif
    </div>
@endsection
