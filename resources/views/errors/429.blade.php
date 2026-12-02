@extends('errors.layout')

@section('title', 'Terlalu Banyak Permintaan')
@section('code', '429')
@section('heading', 'Terlalu Banyak Permintaan')
@php
    $retry = isset($exception) && method_exists($exception, 'getHeaders') ? (int) ($exception->getHeaders()['Retry-After'] ?? 0) : 0;
@endphp
@section('message', $retry > 0 ? 'Terlalu banyak permintaan. Coba lagi dalam ' . $retry . ' detik.' : 'Terlalu banyak permintaan dalam waktu singkat. Tunggu sebentar lalu coba lagi.')
