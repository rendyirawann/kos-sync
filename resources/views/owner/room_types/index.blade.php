@extends('owner.layout')

@section('title', 'Tipe Kamar')
@section('eyebrow', 'Tipe Kamar')
@section('heading', 'Semua Tipe Kamar')

@section('actions')
    <a href="{{ route('room-types.create', array_filter(['property' => $propertyId])) }}" class="btn-primary"><i data-lucide="plus" class="size-4"></i> Tambah Tipe Kamar</a>
@endsection

@section('content')
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-slate-200/80 bg-slate-50/80 text-xs uppercase tracking-wider text-slate-500">
                        <th class="px-5 py-3.5 font-semibold">Tipe</th>
                        <th class="px-5 py-3.5 font-semibold">Kos</th>
                        <th class="px-5 py-3.5 font-semibold">Harga</th>
                        <th class="px-5 py-3.5 font-semibold">Kamar</th>
                        <th class="px-5 py-3.5"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($roomTypes as $type)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-4"><p class="font-bold text-slate-900">{{ $type->name }}</p><p class="text-xs text-slate-500">{{ $type->facilities->pluck('name')->take(4)->implode(' · ') }}</p></td>
                            <td class="px-5 py-4 text-slate-700">{{ $type->property->name }}</td>
                            <td class="px-5 py-4 font-bold text-brand-700">{{ \App\Support\Money::idr($type->price_monthly) }}</td>
                            <td class="px-5 py-4"><b class="text-emerald-600">{{ $type->available_rooms_count }}</b> / {{ $type->rooms_count }} kosong</td>
                            <td class="px-5 py-4 text-right"><a href="{{ route('room-types.edit', $type) }}" class="btn-light !px-3 !py-1.5 !text-xs">Ubah</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-12 text-center text-sm text-slate-500">Belum ada tipe kamar.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
