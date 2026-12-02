@extends('owner.layout')

@php $editing = $property->exists; @endphp

@section('title', $editing ? 'Ubah ' . $property->name : 'Tambah Kos')
@section('eyebrow', 'Properti')
@section('heading', $editing ? 'Ubah ' . $property->name : 'Tambah Kos Baru')

@section('actions')
    <a href="{{ $editing ? route('properties.show', $property) : route('properties.index') }}" class="btn-light"><i data-lucide="arrow-left" class="size-4"></i> Kembali</a>
@endsection

@section('content')
    <form method="POST" action="{{ $editing ? route('properties.update', $property) : route('properties.store') }}" enctype="multipart/form-data" class="space-y-6" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="card p-6">
            <h2 class="mb-4 text-base font-bold text-slate-900">Informasi Kos</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-owner.field name="name" label="Nama kos" :value="$property->name" required placeholder="mis. Kos Melati" />
                <div>
                    <label for="gender_type" class="form-label">Peruntukan <span class="text-rose-600">*</span></label>
                    <select id="gender_type" name="gender_type" @class(['form-input', 'is-invalid' => $errors->has('gender_type')])>
                        @foreach ($genders as $value => $label)
                            <option value="{{ $value }}" @selected(old('gender_type', $property->gender_type?->value) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('gender_type') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <x-owner.field name="tagline" label="Tagline singkat" :value="$property->tagline" class="sm:col-span-2" placeholder="mis. Kos putri nyaman 5 menit dari kampus" />
                <x-owner.field name="description" type="textarea" label="Deskripsi" :value="$property->description" class="sm:col-span-2" rows="4" />
                <x-owner.field name="rules" type="textarea" label="Peraturan kos (satu per baris)" :value="$property->rules" class="sm:col-span-2" rows="4" />
            </div>
        </div>

        <div class="card p-6">
            <h2 class="mb-4 text-base font-bold text-slate-900">Lokasi &amp; Kontak</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-owner.field name="address" label="Alamat" :value="$property->address" required class="sm:col-span-2" />
                <x-owner.field name="district" label="Kecamatan / area" :value="$property->district" />
                <x-owner.field name="city" label="Kota" :value="$property->city" required />
                <x-owner.field name="maps_url" type="url" label="Link Google Maps" :value="$property->maps_url" placeholder="https://maps.google.com/…" />
                <x-owner.field name="whatsapp" label="WhatsApp khusus kos ini" :value="$property->whatsapp" placeholder="Kosongkan = pakai nomor utama" hint="Tujuan tombol 'Konfirmasi via WhatsApp' untuk kos ini." />
            </div>
        </div>

        <div class="card p-6">
            <h2 class="mb-1 text-base font-bold text-slate-900">Fasilitas Bersama</h2>
            <p class="mb-4 text-xs text-slate-500">Fasilitas yang dipakai bersama semua penghuni. Fasilitas di dalam kamar diatur per tipe kamar.</p>
            <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($facilities as $facility)
                    <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-slate-200 px-3 py-2.5 text-sm has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                        <input type="checkbox" name="facilities[]" value="{{ $facility->id }}" @checked(in_array($facility->id, array_map('intval', (array) $selectedFacilities), true)) class="size-4 rounded border-slate-300 text-brand-600" />
                        <x-facility-icon :name="$facility->icon" class="size-4 text-brand-600" /> {{ $facility->name }}
                    </label>
                @endforeach
            </div>
            <a href="{{ route('facilities.index') }}" class="mt-3 inline-block text-xs font-semibold text-brand-600 hover:underline">+ Kelola daftar fasilitas</a>
        </div>

        <div class="card p-6">
            <h2 class="mb-1 text-base font-bold text-slate-900">Foto Kos</h2>
            <p class="mb-4 text-xs text-slate-500">JPG/PNG/WEBP, maks. {{ (int) (config('kos.image_max_kb') / 1024) }} MB per foto, hingga {{ config('kos.image_max_files') }} foto sekali unggah. Foto pertama menjadi sampul.</p>
            @if ($editing)
                <div class="mb-4"><x-owner.gallery :images="$property->images" /></div>
            @endif
            <input type="file" name="photos[]" multiple accept=".jpg,.jpeg,.png,.webp" @class(['form-input file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-brand-700', 'is-invalid' => $errors->has('photos') || $errors->has('photos.*')]) />
            @error('photos') <p class="form-error">{{ $message }}</p> @enderror
            @foreach ($errors->get('photos.*') as $messages) <p class="form-error">{{ $messages[0] }}</p> @endforeach
        </div>

        <div class="card flex flex-col justify-between gap-4 p-6 sm:flex-row sm:items-center">
            <div class="flex flex-wrap items-center gap-5">
                <label class="flex items-center gap-2.5 text-sm font-semibold text-slate-700">
                    <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $property->is_published)) class="size-4 rounded border-slate-300 text-brand-600" />
                    Tayangkan di landing page
                </label>
                <x-owner.field name="slug" label="Slug URL (opsional)" :value="$property->slug" placeholder="otomatis dari nama" />
                <x-owner.field name="sort_order" type="number" label="Urutan" :value="$property->sort_order ?? 0" min="0" />
            </div>
            <button type="submit" class="btn-primary !px-6"><i data-lucide="check" class="size-4"></i> {{ $editing ? 'Simpan Perubahan' : 'Simpan Kos' }}</button>
        </div>
    </form>

    @if ($editing)
        <form method="POST" action="{{ route('properties.destroy', $property) }}" onsubmit="return confirm('Hapus kos ini beserta tipe kamar, kamar, dan fotonya? Tindakan ini permanen.')" class="text-right">
            @csrf @method('DELETE')
            <button type="submit" class="btn-danger !text-xs"><i data-lucide="trash-2" class="size-3.5"></i> Hapus Kos</button>
        </form>
    @endif
@endsection
