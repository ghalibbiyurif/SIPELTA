@php
    $osisPage = request()->query('page', 'dashboard');
    $osisPageTitles = [
        'dashboard' => 'Dashboard OSIS',
        'periksa-kerapihan' => 'Periksa Kerapihan',
        'riwayat-laporan' => 'Riwayat Laporan',
    ];

    if (!array_key_exists($osisPage, $osisPageTitles)) {
        $osisPage = 'dashboard';
    }
@endphp

@extends('layouts.osis')

@section('title', 'SIPELTA | ' . $osisPageTitles[$osisPage])

@section('content')
    @switch($osisPage)
        @case('periksa-kerapihan')
            @include('dashboard.osis.periksa-kerapihan')
            @break
        @case('riwayat-laporan')
            @include('dashboard.osis.riwayat-laporan')
            @break
        @default
            @include('dashboard.osis.dashboard')
    @endswitch
@endsection
