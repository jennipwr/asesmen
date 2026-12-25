@extends('layouts.index')
@section('title', 'Daftar Pertemuan')
@section('ExtraCSS')
    <link rel="stylesheet" href="{{ asset('assets/css/mahasiswa-pertemuan.css') }}">
@endsection
@section('content')
@php
    $total = $kartu->count();
    $tuntas = $kartu->where('tuntas', true)->count();
    $persen = $total ? (int) round($tuntas / $total * 100) : 0;
@endphp
<div class="meeting-page">
    <header class="meeting-hero mb-4">
        <div class="meeting-hero-main">
            <span class="meeting-hero-icon"><i class="ti ti-books" aria-hidden="true"></i></span>
            <div>
                <div class="meeting-eyebrow">Pembelajaran</div>
                <h1>Daftar Pertemuan</h1>
                <p>Akses materi dan latihan mata kuliah Proses Bisnis.</p>
            </div>
        </div>
        <div class="meeting-progress" aria-label="{{ $tuntas }} dari {{ $total }} pertemuan tuntas">
            <div class="meeting-ring" aria-hidden="true">
                <svg viewBox="0 0 56 56">
                    <circle class="meeting-ring-track" cx="28" cy="28" r="24"/>
                    <circle class="meeting-ring-fill" cx="28" cy="28" r="24" pathLength="100" stroke-dasharray="{{ $persen }} 100" transform="rotate(-90 28 28)"/>
                </svg>
                <strong>{{ $persen }}%</strong>
            </div>
            <div><strong>{{ $tuntas }} dari {{ $total }}</strong><span>Pertemuan tuntas</span></div>
        </div>
    </header>
    @if ($total)
        <div class="meeting-heading mb-3">
            <h2>Materi perkuliahan</h2>
            <span>{{ $total }} pertemuan</span>
        </div>
        <div class="meeting-grid">
            @foreach ($kartu as $item)
                @php
                    $p = $item['pertemuan'];
                    $nomor = str_pad((string) $item['nomor'], 2, '0', STR_PAD_LEFT);
                    [$label, $warna, $ikon, $keterangan, $aksi] = match ($item['status']) {
                        'terkunci' => ['Terkunci', 'locked', 'lock', 'Akses pertemuan belum terbuka.', 'Belum dapat diakses'],
                        'berjalan' => ['Belum selesai', 'purple', 'clock', 'Latihan terakhir belum diselesaikan.', 'Lanjutkan latihan'],
                        'tuntas' => ['Tuntas', 'green', 'circle-check', 'Ketuntasan pembelajaran telah tercapai.', 'Tinjau pertemuan'],
                        'remedial' => ['Perlu remedial', 'orange', 'refresh', 'Masih ada topik yang belum mencapai KKM.', 'Lihat detail'],
                        'sementara' => ['Menunggu penilaian', 'yellow', 'clock', 'Hasil latihan belum final.', 'Lihat detail'],
                        'selesai' => ['Selesai', 'green', 'check', 'Latihan telah diselesaikan.', 'Tinjau pertemuan'],
                        default => ['Belum dikerjakan', 'blue', 'book', 'Belum ada percobaan latihan.', 'Mulai belajar'],
                    };
                @endphp
                <article id="pertemuan-{{ $p->getKey() }}" class="card meeting-card meeting-tone-{{ $warna }} {{ $item['terbuka'] ? '' : 'meeting-locked' }} mb-0">
                    <div class="meeting-cover">
                        <span class="meeting-cover-label">Pertemuan</span>
                        <span class="meeting-cover-number">{{ $nomor }}</span>
                    </div>
                    <div class="meeting-body">
                        <div class="meeting-status"><i class="ti ti-{{ $ikon }}" aria-hidden="true"></i>{{ $label }}</div>
                        <h3>{{ $p->judul_pertemuan }}</h3>
                        <p class="meeting-description">{{ $keterangan }}</p>
                        <div class="meeting-score">
                            <span>Nilai terakhir</span>
                            <strong>{{ $item['nilai'] !== null ? $item['nilai'].'%' : '—' }}</strong>
                        </div>
                        @if ($item['terbuka'])
                            <a class="meeting-action" href="{{ route('latihan.detail', $p) }}" aria-label="{{ $aksi }}: {{ $p->judul_pertemuan }} (pertemuan {{ $nomor }})">{{ $aksi }} <i class="ti ti-arrow-right" aria-hidden="true"></i></a>
                        @else
                            <div class="meeting-action meeting-disabled">Belum dapat diakses <i class="ti ti-lock" aria-hidden="true"></i></div>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @else
        <section class="card meeting-empty mb-0">
            <i class="ti ti-books" aria-hidden="true"></i>
            <h2>Belum ada pertemuan</h2>
            <p>Pertemuan akan tampil setelah diterbitkan.</p>
        </section>
    @endif
</div>
@endsection
