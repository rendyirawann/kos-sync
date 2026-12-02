@extends('owner.layout')

@section('title', 'Ubah Fasilitas')
@section('eyebrow', 'Master Data')
@section('heading', 'Ubah Fasilitas')

@section('actions')
    <a href="{{ route('facilities.index') }}" class="btn-light"><i data-lucide="arrow-left" class="size-4"></i> Kembali</a>
@endsection

@section('content')
    <form method="POST" action="{{ route('facilities.update', $facility) }}" class="card max-w-xl space-y-4 p-6" novalidate>
        @csrf @method('PUT')
        <x-owner.field name="name" label="Nama fasilitas" :value="$facility->name" required />
        @include('owner.facilities._fields', ['facility' => $facility])
        <button type="submit" class="btn-primary"><i data-lucide="check" class="size-4"></i> Simpan</button>
    </form>
@endsection
