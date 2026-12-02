@extends('owner.layout')

@section('title', 'Pesanan ' . $booking->code)
@section('eyebrow', 'Pemesanan')
@section('heading', $booking->customer_name)

@section('actions')
    <a href="{{ route('bookings.index') }}" class="btn-light"><i data-lucide="arrow-left" class="size-4"></i> Kembali</a>
    @if ($waCustomer)
        <a href="{{ $waCustomer }}" target="_blank" rel="noopener" class="btn-whatsapp-solid"><i data-lucide="message-circle" class="size-4"></i> WhatsApp Penyewa</a>
    @endif
@endsection

@section('content')
    @php $money = fn ($v) => \App\Support\Money::idr($v); $s = $booking->status; @endphp

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <div class="card p-6">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="font-mono text-xs text-slate-500">{{ $booking->code }}</p>
                        <h2 class="text-lg font-bold text-slate-900">{{ $booking->property->name }} · Kamar {{ $booking->room->code }}</h2>
                    </div>
                    <x-owner.badge :tone="$s->color()" class="!text-xs">{{ $s->label() }}</x-owner.badge>
                </div>
                <dl class="grid gap-x-8 gap-y-2.5 text-sm sm:grid-cols-2">
                    @foreach ([
                        'Tipe kamar' => $booking->roomType->name,
                        'Mulai sewa' => $booking->start_date->translatedFormat('d F Y'),
                        'Durasi' => $booking->duration_months . ' bulan (s.d. ' . $booking->endDate()->translatedFormat('d M Y') . ')',
                        'Sewa / bulan' => $money($booking->monthly_price),
                        'Deposit' => $money($booking->deposit),
                        'Tagihan awal' => $money($booking->total_amount),
                        'WhatsApp' => '+' . $booking->customer_phone,
                        'Email' => $booking->customer_email,
                        'Jenis kelamin' => $booking->customer_gender ? ucfirst($booking->customer_gender) : '-',
                        'Pekerjaan' => $booking->customer_occupation ?: '-',
                        'Diajukan' => $booking->created_at->translatedFormat('d M Y H:i'),
                        'Batas bayar' => $booking->payment_due_at?->translatedFormat('d M Y H:i') ?? '-',
                    ] as $label => $value)
                        <div class="flex justify-between gap-3 border-b border-slate-100 pb-2"><dt class="text-slate-500">{{ $label }}</dt><dd class="text-right font-semibold text-slate-800">{{ $value }}</dd></div>
                    @endforeach
                </dl>
                @if ($booking->notes)
                    <p class="mt-4 rounded-xl bg-slate-50 p-3 text-sm text-slate-600"><b>Catatan penyewa:</b> {{ $booking->notes }}</p>
                @endif
                @if ($booking->admin_notes)
                    <p class="mt-3 rounded-xl bg-amber-50 p-3 text-sm text-amber-800"><b>Catatan pemilik:</b> {{ $booking->admin_notes }}</p>
                @endif
            </div>

            {{-- Pembayaran --}}
            <div class="card p-6">
                <h2 class="mb-4 text-base font-bold text-slate-900">Konfirmasi Pembayaran</h2>
                <div class="space-y-3">
                    @forelse ($booking->payments as $payment)
                        <div class="rounded-xl border border-slate-200/80 p-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="text-sm">
                                    <p class="font-bold text-slate-900">{{ $money($payment->amount) }} · {{ $payment->payment_method }}</p>
                                    <p class="text-xs text-slate-500">
                                        {{ $payment->invoice ? 'Tagihan ' . $payment->invoice->periodLabel() : 'Pembayaran awal' }} ·
                                        a.n. {{ $payment->payer_name }} · {{ $payment->transferred_at->translatedFormat('d M Y') }}
                                    </p>
                                    @if ($payment->notes)<p class="mt-1 text-xs text-slate-600">“{{ $payment->notes }}”</p>@endif
                                    @if ($payment->review_notes)<p class="mt-1 text-xs text-slate-500">Catatan verifikasi: {{ $payment->review_notes }}</p>@endif
                                </div>
                                <x-owner.badge :tone="$payment->status->color()">{{ $payment->status->label() }}</x-owner.badge>
                            </div>
                            <div class="mt-3 flex flex-wrap gap-2">
                                @if ($payment->proof_path)
                                    <a href="{{ route('bookings.payments.proof', [$booking, $payment]) }}" target="_blank" rel="noopener" class="btn-light !px-3 !py-1.5 !text-xs"><i data-lucide="eye" class="size-3.5"></i> Lihat bukti</a>
                                @endif
                                @if ($payment->status->value === 'pending')
                                    <form method="POST" action="{{ route('bookings.payments.verify', [$booking, $payment]) }}">
                                        @csrf
                                        <button type="submit" class="btn-primary !px-3 !py-1.5 !text-xs"><i data-lucide="check" class="size-3.5"></i> Verifikasi</button>
                                    </form>
                                    <form method="POST" action="{{ route('bookings.payments.reject', [$booking, $payment]) }}" class="flex gap-2" x-data="{ open: false }">
                                        @csrf
                                        <button type="button" x-show="!open" @click="open = true" class="btn-danger !px-3 !py-1.5 !text-xs">Tolak</button>
                                        <input x-show="open" x-cloak name="note" required maxlength="255" placeholder="Alasan penolakan" class="form-input !py-1.5 !text-xs" />
                                        <button x-show="open" x-cloak type="submit" class="btn-danger !px-3 !py-1.5 !text-xs">Kirim</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada konfirmasi pembayaran.</p>
                    @endforelse
                </div>
            </div>

            @if ($booking->invoices->isNotEmpty())
                <div class="card p-6">
                    <div class="mb-3 flex items-center justify-between"><h2 class="text-base font-bold text-slate-900">Tagihan Bulanan</h2><a href="{{ route('invoices.index', ['status' => 'all']) }}" class="text-xs font-semibold text-brand-600">Kelola →</a></div>
                    <ul class="divide-y divide-slate-100 text-sm">
                        @foreach ($booking->invoices as $invoice)
                            @php $st = $invoice->displayStatus(); @endphp
                            <li class="flex items-center justify-between py-2.5">
                                <span>{{ $invoice->periodLabel() }} · <b>{{ $money($invoice->amount) }}</b> <span class="text-xs text-slate-500">(jatuh tempo {{ $invoice->due_date->translatedFormat('d M') }})</span></span>
                                <x-owner.badge :tone="$st['tone']">{{ $st['label'] }}</x-owner.badge>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        {{-- Aksi --}}
        <aside class="space-y-4">
            <div class="card p-5">
                <h2 class="mb-3 text-sm font-bold text-slate-900">Tindakan</h2>
                <p class="mb-4 text-xs text-slate-500">{{ $s->customerHint() }}</p>
                <div class="space-y-2.5">
                    @if ($s->canBeConfirmed())
                        <form method="POST" action="{{ route('bookings.confirm', $booking) }}" class="space-y-2">
                            @csrf
                            <input name="note" maxlength="255" placeholder="Catatan untuk penyewa (opsional)" class="form-input !text-xs" />
                            <button type="submit" class="btn-primary w-full"><i data-lucide="check-circle-2" class="size-4"></i> Konfirmasi &amp; Tahan Kamar</button>
                        </form>
                        <form method="POST" action="{{ route('bookings.reject', $booking) }}" class="space-y-2" x-data="{ open: false }">
                            @csrf
                            <button type="button" x-show="!open" @click="open = true" class="btn-danger w-full">Tolak Pengajuan</button>
                            <input x-show="open" x-cloak name="note" maxlength="255" placeholder="Alasan (dikirim ke penyewa)" class="form-input !text-xs" />
                            <button x-show="open" x-cloak type="submit" class="btn-danger w-full">Kirim Penolakan</button>
                        </form>
                    @endif
                    @if ($s->canBeCompleted())
                        <form method="POST" action="{{ route('bookings.complete', $booking) }}" onsubmit="return confirm('Tandai masa sewa selesai? Kamar akan kembali tersedia.')">
                            @csrf
                            <button type="submit" class="btn-light w-full"><i data-lucide="check-check" class="size-4"></i> Selesai Sewa (Check-out)</button>
                        </form>
                    @endif
                    @if ($s->canBeCancelled())
                        <form method="POST" action="{{ route('bookings.cancel', $booking) }}" onsubmit="return confirm('Batalkan pesanan ini? Kamar akan dilepas.')">
                            @csrf
                            <button type="submit" class="btn-danger w-full !bg-white"><i data-lucide="x-circle" class="size-4"></i> Batalkan Pesanan</button>
                        </form>
                    @endif
                    @if (! $s->isOpen())
                        <p class="rounded-xl bg-slate-50 p-3 text-xs text-slate-500">Pesanan sudah ditutup.</p>
                    @endif
                </div>
            </div>
            <div class="card p-5" x-data="copyText(@js($trackingUrl))">
                <h2 class="mb-2 text-sm font-bold text-slate-900">Link status untuk penyewa</h2>
                <p class="mb-3 text-xs text-slate-500">Sudah dikirim via email. Bagikan ulang bila penyewa kehilangan link.</p>
                <button type="button" @click="copy()" class="btn-light w-full !text-xs"><i data-lucide="copy" class="size-3.5"></i> Salin Link</button>
            </div>
        </aside>
    </div>
@endsection
