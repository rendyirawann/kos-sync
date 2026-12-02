{{-- Field ikon, jenis, dan urutan fasilitas (dipakai form tambah & ubah). --}}
<div>
    <label for="icon" class="form-label">Ikon</label>
    <select id="icon" name="icon" @class(['form-input', 'is-invalid' => $errors->has('icon')])>
        @foreach ($icons as $key => $label)
            <option value="{{ $key }}" @selected(old('icon', $facility?->icon ?? 'check') === $key)>{{ $label }}</option>
        @endforeach
    </select>
    @error('icon') <p class="form-error">{{ $message }}</p> @enderror
</div>
<div>
    <label for="scope" class="form-label">Jenis</label>
    <select id="scope" name="scope" @class(['form-input', 'is-invalid' => $errors->has('scope')])>
        @foreach ($scopes as $value => $label)
            <option value="{{ $value }}" @selected(old('scope', $facility?->scope?->value ?? 'both') === $value)>{{ $label }}</option>
        @endforeach
    </select>
    @error('scope') <p class="form-error">{{ $message }}</p> @enderror
</div>
<x-owner.field name="sort_order" type="number" label="Urutan" :value="$facility?->sort_order ?? 0" min="0" />
