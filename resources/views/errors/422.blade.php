@extends('errors.layout')

@section('title', 'Data Tidak Valid')
@section('code', '422')
@section('heading', 'Data Tidak Valid')
@section('message', \App\Support\ErrorMessage::for($exception ?? null, 'Data yang dikirim belum lengkap atau tidak sesuai. Kembali dan periksa isian Anda.'))
