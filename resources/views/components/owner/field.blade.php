@props(['name', 'label', 'type' => 'text', 'value' => null, 'required' => false, 'hint' => null, 'placeholder' => null])
{{-- Input teks berlabel + pesan error per field (dipakai form panel Kelola Kos). --}}
@php $id = $attributes->get('id', str_replace(['[', ']'], ['_', ''], $name)); @endphp
<div {{ $attributes->only('class') }}>
    <label for="{{ $id }}" class="form-label">{{ $label }} @if ($required)<span class="text-rose-600">*</span>@endif</label>
    @if ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $attributes->get('rows', 3) }}" placeholder="{{ $placeholder }}"
            @class(['form-input', 'is-invalid' => $errors->has($name)]) @required($required)>{{ old($name, $value) }}</textarea>
    @else
        <input type="{{ $type }}" id="{{ $id }}" name="{{ $name }}" value="{{ old($name, $value) }}" placeholder="{{ $placeholder }}"
            {{ $attributes->except(['class', 'id', 'rows']) }} @class(['form-input', 'is-invalid' => $errors->has($name)]) @required($required) />
    @endif
    @if ($hint)
        <p class="mt-1 text-[11px] text-slate-500">{{ $hint }}</p>
    @endif
    @error($name) <p class="form-error">{{ $message }}</p> @enderror
</div>
