@extends('frontend.layout')

@section('title', 'Ajukan Sewa — ' . $property->name)
@section('meta_description', 'Form pengajuan sewa kamar di ' . $property->name . ', ' . $property->city . '. Pilih kamar, tanggal masuk, dan lama sewa. Konfirmasi via WhatsApp & email.')

@section('content')
    @php
        $roomMap = [];
        foreach ($property->roomTypes as $type) {
            foreach ($type->availableRooms as $room) {
                $roomMap[(string) $room->id] = [
                    'price' => $room->price_override ?? $type->price_monthly,
                    'deposit' => $type->deposit,
                    'label' => $room->code . ' · ' . $type->name,
                ];
            }
        }
        $hasRooms = $roomMap !== [];
        $initialRoom = $selectedRoomId && isset($roomMap[(string) $selectedRoomId]) ? $selectedRoomId : null;
    @endphp

    <section class="border-b border-slate-200/60 bg-linear-to-b from-brand-50/90 via-white to-[#f8fafc] pb-24 pt-8">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-10">
            <a href="{{ route('kos.show', $property->slug) }}" class="text-sm text-slate-500 hover:text-brand-700">← Kembali ke {{ $property->name }}</a>
            <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900">Ajukan Sewa Kamar</h1>
            <p class="mt-2 text-slate-600">{{ $property->name }} · {{ $property->fullAddress() }}</p>
        </div>
    </section>

    <div class="mx-auto -mt-16 max-w-6xl px-4 sm:px-6 lg:px-10">
        @if (! $hasRooms)
            <div class="card p-10 text-center">
                <p class="text-lg font-bold text-slate-900">Maaf, saat ini tidak ada kamar yang tersedia di {{ $property->name }}.</p>
                <a href="{{ route('home') }}#kos" class="btn-primary mt-6">Lihat kos lainnya</a>
            </div>
        @else
            <form method="POST" action="{{ route('kos.booking.store', $property->slug) }}" novalidate
                x-data="bookingForm({ rooms: @js($roomMap), roomId: @js(old('room_id', $initialRoom)), duration: @js((int) old('duration_months', $minDuration)), scheme: @js($paymentScheme) })"
                @submit="submitting = true" class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
                @csrf
                <x-honeypot />

                <div class="card min-w-0 p-6 sm:p-8">
                    @if ($errors->any())
                        <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert">
                            <p class="font-bold">Mohon periksa kembali isian berikut:</p>
                            <ul class="mt-2 list-inside list-disc space-y-0.5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <h2 class="text-lg font-extrabold text-slate-900">1. Pilih kamar</h2>
                    <div class="mt-4">
                        <label for="room_id" class="form-label">Kamar <span class="text-rose-600">*</span></label>
                        <select id="room_id" name="room_id" x-model="roomId" required @class(['form-input', 'is-invalid' => $errors->has('room_id')])>
                            <option value="">— Pilih nomor kamar —</option>
                            @foreach ($property->roomTypes as $type)
                                @if ($type->availableRooms->isNotEmpty())
                                    <optgroup label="{{ $type->name }} — {{ \App\Support\Money::idr($type->price_monthly) }}/bln">
                                        @foreach ($type->availableRooms as $room)
                                            <option value="{{ $room->id }}" @selected((string) old('room_id', $initialRoom) === (string) $room->id)>
                                                Kamar {{ $room->code }}{{ $room->floor ? ' · Lt. ' . $room->floor : '' }}{{ $room->price_override ? ' · ' . \App\Support\Money::idr($room->price_override) . '/bln' : '' }}
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endif
                            @endforeach
                        </select>
                        @error('room_id') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="start_date" class="form-label">Tanggal mulai sewa <span class="text-rose-600">*</span></label>
                            <input type="date" id="start_date" name="start_date" value="{{ old('start_date', now()->addDays(3)->toDateString()) }}"
                                min="{{ now()->toDateString() }}" max="{{ $maxStartDate }}" required
                                @class(['form-input', 'is-invalid' => $errors->has('start_date')]) />
                            @error('start_date') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="duration_months" class="form-label">Lama sewa <span class="text-rose-600">*</span></label>
                            <select id="duration_months" name="duration_months" x-model.number="duration" @class(['form-input', 'is-invalid' => $errors->has('duration_months')])>
                                @for ($m = $minDuration; $m <= $maxDuration; $m++)
                                    <option value="{{ $m }}" @selected((int) old('duration_months', $minDuration) === $m)>{{ $m }} bulan</option>
                                @endfor
                            </select>
                            @error('duration_months') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <h2 class="mt-8 text-lg font-extrabold text-slate-900">2. Data penyewa</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="customer_name" class="form-label">Nama lengkap <span class="text-rose-600">*</span></label>
                            <input type="text" id="customer_name" name="customer_name" value="{{ old('customer_name') }}" autocomplete="name" required maxlength="120"
                                @class(['form-input', 'is-invalid' => $errors->has('customer_name')]) placeholder="Sesuai KTP" />
                            @error('customer_name') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="customer_phone" class="form-label">Nomor WhatsApp <span class="text-rose-600">*</span></label>
                            <input type="tel" id="customer_phone" name="customer_phone" value="{{ old('customer_phone') }}" autocomplete="tel" inputmode="tel" required
                                @class(['form-input', 'is-invalid' => $errors->has('customer_phone')]) placeholder="0812xxxxxxxx" />
                            @error('customer_phone') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="customer_email" class="form-label">Email <span class="text-rose-600">*</span></label>
                            <input type="email" id="customer_email" name="customer_email" value="{{ old('customer_email') }}" autocomplete="email" required
                                @class(['form-input', 'is-invalid' => $errors->has('customer_email')]) placeholder="nama@email.com" />
                            @error('customer_email') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="customer_gender" class="form-label">Jenis kelamin</label>
                            <select id="customer_gender" name="customer_gender" @class(['form-input', 'is-invalid' => $errors->has('customer_gender')])>
                                <option value="">— Pilih —</option>
                                <option value="pria" @selected(old('customer_gender') === 'pria')>Pria</option>
                                <option value="wanita" @selected(old('customer_gender') === 'wanita')>Wanita</option>
                            </select>
                            @error('customer_gender') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="customer_occupation" class="form-label">Pekerjaan / kampus</label>
                            <input type="text" id="customer_occupation" name="customer_occupation" value="{{ old('customer_occupation') }}" maxlength="100"
                                @class(['form-input', 'is-invalid' => $errors->has('customer_occupation')]) placeholder="Mahasiswa / karyawan" />
                            @error('customer_occupation') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="notes" class="form-label">Catatan untuk pemilik</label>
                            <textarea id="notes" name="notes" rows="3" maxlength="1000" @class(['form-input', 'is-invalid' => $errors->has('notes')])
                                placeholder="Mis. ingin survei dulu hari Sabtu">{{ old('notes') }}</textarea>
                            @error('notes') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <label class="mt-6 flex items-start gap-3 text-sm text-slate-600">
                        <input type="checkbox" name="agree" value="1" @checked(old('agree')) class="mt-0.5 size-4 rounded border-slate-300 text-brand-600" />
                        <span>Saya menyetujui peraturan kos dan bersedia dihubungi pemilik via WhatsApp/email terkait pengajuan ini.</span>
                    </label>
                    @error('agree') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                {{-- Ringkasan --}}
                <aside class="min-w-0">
                    <div class="card sticky top-24 p-6">
                        <h2 class="font-extrabold text-slate-900">Ringkasan biaya</h2>
                        <p class="mt-1 text-sm text-slate-500" x-text="room ? 'Kamar ' + room.label : 'Pilih kamar terlebih dahulu'"></p>
                        <dl class="mt-5 space-y-2.5 text-sm">
                            <div class="flex justify-between"><dt class="text-slate-500">Sewa per bulan</dt><dd class="font-semibold" x-text="rupiah(monthly)"></dd></div>
                            <div class="flex justify-between"><dt class="text-slate-500">Lama sewa</dt><dd class="font-semibold"><span x-text="duration"></span> bulan</dd></div>
                            <div class="flex justify-between"><dt class="text-slate-500">Deposit</dt><dd class="font-semibold" x-text="rupiah(deposit)"></dd></div>
                            <div class="flex justify-between border-t border-slate-100 pt-2.5"><dt class="text-slate-500">Total kontrak</dt><dd class="font-semibold" x-text="rupiah(contract)"></dd></div>
                        </dl>
                        <div class="mt-4 rounded-xl bg-brand-50 p-4">
                            <p class="text-xs font-semibold text-brand-700">{{ $paymentScheme === 'full' ? 'Dibayar di awal (seluruh durasi + deposit)' : 'Dibayar di awal (bulan pertama + deposit)' }}</p>
                            <p class="mt-1 text-2xl font-extrabold text-brand-700" x-text="rupiah(dueNow)"></p>
                        </div>
                        <button type="submit" class="btn-primary mt-5 w-full" :disabled="submitting">
                            <span x-show="!submitting">Kirim Pengajuan Sewa</span>
                            <span x-show="submitting" x-cloak>Mengirim…</span>
                        </button>
                        <p class="mt-3 text-center text-xs text-slate-500">Belum ada pembayaran sekarang. Pemilik akan mengonfirmasi dulu via WhatsApp &amp; email.</p>
                    </div>
                </aside>
            </form>
        @endif
    </div>
@endsection
