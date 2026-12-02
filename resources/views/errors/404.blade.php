@extends('errors.layout')

@section('title', 'Halaman Tidak Ditemukan')
@section('code', '404')
@section('heading', 'Halaman Tidak Ditemukan')
@section('message', \App\Support\ErrorMessage::for($exception ?? null, 'Halaman yang Anda cari sudah dipindahkan atau tidak pernah ada.'))
