@extends('frontend.layout', ['noindex' => true])

@section('title', 'Status Pesanan ' . $booking->code)
@section('meta_description', 'Status pesanan kamar kos ' . $booking->code . '.')

@section('content')
    @php
        $status = $booking->status;
        $flow = [
            ['pending', 'Pengajuan terkirim'],
            ['awaiting_payment', 'Dikonfirmasi pemilik'],
            ['payment_review', 'Pembayaran dicek'],
            ['active', 'Lunas, kamar siap'],
        ];
        $order = ['pending' => 0, 'awaiting_payment' => 1, 'payment_review' => 2, 'active' => 3, 'completed' => 4];
        $current = $order[$status->value] ?? -1;
        $closed = $current === -1;
        $tone = match ($status->color()) {
            'success' => 'bg-emerald-100 text-emerald-800',
            'danger' => 'bg-rose-100 text-rose-800',
            'warning' => 'bg-amber-100 text-amber-800',
            'info', 'primary' => 'bg-brand-100 text-brand-800',
            default => 'bg-slate-200 text-slate-800',
        };
        $latest = $booking->latestPayment;
    @endphp

    <section class="border-b border-slate-200/60 bg-linear-to-b from-brand-50/90 via-white to-[#f8fafc] pb-24 pt-8">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-10">
            <p class="text-sm text-slate-500">Kode pesanan</p>
            <div class="mt-1 flex flex-wrap items-center gap-3">
                <h1 class="font-mono text-3xl font-extrabold tracking-tight text-slate-900">{{ $booking->code }}</h1>
                <span class="rounded-full px-3 py-1 text-xs font-bold {{ $tone }}">{{ $status->label() }}</span>
            </div>
            <p class="mt-3 max-w-2xl text-slate-600">{{ $status->customerHint() }}</p>
        </div>
    </section>

    <div class="mx-auto -mt-16 max-w-5xl space-y-6 px-4 sm:px-6 lg:px-10">
        {{-- Langkah --}}
        @unless ($closed)
            <div class="card p-6">
                <ol class="grid gap-4 sm:grid-cols-4">
                    @foreach ($flow as $i => [$key, $label])
                        <li class="flex items-center gap-3 sm:flex-col sm:text-center">
                            <span @class([
                                'flex size-10 shrink-0 items-center justify-center rounded-full text-sm font-extrabold',
                                'bg-brand-600 text-white' => $i < $current || $current >= 3,
                                'bg-amber-400 text-amber-950 ring-4 ring-amber-100' => $i === $current && $current < 3,
                                'bg-slate-100 text-slate-400' => $i > $current,
                            ])>{{ $i < $current || $current >= 3 ? '✓' : $i + 1 }}</span>
                            <span @class(['text-sm', 'font-bold text-slate-900' => $i <= $current, 'text-slate-400' => $i > $current])>{{ $label }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>
        @endunless

        {{-- Aksi WA setelah pengajuan --}}
        @if ($status->value === 'pending' && $waBooking)
            <div class="card flex flex-col items-start gap-4 border-[#1da851]/30 bg-emerald-50/60 p-6 sm:flex-row sm:items-center">
                <div class="flex-1">
                    <p class="font-bold text-slate-900">Percepat konfirmasi lewat WhatsApp</p>
                    <p class="mt-1 text-sm text-slate-600">Kirim ringkasan pesanan ini ke pemilik kos — pesannya sudah terisi otomatis.</p>
                </div>
                <a href="{{ $waBooking }}" target="_blank" rel="noopener" class="btn-whatsapp-solid"><i data-lucide="message-circle" class="size-4"></i> Konfirmasi via WhatsApp</a>
            </div>
        @endif

        {{-- Detail --}}
        <div class="card p-6 sm:p-8">
            <h2 class="text-lg font-extrabold text-slate-900">Detail pesanan</h2>
            <dl class="mt-4 grid gap-x-8 gap-y-3 text-sm sm:grid-cols-2">
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Kos</dt><dd class="text-right font-semibold">{{ $booking->property->name }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Kamar</dt><dd class="text-right font-semibold">{{ $booking->room->code }} · {{ $booking->roomType->name }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Penyewa</dt><dd class="text-right font-semibold">{{ $booking->customer_name }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Mulai sewa</dt><dd class="text-right font-semibold">{{ $booking->start_date->translatedFormat('d F Y') }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Lama sewa</dt><dd class="text-right font-semibold">{{ $booking->duration_months }} bulan</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Sewa per bulan</dt><dd class="text-right font-semibold">{{ \App\Support\Money::idr($booking->monthly_price) }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Deposit</dt><dd class="text-right font-semibold">{{ \App\Support\Money::idr($booking->deposit) }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Tagihan awal</dt><dd class="text-right text-base font-extrabold text-brand-700">{{ \App\Support\Money::idr($booking->total_amount) }}</dd></div>
            </dl>
            @if ($booking->admin_notes && in_array($status->value, ['rejected', 'cancelled', 'awaiting_payment'], true))
                <p class="mt-5 rounded-xl bg-slate-50 p-4 text-sm text-slate-600"><span class="font-semibold text-slate-800">Catatan pemilik:</span> {{ $booking->admin_notes }}</p>
            @endif
        </div>

        {{-- Form pembayaran --}}
        @if ($status->acceptsPayment())
            <div class="card p-6 sm:p-8" id="pembayaran">
                <h2 class="text-lg font-extrabold text-slate-900">Konfirmasi pembayaran</h2>
                @if ($booking->payment_due_at)
                    <p class="mt-1 text-sm text-amber-700">Batas pembayaran: <strong>{{ $booking->payment_due_at->translatedFormat('d F Y, H:i') }} WIB</strong></p>
                @endif
                @if ($latest && $latest->status->value === 'rejected')
                    <p class="mt-3 rounded-xl bg-rose-50 p-3 text-sm text-rose-800">Bukti sebelumnya ditolak{{ $latest->review_notes ? ': ' . $latest->review_notes : '' }}. Silakan kirim ulang.</p>
                @endif
                <div class="mt-4 whitespace-pre-line rounded-xl bg-brand-50 p-4 text-sm text-brand-900">{{ $paymentInstructions }}</div>

                <form method="POST" action="{{ $paymentUrl }}" enctype="multipart/form-data" novalidate class="mt-6 grid gap-4 sm:grid-cols-2"
                    x-data="{ submitting: false }" @submit="submitting = true">
                    @csrf
                    <x-honeypot />

                    @if ($errors->any())
                        <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 sm:col-span-2" role="alert">
                            <p class="font-bold">Mohon periksa kembali isian berikut:</p>
                            <ul class="mt-2 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                        </div>
                    @endif

                    <div>
                        <label for="payer_name" class="form-label">Nama pengirim <span class="text-rose-600">*</span></label>
                        <input type="text" id="payer_name" name="payer_name" value="{{ old('payer_name', $booking->customer_name) }}" required
                            @class(['form-input', 'is-invalid' => $errors->has('payer_name')]) />
                        @error('payer_name') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="payment_method" class="form-label">Metode pembayaran <span class="text-rose-600">*</span></label>
                        <select id="payment_method" name="payment_method" @class(['form-input', 'is-invalid' => $errors->has('payment_method')])>
                            @foreach ($paymentMethods as $method)
                                <option value="{{ $method }}" @selected(old('payment_method') === $method)>{{ $method }}</option>
                            @endforeach
                        </select>
                        @error('payment_method') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div x-data="moneyInput(@js(old('amount', $booking->total_amount)))">
                        <label for="amount" class="form-label">Jumlah dibayar (Rp) <span class="text-rose-600">*</span></label>
                        <input type="text" id="amount" name="amount" inputmode="numeric" x-model="display" @input="format($event)"
                            value="{{ number_format((int) old('amount', $booking->total_amount), 0, ',', '.') }}"
                            @class(['form-input', 'is-invalid' => $errors->has('amount')]) />
                        @error('amount') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="transferred_at" class="form-label">Tanggal pembayaran <span class="text-rose-600">*</span></label>
                        <input type="date" id="transferred_at" name="transferred_at" value="{{ old('transferred_at', now()->toDateString()) }}" max="{{ now()->toDateString() }}"
                            @class(['form-input', 'is-invalid' => $errors->has('transferred_at')]) />
                        @error('transferred_at') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="proof" class="form-label">Bukti transfer (JPG/PNG/WEBP/PDF, maks. {{ (int) (config('kos.proof_max_kb') / 1024) }} MB)</label>
                        <input type="file" id="proof" name="proof" accept=".jpg,.jpeg,.png,.webp,.pdf"
                            @class(['form-input file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-brand-700', 'is-invalid' => $errors->has('proof')]) />
                        @error('proof') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="notes" class="form-label">Catatan</label>
                        <textarea id="notes" name="notes" rows="2" maxlength="500" class="form-input">{{ old('notes') }}</textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="btn-primary w-full sm:w-auto" :disabled="submitting">
                            <span x-show="!submitting">Kirim Konfirmasi Pembayaran</span>
                            <span x-show="submitting" x-cloak>Mengirim…</span>
                        </button>
                    </div>
                </form>
            </div>
        @endif

        @if ($status->value === 'payment_review' && $waPayment)
            <div class="card flex flex-col items-start gap-4 p-6 sm:flex-row sm:items-center">
                <div class="flex-1">
                    <p class="font-bold text-slate-900">Beri tahu pemilik bahwa Anda sudah membayar</p>
                    <p class="mt-1 text-sm text-slate-600">Pesan berisi detail pembayaran sudah terisi otomatis.</p>
                </div>
                <a href="{{ $waPayment }}" target="_blank" rel="noopener" class="btn-whatsapp-solid"><i data-lucide="message-circle" class="size-4"></i> Kirim via WhatsApp</a>
            </div>
        @endif

        @if ($booking->invoices->isNotEmpty())
            <div class="card p-6 sm:p-8">
                <h2 class="text-lg font-extrabold text-slate-900">Tagihan bulanan</h2>
                <p class="mt-1 text-sm text-slate-500">Pengingat dikirim otomatis menjelang jatuh tempo. Klik tagihan untuk membayar.</p>
                <ul class="mt-4 divide-y divide-slate-100">
                    @foreach ($booking->invoices as $invoice)
                        @php $st = $invoice->displayStatus(); @endphp
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                            <div>
                                <p class="text-sm font-bold text-slate-900">{{ $invoice->periodLabel() }} · {{ \App\Support\Money::idr($invoice->amount) }}</p>
                                <p class="text-xs text-slate-500">Jatuh tempo {{ $invoice->due_date->translatedFormat('d F Y') }}</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <span @class(['badge', 'border-rose-200 bg-rose-50 text-rose-700' => $st['tone'] === 'rose', 'border-amber-200 bg-amber-50 text-amber-700' => $st['tone'] === 'amber', 'border-sky-200 bg-sky-50 text-sky-700' => $st['tone'] === 'sky', 'border-emerald-200 bg-emerald-50 text-emerald-700' => $st['tone'] === 'emerald', 'border-slate-200 bg-slate-100 text-slate-600' => $st['tone'] === 'slate'])>{{ $st['label'] }}</span>
                                @if ($invoice->status->isOpen())
                                    <a href="{{ $invoice->payUrl() }}" class="btn-primary !px-3 !py-1.5 !text-xs">Bayar</a>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <p class="text-center text-xs text-slate-500">Simpan halaman ini. Link juga dikirim ke email Anda; bila hilang, gunakan menu
            <a href="{{ route('booking.lookup') }}" class="font-semibold text-brand-700 hover:underline">Cek Pesanan</a>.</p>
    </div>
@endsection
