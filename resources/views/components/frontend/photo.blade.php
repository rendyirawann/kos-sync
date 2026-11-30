@props(['src' => null, 'alt' => '', 'seed' => 0, 'eager' => false, 'width' => 800, 'height' => 600, 'night' => false])
{{--
    Foto kos/kamar. Bila belum ada foto yang diunggah, tampil ilustrasi gedung
    (x-frontend.building) agar layout tetap rapi.
--}}
@if ($src)
    <img src="{{ $src }}" alt="{{ $alt }}" width="{{ $width }}" height="{{ $height }}"
        loading="{{ $eager ? 'eager' : 'lazy' }}" decoding="async"
        {{ $attributes->merge(['class' => 'h-full w-full object-cover']) }} />
@else
    <div role="img" aria-label="{{ $alt }}" {{ $attributes->merge(['class' => 'h-full w-full overflow-hidden']) }}>
        <x-frontend.building :variant="$seed" :night="$night" />
    </div>
@endif
