@extends('owner.layout')

@php $editing = $roomType->exists; @endphp

@section('title', $editing ? 'Ubah ' . $roomType->name : 'Tambah Tipe Kamar')
@section('eyebrow', 'Tipe Kamar')
@section('heading', $editing ? 'Ubah ' . $roomType->name : 'Tambah Tipe Kamar')

@section('actions')
    <a href="{{ $roomType->property_id ? route('properties.show', $roomType->property_id) : route('room-types.index') }}" class="btn-light"><i data-lucide="arrow-left" class="size-4"></i> Kembali</a>
@endsection

@section('content')
    <form method="POST" action="{{ $editing ? route('room-types.update', $roomType) : route('room-types.store') }}" enctype="multipart/form-data" class="space-y-6" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="card p-6">
            <h2 class="mb-4 text-base font-bold text-slate-900">Spesifikasi &amp; Harga</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="property_id" class="form-label">Kos <span class="text-rose-600">*</span></label>
                    <select id="property_id" name="property_id" @class(['form-input', 'is-invalid' => $errors->has('property_id')])>
                        <option value="">— Pilih kos —</option>
                        @foreach ($properties as $p)
                            <option value="{{ $p->id }}" @selected((int) old('property_id', $roomType->property_id) === $p->id)>{{ $p->name }}</option>
                        @endforeach
                    </select>
                    @error('property_id') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <x-owner.field name="name" label="Nama tipe kamar" :value="$roomType->name" required placeholder="mis. Kamar AC + KM Dalam" />
                <x-owner.field name="size" label="Ukuran" :value="$roomType->size" placeholder="mis. 3 x 4 m" />
                <div x-data="moneyInput(@js(old('price_monthly', $roomType->price_monthly)))">
                    <label for="price_monthly" class="form-label">Harga sewa / bulan (Rp) <span class="text-rose-600">*</span></label>
                    <input id="price_monthly" name="price_monthly" inputmode="numeric" x-model="display" @input="format($event)"
                        value="{{ old('price_monthly', $roomType->price_monthly) ? number_format((int) old('price_monthly', $roomType->price_monthly), 0, ',', '.') : '' }}"
                        @class(['form-input', 'is-invalid' => $errors->has('price_monthly')]) placeholder="1.250.000" />
                    @error('price_monthly') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div x-data="moneyInput(@js(old('deposit', $roomType->deposit)))">
                    <label for="deposit" class="form-label">Deposit (Rp)</label>
                    <input id="deposit" name="deposit" inputmode="numeric" x-model="display" @input="format($event)"
                        value="{{ old('deposit', $roomType->deposit) ? number_format((int) old('deposit', $roomType->deposit), 0, ',', '.') : '' }}"
                        @class(['form-input', 'is-invalid' => $errors->has('deposit')]) placeholder="0" />
                    @error('deposit') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <x-owner.field name="capacity" type="number" label="Kapasitas (orang)" :value="$roomType->capacity ?? 1" required min="1" max="10" />
                <x-owner.field name="sort_order" type="number" label="Urutan tampil" :value="$roomType->sort_order ?? 0" min="0" />
                <x-owner.field name="description" type="textarea" label="Deskripsi" :value="$roomType->description" class="sm:col-span-2" />
            </div>
        </div>

        <div class="card p-6">
            <h2 class="mb-1 text-base font-bold text-slate-900">Fasilitas Kamar</h2>
            <p class="mb-4 text-xs text-slate-500">Berlaku untuk semua kamar bertipe ini.</p>
            <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($facilities as $facility)
                    <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-slate-200 px-3 py-2.5 text-sm has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                        <input type="checkbox" name="facilities[]" value="{{ $facility->id }}" @checked(in_array($facility->id, array_map('intval', (array) $selectedFacilities), true)) class="size-4 rounded border-slate-300 text-brand-600" />
                        <x-facility-icon :name="$facility->icon" class="size-4 text-brand-600" /> {{ $facility->name }}
                    </label>
                @endforeach
            </div>
        </div>

        <div class="card p-6">
            <h2 class="mb-1 text-base font-bold text-slate-900">Foto Kamar</h2>
            <p class="mb-4 text-xs text-slate-500">JPG/PNG/WEBP, maks. {{ (int) (config('kos.image_max_kb') / 1024) }} MB per foto.</p>
            @if ($editing)
                <div class="mb-4"><x-owner.gallery :images="$roomType->images" /></div>
            @endif
            <input type="file" name="photos[]" multiple accept=".jpg,.jpeg,.png,.webp" class="form-input file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-brand-700" />
            @foreach ($errors->get('photos.*') as $messages) <p class="form-error">{{ $messages[0] }}</p> @endforeach
        </div>

        <div class="card p-6">
            <h2 class="mb-1 text-base font-bold text-slate-900">{{ $editing ? 'Tambah Unit Kamar Sekaligus' : 'Buat Unit Kamar Otomatis' }}</h2>
            <p class="mb-4 text-xs text-slate-500">Opsional. Contoh: jumlah 5 dengan awalan "A-" membuat kamar A-01 s.d. A-05 (kode yang sudah dipakai dilewati).</p>
            <div class="grid gap-4 sm:grid-cols-3">
                <x-owner.field name="generate_count" type="number" label="Jumlah kamar" min="1" max="100" placeholder="0" />
                <x-owner.field name="generate_prefix" label="Awalan kode" placeholder="A-" />
                <x-owner.field name="generate_floor" label="Lantai" placeholder="1" />
            </div>
        </div>

        <div class="flex items-center justify-between">
            @if ($editing)
                <button type="submit" form="delete-type" class="btn-danger !text-xs"><i data-lucide="trash-2" class="size-3.5"></i> Hapus Tipe</button>
            @else
                <span></span>
            @endif
            <button type="submit" class="btn-primary !px-6"><i data-lucide="check" class="size-4"></i> Simpan Tipe Kamar</button>
        </div>
    </form>
    @if ($editing)
        <form id="delete-type" method="POST" action="{{ route('room-types.destroy', $roomType) }}" onsubmit="return confirm('Hapus tipe kamar ini beserta unit kamarnya?')" class="hidden">@csrf @method('DELETE')</form>
    @endif
@endsection
