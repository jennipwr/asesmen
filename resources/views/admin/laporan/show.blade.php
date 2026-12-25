@extends('layouts.index')

@section('title', 'Detail Laporan Soal')

@section('ExtraCSS')
    <link rel="stylesheet" href="{{ asset('assets/css/laporan-detail.css') }}">
@endsection

@section('content')
    @php
        $backUrl = route('laporan.index', ($preview ?? false) ? ['preview' => 1] : []);
    @endphp

    <a class="btn btn-outline-primary mb-3" href="{{ $backUrl }}">
        Kembali ke daftar laporan
    </a>

    <div class="report-standalone">
        @include('admin.laporan._detail')
    </div>
@endsection

@section('ExtraJS')
    <script src="{{ asset('assets/js/laporan-admin.js') }}" defer></script>
@endsection