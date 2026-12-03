@extends('frontend.layout', ['noindex' => true])

@section('title', 'Tagihan ' . $invoice->number)
@section('meta_description', 'Tagihan sewa kamar kos periode ' . $invoice->periodLabel() . '.')

@section('content')
    @php
        $status = $invoice->displayStatus();
        $tones = [
            'rose' => 'border-rose-200 bg-rose-50 text-rose-700',
            'amber' => 'border-amber-200 bg-amber-50 text-amber-700',
            'sky' => 'border-sky-200 bg-sky-50 text-sky-700',
            'emerald' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
            'slate' => 'border-slate-200 bg-slate-100 text-slate-600',
        ];
        $booking = $invoice->booking;
        $lastRejected = $invoice->payments->first(fn ($p) => $p->status->value === 'rejected');
    @endphp

    <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-10">
        <div class="card overflow-hidden">
            <div class="border-b border-slate-100 bg-linear-to-br from-brand-50 to-white p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold text-slate-500">Tagihan sewa · {{ $booking->property->name }}</p>
                        <h1 class="mt-1 text-2xl font-extrabold text-slate-900">Periode {{ $invoice->periodLabel() }}</h1>
                        <p class="mt-1 font-mono text-xs text-slate-500">{{ $invoice->number }}</p>
                    </div>
                    <span class="badge {{ $tones[$status['tone']] }} !text-xs">{{ $status['label'] }}</span>
                </div>
                <dl class="mt-5 grid gap-3 text-sm sm:grid-cols-3">
                    <div class="rounded-xl bg-white p-3 ring-1 ring-slate-200/80"><dt class="text-xs text-slate-500">Jumlah</dt><dd class="text-lg font-extrabold text-brand-700">{{ \App\Support\Money::idr($invoice->amount) }}</dd></div>
                    <div class="rounded-xl bg-white p-3 ring-1 ring-slate-200/80"><dt class="text-xs text-slate-500">Jatuh tempo</dt><dd class="font-bold text-slate-900">{{ $invoice->due_date->translatedFormat('d F Y') }}</dd></div>
                    <div class="rounded-xl bg-white p-3 ring-1 ring-slate-200/80"><dt class="text-xs text-slate-500">Kamar</dt><dd class="font-bold text-slate-900">{{ $booking->room->code }} · {{ $booking->customer_name }}</dd></div>
                </dl>
            </div>

            <div class="p-6">
                @if ($invoice->status->value === 'paid')
                    <div class="flex items-center gap-3 rounded-xl bg-emerald-50 p-4 text-sm font-semibold text-emerald-800">
                        <i data-lucide="check-circle-2" class="size-5"></i>
                        Lunas pada {{ $invoice->paid_at?->translatedFormat('d F Y') }}. Terima kasih!
                    </div>
                @elseif ($invoice->status->value === 'payment_review')
                    <div class="flex items-center gap-3 rounded-xl bg-sky-50 p-4 text-sm font-semibold text-sky-800">
                        <i data-lucide="clock" class="size-5"></i>
                        Bukti pembayaran sudah diterima dan sedang dicek pemilik kos.
                    </div>
                    @if ($waOwner)
                        <a href="{{ $waOwner }}" target="_blank" rel="noopener" class="btn-whatsapp-solid mt-4"><i data-lucide="message-circle" class="size-4"></i> Kabari Pemilik via WhatsApp</a>
                    @endif
                @elseif ($invoice->status->value === 'cancelled')
                    <p class="rounded-xl bg-slate-100 p-4 text-sm text-slate-600">Tagihan ini dibatalkan.</p>
                @else
                    @if ($lastRejected)
                        <p class="mb-4 rounded-xl bg-rose-50 p-3 text-sm text-rose-800">Bukti sebelumnya ditolak{{ $lastRejected->review_notes ? ': ' . $lastRejected->review_notes : '' }}. Silakan kirim ulang.</p>
                    @endif
                    <h2 class="text-sm font-bold text-slate-900">Cara membayar</h2>
                    <div class="mt-2 whitespace-pre-line rounded-xl bg-brand-50 p-4 text-sm text-brand-900">{{ $paymentInstructions }}</div>

                    <form method="POST" action="{{ $formUrl }}" enctype="multipart/form-data" novalidate class="mt-6 grid gap-4 sm:grid-cols-2"
                        x-data="{ submitting: false }" @submit="submitting = true">
                        @csrf
                        <x-honeypot />
                        @if ($errors->any())
                            <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 sm:col-span-2" role="alert">
                                <p class="font-bold">Mohon periksa kembali isian berikut:</p>
                                <ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                            </div>
                        @endif
                        <div>
                            <label for="payer_name" class="form-label">Nama pengirim</label>
                            <input id="payer_name" name="payer_name" value="{{ old('payer_name', $booking->customer_name) }}" @class(['form-input', 'is-invalid' => $errors->has('payer_name')]) />
                            @error('payer_name') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="payment_method" class="form-label">Metode</label>
                            <select id="payment_method" name="payment_method" @class(['form-input', 'is-invalid' => $errors->has('payment_method')])>
                                @foreach ($paymentMethods as $method)
                                    <option value="{{ $method }}" @selected(old('payment_method') === $method)>{{ $method }}</option>
                                @endforeach
                            </select>
                            @error('payment_method') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                        <div x-data="moneyInput(@js(old('amount', $invoice->amount)))">
                            <label for="amount" class="form-label">Jumlah dibayar (Rp)</label>
                            <input id="amount" name="amount" inputmode="numeric" x-model="display" @input="format($event)"
                                value="{{ number_format((int) old('amount', $invoice->amount), 0, ',', '.') }}" @class(['form-input', 'is-invalid' => $errors->has('amount')]) />
                            @error('amount') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="transferred_at" class="form-label">Tanggal bayar</label>
                            <input type="date" id="transferred_at" name="transferred_at" value="{{ old('transferred_at', now()->toDateString()) }}" max="{{ now()->toDateString() }}"
                                @class(['form-input', 'is-invalid' => $errors->has('transferred_at')]) />
                            @error('transferred_at') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="proof" class="form-label">Bukti transfer (JPG/PNG/WEBP/PDF)</label>
                            <input type="file" id="proof" name="proof" accept=".jpg,.jpeg,.png,.webp,.pdf"
                                @class(['form-input file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-brand-700', 'is-invalid' => $errors->has('proof')]) />
                            @error('proof') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="notes" class="form-label">Catatan (opsional)</label>
                            <textarea id="notes" name="notes" rows="2" maxlength="500" class="form-input">{{ old('notes') }}</textarea>
                        </div>
                        <div class="sm:col-span-2">
                            <button type="submit" class="btn-primary w-full !py-3 sm:w-auto" :disabled="submitting">
                                <i data-lucide="upload" class="size-4"></i>
                                <span x-text="submitting ? 'Mengirim…' : 'Kirim Bukti Pembayaran'">Kirim Bukti Pembayaran</span>
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endsection
