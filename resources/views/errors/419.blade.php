@extends('errors.layout')

@section('title', 'Sesi Kedaluwarsa')
@section('code', '419')
@section('heading', 'Sesi Kedaluwarsa')
@section('message', 'Sesi Anda telah kedaluwarsa. Silakan muat ulang halaman dan coba lagi.')
@section('action')
    <button type="button" class="btn" onclick="location.reload()">↻ Muat Ulang</button>
@endsection
