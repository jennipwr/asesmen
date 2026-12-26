@extends('layouts.index')
@section('title', 'Daftar Pertemuan')
@section('ExtraCSS')
    <link rel="stylesheet" href="{{ asset('assets/css/dashboard-admin.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/mahasiswa-pertemuan.css') }}">
@endsection
@section('content')
@php
    $total = $kartu->count();
    $tuntas = $kartu->where('tuntas', true)->count();
    $persen = $total ? (int) round($tuntas / $total * 100) : 0;
@endphp
<div class="meeting-page">
    <header class="dash-hero meeting-hero mb-4">
        <div class="dash-hero-copy">
            <div class="meeting-eyebrow">Pembelajaran</div>
            <h1>Daftar Pertemuan</h1>
            <p>Akses materi dan latihan mata kuliah Proses Bisnis.</p>

            <div class="meeting-progress" aria-label="{{ $tuntas }} dari {{ $total }} pertemuan tuntas">
                <div class="meeting-ring" aria-hidden="true">
                    <svg viewBox="0 0 56 56">
                        <circle class="meeting-ring-track" cx="28" cy="28" r="24"/>
                        <circle
                            class="meeting-ring-fill"
                            cx="28" cy="28" r="24"
                            pathLength="100"
                            stroke-dasharray="{{ $persen }} 100"
                            opacity="{{ $persen > 0 ? 1 : 0 }}"
                            transform="rotate(-90 28 28)"
                        />
                    </svg>
                    <strong>{{ $persen }}%</strong>
                </div>
                <div>
                    <strong>{{ $tuntas }} dari {{ $total }}</strong>
                    <span>Pertemuan tuntas</span>
                </div>
            </div>
        </div>

        <div class="dash-hero-art meeting-hero-art" aria-hidden="true">
            <svg viewBox="0 0 235 160" xmlns="http://www.w3.org/2000/svg">
                <g transform="translate(26 3)">
                    <g transform="rotate(-9 65 70)">
                        <rect x="19" y="16" width="91" height="120" rx="10" fill="#dce5f5" opacity=".5"/>
                        <rect x="15" y="11" width="91" height="120" rx="10" fill="#fff" stroke="#d7e1f0"/>
                        <path d="M25 15 V127" stroke="#91adeb" stroke-width="6" stroke-linecap="round"/>
                        <rect x="38" y="29" width="53" height="30" rx="5" fill="#e5edfc"/>
                        <path d="M48 40 H80 M48 48 H72" stroke="#6386e6" stroke-width="3" stroke-linecap="round"/>
                        <path d="M39 78 H87 M39 90 H77 M39 102 H83" stroke="#d7e1f4" stroke-width="4" stroke-linecap="round"/>
                    </g>
                    <g transform="rotate(10 119 81)">
                        <rect x="88" y="32" width="67" height="100" rx="8" fill="#fff" stroke="#d7e1f0"/>
                        <path d="M135 32 V54 L143 49 L150 54 V32" fill="#6386e6"/>
                        <path d="M100 63 H142 M100 76 H142 M100 89 H132 M100 102 H138" stroke="#d7e1f4" stroke-width="4" stroke-linecap="round"/>
                    </g>
                    <circle cx="151" cy="115" r="24" fill="#ddfaf4" stroke="#fff" stroke-width="3"/>
                    <path d="M140 115 L148 122 L162 107" stroke="#08705d" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
                </g>
            </svg>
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
