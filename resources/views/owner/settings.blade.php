@extends('owner.layout')

@section('title', 'Pengaturan Kos')
@section('eyebrow', 'Pengaturan')
@section('heading', 'Pengaturan Kos')

@section('content')
    <form method="POST" action="{{ route('kos-settings.update') }}" class="space-y-6" novalidate>
        @csrf @method('PUT')

        <div class="card p-6">
            <h2 class="mb-1 text-base font-bold text-slate-900">Kontak Pemilik</h2>
            <p class="mb-4 text-xs text-slate-500">Dipakai tombol WhatsApp di website dan email notifikasi pengajuan/pembayaran.</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-owner.field name="whatsapp" label="Nomor WhatsApp pemilik" :value="$settings['whatsapp'] ? '0' . substr((string) $settings['whatsapp'], 2) : ''" required placeholder="0812xxxxxxxx" />
                <x-owner.field name="notification_email" type="email" label="Email notifikasi" :value="$settings['notification_email']" required />
            </div>
        </div>

        <div class="card p-6">
            <h2 class="mb-4 text-base font-bold text-slate-900">Pemesanan &amp; Pembayaran Awal</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-owner.field name="payment_instructions" type="textarea" label="Instruksi pembayaran (rekening / e-wallet)" :value="$settings['payment_instructions']" required class="sm:col-span-2" rows="4" />
                <div>
                    <label for="payment_scheme" class="form-label">Pembayaran awal</label>
                    <select id="payment_scheme" name="payment_scheme" class="form-input">
                        <option value="first_month" @selected(old('payment_scheme', $settings['payment_scheme']) === 'first_month')>Bulan pertama + deposit (sisanya ditagih bulanan)</option>
                        <option value="full" @selected(old('payment_scheme', $settings['payment_scheme']) === 'full')>Seluruh durasi + deposit</option>
                    </select>
                </div>
                <x-owner.field name="payment_deadline_hours" type="number" label="Batas bayar setelah dikonfirmasi (jam)" :value="$settings['payment_deadline_hours']" required min="1" max="168" />
                <x-owner.field name="min_duration_months" type="number" label="Durasi sewa minimum (bulan)" :value="$settings['min_duration_months']" required min="1" />
                <x-owner.field name="max_duration_months" type="number" label="Durasi sewa maksimum (bulan)" :value="$settings['max_duration_months']" required min="1" />
            </div>
        </div>

        <div class="card p-6" id="penagihan">
            <div class="mb-4 flex items-start gap-3">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><i data-lucide="bell-ring" class="size-5"></i></span>
                <div>
                    <h2 class="text-base font-bold text-slate-900">Penagihan Otomatis</h2>
                    <p class="text-xs text-slate-500">Sistem membuat tagihan bulanan & mengingatkan penghuni sendiri, jadi Anda tidak perlu menagih langsung.</p>
                </div>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-owner.field name="invoice_lookahead_days" type="number" label="Buat tagihan H- (hari sebelum jatuh tempo)" :value="$settings['invoice_lookahead_days']" required min="1" max="30" />
                <x-owner.field name="reminder_days_before" label="Kirim pengingat pada H-" :value="$settings['reminder_days_before']" required hint="Pisahkan koma. 3,1,0 = tiga hari sebelum, sehari sebelum, dan hari jatuh tempo." />
                <x-owner.field name="overdue_reminder_every_days" type="number" label="Saat terlambat, ingatkan tiap (hari)" :value="$settings['overdue_reminder_every_days']" required min="1" max="14" />
                <x-owner.field name="overdue_max_reminders" type="number" label="Maksimal pengingat saat terlambat" :value="$settings['overdue_max_reminders']" required min="0" max="30" />
                <label class="flex items-center gap-2.5 text-sm font-semibold text-slate-700 sm:col-span-2">
                    <input type="hidden" name="owner_daily_digest" value="0" />
                    <input type="checkbox" name="owner_daily_digest" value="1" @checked(old('owner_daily_digest', $settings['owner_daily_digest'])) class="size-4 rounded border-slate-300 text-brand-600" />
                    Kirim ringkasan tagihan harian ke email pemilik (hanya bila ada yang jatuh tempo/terlambat)
                </label>
            </div>
            <div class="mt-4 rounded-xl bg-slate-50 p-4 text-xs leading-relaxed text-slate-600">
                <p class="font-bold text-slate-800">WhatsApp otomatis (opsional)</p>
                <p>Email pengingat selalu terkirim otomatis. Agar WhatsApp juga terkirim tanpa klik, isi <code class="rounded bg-white px-1">KOS_WA_GATEWAY=fonnte</code> dan <code class="rounded bg-white px-1">FONNTE_TOKEN=…</code> di file <code class="rounded bg-white px-1">.env</code> (token dari dashboard fonnte.com).
                    Status saat ini: <b>{{ app(\App\Services\WhatsAppGateway::class)->enabled() ? 'aktif' : 'belum aktif — pakai tombol "Ingatkan WA" di halaman Tagihan' }}</b>.</p>
            </div>
        </div>

        <div class="card p-6">
            <h2 class="mb-4 text-base font-bold text-slate-900">Teks Landing Page</h2>
            <div class="grid gap-4">
                <x-owner.field name="hero_title" label="Judul utama" :value="$settings['hero_title']" required />
                <x-owner.field name="hero_subtitle" type="textarea" label="Subjudul" :value="$settings['hero_subtitle']" required rows="2" />
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="btn-primary !px-6"><i data-lucide="check" class="size-4"></i> Simpan Pengaturan</button>
        </div>
    </form>
@endsection
