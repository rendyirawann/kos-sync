@extends('frontend.layout')

@section('title', 'Cek Status Pesanan')
@section('meta_description', 'Cek status pengajuan sewa kamar kos Anda dengan kode pesanan dan nomor WhatsApp.')

@section('content')
    <section class="border-b border-slate-200/60 bg-linear-to-b from-brand-50/90 via-white to-[#f8fafc] pb-24 pt-10">
        <div class="mx-auto max-w-xl px-4 text-center sm:px-6">
            <h1 class="text-3xl font-extrabold tracking-tight text-slate-900">Cek Status Pesanan</h1>
            <p class="mt-2 text-slate-600">Masukkan kode pesanan (contoh: KS-261130-AB2CD) dan nomor WhatsApp yang Anda pakai saat mengajukan sewa.</p>
        </div>
    </section>

    <div class="mx-auto -mt-16 max-w-xl px-4 sm:px-6">
        <form method="POST" action="{{ route('booking.lookup.submit') }}" class="card space-y-4 p-6 sm:p-8" novalidate>
            @csrf
            <x-honeypot />
            <div>
                <label for="code" class="form-label">Kode pesanan</label>
                <input type="text" id="code" name="code" value="{{ old('code') }}" required autocomplete="off" placeholder="KS-XXXXXX-XXXXX"
                    @class(['form-input font-mono uppercase', 'is-invalid' => $errors->has('code')]) />
                @error('code') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="phone" class="form-label">Nomor WhatsApp</label>
                <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" required inputmode="tel" placeholder="0812xxxxxxxx"
                    @class(['form-input', 'is-invalid' => $errors->has('phone')]) />
                @error('phone') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="btn-primary w-full">Cek Pesanan</button>
        </form>
    </div>
@endsection
