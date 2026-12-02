@extends('errors.layout')

@section('title', 'Perlu Masuk')
@section('code', '401')
@section('heading', 'Perlu Masuk')
@section('message', \App\Support\ErrorMessage::for($exception ?? null, 'Anda perlu masuk terlebih dahulu untuk membuka halaman ini.'))
@section('action')
    <a class="btn" href="{{ route('login') }}">Masuk</a>
@endsection
