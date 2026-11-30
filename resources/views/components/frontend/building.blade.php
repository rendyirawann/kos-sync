@props(['variant' => 0, 'night' => false])
{{--
    Ilustrasi gedung kos modern (SVG murni, tanpa aset eksternal).
    Dipakai sebagai pengganti foto selama pemilik belum mengunggah foto asli.
    variant: memilih variasi warna fasad; night: suasana malam (jendela menyala).
--}}
@php
    $palettes = [
        ['wall' => '#e8e6f5', 'dark' => '#3a3768', 'wood' => '#b98552', 'sky1' => '#c9d8ff', 'sky2' => '#eef2ff'],
        ['wall' => '#f1ede6', 'dark' => '#2f3a4a', 'wood' => '#a8743f', 'sky1' => '#cfe7ff', 'sky2' => '#f3f8ff'],
        ['wall' => '#e7eef0', 'dark' => '#2c3d4f', 'wood' => '#c08a55', 'sky1' => '#d6ccff', 'sky2' => '#f4f1ff'],
        ['wall' => '#efe9f4', 'dark' => '#3b2f5c', 'wood' => '#b07d4c', 'sky1' => '#bfe9e4', 'sky2' => '#effcfa'],
    ];
    $c = $palettes[abs((int) $variant) % count($palettes)];
    $sky1 = $night ? '#1b1850' : $c['sky1'];
    $sky2 = $night ? '#3c32b0' : $c['sky2'];
    $glass = $night ? '#ffd58a' : '#9fb4d8';
    $glassAlt = $night ? '#ffe7b3' : '#c3d2ec';
    $uid = 'b' . substr(md5($variant . ($night ? 'n' : 'd') . uniqid('', true)), 0, 6);
@endphp
<svg viewBox="0 0 400 300" preserveAspectRatio="xMidYMid slice" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"
    {{ $attributes->merge(['class' => 'h-full w-full']) }}>
    <defs>
        <linearGradient id="{{ $uid }}s" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="{{ $sky1 }}" />
            <stop offset="1" stop-color="{{ $sky2 }}" />
        </linearGradient>
        <linearGradient id="{{ $uid }}g" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="{{ $glassAlt }}" />
            <stop offset="1" stop-color="{{ $glass }}" />
        </linearGradient>
    </defs>
    <rect width="400" height="300" fill="url(#{{ $uid }}s)" />
    @if ($night)
        <circle cx="330" cy="50" r="16" fill="#fff7d6" opacity=".9" />
        <circle cx="60" cy="40" r="1.6" fill="#fff" /><circle cx="140" cy="28" r="1.2" fill="#fff" /><circle cx="250" cy="60" r="1.4" fill="#fff" />
    @else
        <circle cx="330" cy="55" r="22" fill="#fff" opacity=".7" />
    @endif

    {{-- gedung belakang --}}
    <rect x="18" y="120" width="70" height="150" fill="{{ $c['dark'] }}" opacity=".25" />
    <rect x="318" y="110" width="70" height="160" fill="{{ $c['dark'] }}" opacity=".22" />

    {{-- gedung utama --}}
    <rect x="70" y="78" width="160" height="192" fill="{{ $c['wall'] }}" />
    <rect x="62" y="70" width="176" height="12" rx="2" fill="{{ $c['dark'] }}" />
    <rect x="230" y="112" width="110" height="158" fill="{{ $c['dark'] }}" />
    <rect x="224" y="104" width="122" height="10" rx="2" fill="{{ $c['dark'] }}" opacity=".85" />
    <rect x="238" y="122" width="12" height="148" fill="{{ $c['wood'] }}" />

    {{-- jendela gedung putih --}}
    @foreach ([96, 146, 196] as $wy)
        @foreach ([84, 124, 164] as $wx)
            <rect x="{{ $wx }}" y="{{ $wy }}" width="30" height="34" rx="2" fill="url(#{{ $uid }}g)" />
            <rect x="{{ $wx }}" y="{{ $wy + 34 }}" width="30" height="3" fill="{{ $c['dark'] }}" opacity=".35" />
        @endforeach
    @endforeach
    <rect x="206" y="96" width="14" height="140" fill="{{ $c['wood'] }}" opacity=".9" />

    {{-- jendela gedung gelap --}}
    @foreach ([128, 176, 224] as $wy)
        <rect x="262" y="{{ $wy }}" width="60" height="32" rx="2" fill="url(#{{ $uid }}g)" opacity=".95" />
        <rect x="262" y="{{ $wy + 32 }}" width="60" height="4" fill="#000" opacity=".25" />
        <line x1="292" y1="{{ $wy }}" x2="292" y2="{{ $wy + 32 }}" stroke="{{ $c['dark'] }}" stroke-width="2" />
    @endforeach

    {{-- pintu & lantai dasar --}}
    <rect x="128" y="236" width="44" height="34" fill="{{ $c['wood'] }}" />
    <rect x="148" y="236" width="2" height="34" fill="{{ $c['dark'] }}" opacity=".5" />
    <rect x="0" y="268" width="400" height="32" fill="#9aa3b5" opacity=".55" />
    <rect x="0" y="266" width="400" height="4" fill="#c7cdd8" />

    {{-- pohon --}}
    <ellipse cx="40" cy="236" rx="30" ry="38" fill="#3f8f6b" />
    <ellipse cx="58" cy="250" rx="22" ry="26" fill="#2f7a59" />
    <rect x="38" y="250" width="5" height="20" fill="#5b4636" />
    <ellipse cx="362" cy="242" rx="26" ry="32" fill="#3f8f6b" />
    <rect x="360" y="254" width="5" height="16" fill="#5b4636" />
    <ellipse cx="212" cy="262" rx="18" ry="9" fill="#4c9d74" />
</svg>
