@extends('layouts.index')

@section('title', 'Latihan Aktif')

@section('ExtraCSS')
    <link rel="stylesheet" href="{{ asset('assets/css/dashboard-admin.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/dashboard-mahasiswa.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/latihan-aktif.css') }}">
@endsection

@section('content')
    <div class="dash-admin dash-student active-page">
        <header class="dash-hero active-hero mb-4">
            <div class="dash-hero-copy">
                <div class="active-eyebrow">Pembelajaran</div>
                <h1>Latihan Aktif</h1>
                <p>Lanjutkan latihan yang belum kamu selesaikan.</p>
                <div class="active-count">
                    <i class="ti ti-clock" aria-hidden="true"></i>
                    {{ $latihanAktif->count() }} latihan belum selesai
                </div>
            </div>

            <div class="dash-hero-art" aria-hidden="true">
                <div class="dash-art-card active-art-card">
                    <div class="active-art-clip"></div>
                    @foreach (range(1, 3) as $baris)
                        <div class="active-art-row">
                            <i class="ti ti-check"></i>
                            <span></span>
                        </div>
                    @endforeach
                </div>
                <div class="active-art-clock">
                    <i class="ti ti-clock"></i>
                </div>
            </div>
        </header>

        <section class="active-list" aria-labelledby="active-title">
            <div class="active-list-heading">
                <h2 id="active-title">Latihan tersimpan</h2>
                <span>{{ $latihanAktif->count() }} latihan</span>
            </div>

            @forelse ($latihanAktif as $latihan)
                @php
                    $total = $latihan->soal_percobaan_count;
                    $terjawab = $latihan->terjawab_count;
                    $persen = $total > 0 ? round(100 * $terjawab / $total) : 0;
                    $durasiDetik = max(0, (int) ($latihan->durasi_aktif_detik ?? 0));
                    $durasiJam = intdiv($durasiDetik, 3600);
                    $durasiMenit = intdiv($durasiDetik % 3600, 60);
                    $durasiSisaDetik = $durasiDetik % 60;
                    $durasi = $durasiJam > 0
                        ? sprintf('%02d:%02d:%02d', $durasiJam, $durasiMenit, $durasiSisaDetik)
                        : sprintf('%02d:%02d', $durasiMenit, $durasiSisaDetik);
                    $jenis = match ($latihan->jenis_latihan ?? $latihan->tipe_percobaan) {
                        'awal' => 'Latihan utama',
                        'remedial' => 'Latihan remedial',
                        'penguatan' => 'Latihan penguatan',
                        'mandiri' => 'Latihan mandiri',
                        default => 'Latihan adaptif',
                    };
                @endphp

                <article class="card active-item mb-0">
                    <div class="active-item-heading">
                        <span class="dash-icon active-number">
                            {{ str_pad((string) $latihan->pertemuan->nomor_pertemuan, 2, '0', STR_PAD_LEFT) }}
                        </span>
                        <div class="active-item-copy">
                            <h3>{{ $latihan->pertemuan->judul_pertemuan }}</h3>
                            <div class="active-meta">{{ $jenis }}</div>
                        </div>
                        <span class="active-status">Belum selesai</span>
                    </div>

                    <div class="active-progress-label">
                        <strong>{{ $terjawab }} dari {{ $total }} soal terjawab</strong>
                        <strong>{{ $persen }}%</strong>
                    </div>
                    <div class="active-progress" role="progressbar"
                         aria-label="Progres latihan"
                         aria-valuenow="{{ $persen }}" aria-valuemin="0" aria-valuemax="100">
                        <span style="width: {{ $persen }}%"></span>
                    </div>

                    <div class="active-footer">
                        <div class="active-footer-meta">
                            <div class="active-meta active-footer-detail">
                                <i class="ti ti-calendar" aria-hidden="true"></i>
                                <span>Dimulai {{ $latihan->waktu_mulai?->locale('id')->translatedFormat('d M Y, H:i') ?? '—' }}</span>
                            </div>
                            <div class="active-meta active-footer-detail active-duration">
                                <i class="ti ti-clock" aria-hidden="true"></i>
                                <span>Durasi: {{ $durasi }}</span>
                            </div>
                        </div>
                        <a class="btn btn-primary" href="{{ route('latihan.kerjakan', $latihan) }}">
                            Lanjutkan latihan <i class="ti ti-chevron-right" aria-hidden="true"></i>
                        </a>
                    </div>
                </article>
            @empty
                <div class="card dash-empty active-empty mb-0">
                    <i class="ti ti-clipboard-check" aria-hidden="true"></i>
                    <h3>Belum ada latihan aktif</h3>
                    <p>Latihan yang belum selesai akan muncul di sini.</p>
                </div>
            @endforelse
        </section>
    </div>
@endsection
