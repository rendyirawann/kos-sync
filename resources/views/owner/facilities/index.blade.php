@extends('owner.layout')

@section('title', 'Fasilitas')
@section('eyebrow', 'Master Data')
@section('heading', 'Fasilitas')

@section('content')
    <div class="grid gap-6 xl:grid-cols-3">
        <form method="POST" action="{{ route('facilities.store') }}" class="card h-fit space-y-4 p-6" novalidate>
            @csrf
            <h2 class="text-base font-bold text-slate-900">Tambah Fasilitas</h2>
            <x-owner.field name="name" label="Nama fasilitas" required placeholder="mis. Kulkas Bersama" />
            @include('owner.facilities._fields', ['facility' => null])
            <button type="submit" class="btn-primary w-full"><i data-lucide="plus" class="size-4"></i> Tambah</button>
        </form>

        <div class="card overflow-hidden xl:col-span-2">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-slate-200/80 bg-slate-50/80 text-xs uppercase tracking-wider text-slate-500">
                            <th class="px-5 py-3.5 font-semibold">Fasilitas</th>
                            <th class="px-5 py-3.5 font-semibold">Jenis</th>
                            <th class="px-5 py-3.5 font-semibold">Dipakai</th>
                            <th class="px-5 py-3.5"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($facilities as $facility)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3"><span class="flex items-center gap-2.5 font-semibold text-slate-800"><span class="flex size-8 items-center justify-center rounded-lg bg-brand-50 text-brand-600"><x-facility-icon :name="$facility->icon" /></span>{{ $facility->name }}</span></td>
                                <td class="px-5 py-3 text-xs text-slate-600">{{ $facility->scope->label() }}</td>
                                <td class="px-5 py-3 text-xs text-slate-600">{{ $facility->properties_count }} kos · {{ $facility->room_types_count }} tipe</td>
                                <td class="px-5 py-3 text-right">
                                    <div class="inline-flex gap-1.5">
                                        <a href="{{ route('facilities.edit', $facility) }}" class="btn-light !px-2.5 !py-1.5 !text-xs" aria-label="Ubah {{ $facility->name }}"><i data-lucide="pencil" class="size-3.5"></i></a>
                                        <form method="POST" action="{{ route('facilities.destroy', $facility) }}" onsubmit="return confirm('Hapus fasilitas {{ $facility->name }}?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn-danger !px-2.5 !py-1.5 !text-xs" aria-label="Hapus {{ $facility->name }}"><i data-lucide="trash-2" class="size-3.5"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
