@props(['tone' => 'slate'])
{{-- Badge status. tone: emerald|amber|rose|sky|brand|slate|violet atau nama warna Bootstrap dari enum (success|warning|danger|info|primary|dark|secondary). --}}
@php
    $map = [
        'success' => 'emerald', 'warning' => 'amber', 'danger' => 'rose', 'info' => 'sky',
        'primary' => 'brand', 'dark' => 'slate', 'secondary' => 'slate',
    ];
    $tone = $map[$tone] ?? $tone;
    $classes = [
        'emerald' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
        'amber' => 'border-amber-200 bg-amber-50 text-amber-700',
        'rose' => 'border-rose-200 bg-rose-50 text-rose-700',
        'sky' => 'border-sky-200 bg-sky-50 text-sky-700',
        'brand' => 'border-brand-200 bg-brand-50 text-brand-700',
        'violet' => 'border-violet-200 bg-violet-50 text-violet-700',
        'slate' => 'border-slate-200 bg-slate-100 text-slate-600',
    ][$tone] ?? 'border-slate-200 bg-slate-100 text-slate-600';
@endphp
<span {{ $attributes->merge(['class' => 'badge ' . $classes]) }}>{{ $slot }}</span>
