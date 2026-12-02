@extends('errors.layout')

@section('title', 'Akses Ditolak')
@section('code', '403')
@section('heading', 'Akses Ditolak')
@section('message', \App\Support\ErrorMessage::for($exception ?? null, 'Anda tidak memiliki akses ke halaman ini.'))
