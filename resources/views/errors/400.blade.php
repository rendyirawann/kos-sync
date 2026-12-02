@extends('errors.layout')

@section('title', 'Permintaan Tidak Valid')
@section('code', '400')
@section('heading', 'Permintaan Tidak Valid')
@section('message', \App\Support\ErrorMessage::for($exception ?? null, 'Permintaan yang dikirim tidak dapat diproses. Periksa kembali alamat atau data yang Anda kirim.'))
