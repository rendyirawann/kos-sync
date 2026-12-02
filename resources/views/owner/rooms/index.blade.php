@extends('owner.layout')

@section('title', 'Manajemen Kamar')
@section('eyebrow', 'Kamar')
@section('heading', 'Manajemen Kamar')

@section('actions')
    <a href="{{ route('rooms.create') }}" class="btn-primary"><i data-lucide="plus" class="size-4"></i> Tambah Kamar</a>
@endsection

@section('content')
    <div class="card flex flex-col justify-between gap-3 p-4 sm:p-5 lg:flex-row lg:items-center">
        <div>
            <h2 class="text-lg font-bold text-slate-900">Daftar Unit Kamar</h2>
            <p class="text-xs text-slate-500">Kelola ketersediaan, status perbaikan, dan penghuni tiap kamar.</p>
        </div>
        <div class="flex flex-wrap items-center gap-1.5">
            <form method="GET" class="mr-1">
                @if (! empty($filters['status']))<input type="hidden" name="status" value="{{ $filters['status'] }}" />@endif
                <label for="f-property" class="sr-only">Kos</label>
                <select id="f-property" name="property" class="form-input !py-1.5 !text-xs" onchange="this.form.submit()">
                    <option value="">Semua kos</option>
                    @foreach ($properties as $p)
                        <option value="{{ $p->id }}" @selected((int) ($filters['property'] ?? 0) === $p->id)>{{ $p->name }}</option>
                    @endforeach
                </select>
            </form>
            @php $total = $summary->sum(); @endphp
            <a href="{{ route('rooms.index', array_filter(['property' => $filters['property'] ?? null])) }}" @class(['rounded-lg px-3.5 py-1.5 text-xs font-semibold', 'bg-brand-600 text-white' => empty($filters['status']), 'bg-slate-100 text-slate-600 hover:bg-slate-200' => ! empty($filters['status'])])>Semua ({{ $total }})</a>
            @foreach ($statuses as $value => $label)
                <a href="{{ route('rooms.index', array_filter(['status' => $value, 'property' => $filters['property'] ?? null])) }}" @class(['rounded-lg px-3.5 py-1.5 text-xs font-semibold', 'bg-brand-600 text-white' => ($filters['status'] ?? null) === $value, 'bg-slate-100 text-slate-600 hover:bg-slate-200' => ($filters['status'] ?? null) !== $value])>{{ $label }} ({{ $summary[$value] ?? 0 }})</a>
            @endforeach
        </div>
    </div>

    @include('owner.rooms._grid', ['rooms' => $rooms, 'showProperty' => true])

    @if ($rooms->hasPages())
        <div>{{ $rooms->links() }}</div>
    @endif
@endsection
