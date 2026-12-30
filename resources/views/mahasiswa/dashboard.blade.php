@extends('layouts.index')

@section('title', 'Dashboard Mahasiswa')

@section('ExtraCSS')
    <link rel="stylesheet" href="{{ asset('assets/css/dashboard-admin.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/dashboard-mahasiswa.css') }}">
@endsection

@section('content')
@php
    $nama = trim((string) auth()->user()?->nama);
    $namaDepan = explode(' ', $nama)[0];
    $adaHasilFinal = $grafik->contains(fn ($p) => $p['nilai'] !== null);
    $adaRiwayat = $ringkasan['riwayat'] > 0;
    $statistik = [
        ['Pertemuan terbuka', $ringkasan['terbuka'] . ' / ' . $ringkasan['total'], 'lock-open', 'latihan.index'],
        ['Pertemuan tuntas', $ringkasan['tuntas'], 'circle-check', 'latihan.index'],
        ['Perlu remedial', $ringkasan['remedial'], 'refresh', 'latihan.index'],
        ['Riwayat latihan', $ringkasan['riwayat'], 'clipboard-list', 'latihan.riwayat'],
    ];
@endphp

<div class="dash-admin dash-student">
    {{-- Hero Banner --}}
    <header class="dash-hero mb-4">
        <div class="dash-hero-copy">
            <div class="dash-eyebrow">Selamat datang kembali</div>
            <h1>{{ $namaDepan !== '' ? "Halo, {$namaDepan}!" : 'Halo!' }}</h1>
            <p>Siap melanjutkan pembelajaran hari ini?</p>
            <a class="btn btn-primary" href="{{ route('latihan.index') }}">
                <i class="ti ti-books me-1"></i> Lihat pertemuan
            </a>
        </div>

        <div class="dash-hero-art" aria-hidden="true">
            <div class="dash-art-card">
                <i class="ti ti-clipboard-check"></i>
                <span></span>
                <span></span>
            </div>
            <div class="dash-art-check">
                <i class="ti ti-check"></i>
            </div>
            <div class="dash-art-chart">
                <b></b><b></b><b></b><b></b>
            </div>
        </div>
    </header>

    {{-- Ringkasan Statistik --}}
    <section class="dash-metrics mb-4" aria-label="Ringkasan progres">
        @foreach ($statistik as [$label, $nilai, $ikon, $tujuan])
            <article class="card dash-metric mb-0">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="dash-icon dash-tone-{{ $loop->index }}">
                        <i class="ti ti-{{ $ikon }}"></i>
                    </span>
                    @if ($tujuan !== 'latihan.riwayat' || $adaRiwayat)
                        <a class="dash-arrow" href="{{ route($tujuan) }}" aria-label="Lihat {{ $label }}">
                            <i class="ti ti-arrow-up-right"></i>
                        </a>
                    @endif
                </div>
                <div class="dash-number">{{ $nilai }}</div>
                <h2>{{ $label }}</h2>
            </article>
        @endforeach
    </section>

    {{-- Pembelajaran: Lanjutkan Pembelajaran & Aktivitas Terbaru --}}
    <div class="dash-grid student-bottom mb-4">
        {{-- Kolom Kiri: Lanjutkan Pembelajaran --}}
        <section class="card dash-panel student-overview-panel mb-0">
            <div class="dash-heading">
                <div>
                    <h2>Lanjutkan pembelajaran</h2>
                </div>
            </div>

            @php
                $fokus = $lanjutkan
                    ->where('terbuka', true)
                    ->sortBy(fn ($item) => match ($item['status']) {
                        'berjalan' => 0,
                        'remedial' => 1,
                        'belum_mulai' => 2,
                        'sementara' => 3,
                        default => 4,
                    })
                    ->first();
            @endphp

            @if ($fokus)
                @php
                    $fokusStatus = match ($fokus['status']) {
                        'berjalan' => 'Latihan belum selesai',
                        'remedial' => 'Perlu remedial',
                        'belum_mulai' => 'Belum dikerjakan',
                        'sementara' => 'Hasil sementara',
                        default => 'Tinjau pembelajaran',
                    };
                @endphp
                <div class="student-focus">
                    <div class="student-focus-copy">
                        <span class="student-focus-meta">Pertemuan {{ $fokus['nomor'] }} · {{ $fokusStatus }}</span>
                        <h3 class="student-focus-title">{{ $fokus['pertemuan']->judul_pertemuan }}</h3>
                        <a class="btn btn-primary btn-sm" href="{{ route('latihan.detail', $fokus['pertemuan']) }}">
                            {{ $fokus['status'] === 'berjalan' ? 'Lanjutkan latihan' : 'Buka pertemuan' }}
                            <i class="ti ti-chevron-right"></i>
                        </a>
                    </div>
                    <img class="student-art" src="{{ asset('assets/images/dashboard/latihan.svg') }}" alt="">
                </div>

                <div class="student-list-heading">
                    <span>Daftar pertemuan</span>
                    <span>Skor terakhir</span>
                </div>
            @endif

            @forelse ($lanjutkan as $item)
                @php
                    $p = $item['pertemuan'];
                    $skor = $hasilFinal->get($p->getKey())?->nilai_akhir;
                    [$label, $warna] = match ($item['status']) {
                        'tuntas' => ['Tuntas', 'pill-success'],
                        'remedial' => ['Perlu remedial', 'student-pill-warning'],
                        'sementara' => ['Menunggu penilaian', 'student-pill-warning'],
                        'berjalan' => ['Belum selesai', 'dash-pill-blue'],
                        'belum_mulai' => ['Belum dikerjakan', 'dash-pill-blue'],
                        'selesai' => ['Selesai', 'pill-success'],
                        default => ['Terkunci', 'pill-muted'],
                    };
                @endphp
                <div class="student-meeting">
                    <span class="dash-file student-meeting-number">
                        {{ str_pad($item['nomor'], 2, '0', STR_PAD_LEFT) }}
                    </span>
                    <div class="student-meeting-copy">
                        <strong>{{ $p->judul_pertemuan }}</strong>
                        <span class="pill {{ $warna }}">{{ $label }}</span>
                    </div>
                    <strong class="student-last-score">
                        {{ $skor !== null ? rtrim(rtrim(number_format($skor, 2, ',', '.'), '0'), ',') : '—' }}
                    </strong>
                    @if ($item['terbuka'])
                        <a
                            class="dash-arrow"
                            href="{{ route('latihan.detail', $p) }}"
                            aria-label="Buka {{ $p->judul_pertemuan }}"
                        >
                            <i class="ti ti-chevron-right"></i>
                        </a>
                    @else
                        <i class="ti ti-lock text-muted"></i>
                    @endif
                </div>
            @empty
                <div class="dash-empty">
                    <i class="ti ti-books"></i>
                    <p>Belum ada pertemuan yang diterbitkan.</p>
                </div>
            @endforelse

            <a class="student-more" href="{{ route('latihan.index') }}">
                <span class="dash-file"><i class="ti ti-books"></i></span>
                <span>Lihat materi lainnya</span>
                <i class="ti ti-chevron-right ms-auto"></i>
            </a>
        </section>

        {{-- Kolom Kanan: Aktivitas Terbaru --}}
        <section class="card dash-panel student-overview-panel mb-0">
            <div class="dash-heading">
                <div>
                    <h2>Aktivitas terbaru</h2>
                </div>
                <span class="dash-icon dash-tone-1">
                    <i class="ti ti-history"></i>
                </span>
            </div>

            @if ($terbaru)
                @php
                    [$label, $warna, $rute] = match (true) {
                        $terbaru->status_percobaan === 'dikerjakan' => ['Sedang dikerjakan', 'dash-pill-blue', 'latihan.kerjakan'],
                        $terbaru->status_percobaan === 'dibatalkan' => ['Dibatalkan', 'pill-muted', null],
                        in_array($terbaru->status_hasil, ['sementara', 'belum_dinilai'], true) => ['Hasil sementara', 'student-pill-warning', 'latihan.hasil'],
                        default => ['Latihan selesai', 'pill-success', 'latihan.hasil'],
                    };
                @endphp
                <div class="student-activity">
                    <div class="student-activity-top">
                        <div class="student-focus-copy">
                            <span class="pill {{ $warna }}">{{ $label }}</span>
                            <span class="text-muted small">
                                Pertemuan {{ $terbaru->pertemuan?->nomor_pertemuan }}
                            </span>
                        </div>
                        <img class="student-art-small" src="{{ asset('assets/images/dashboard/aktivitas.svg') }}" alt="">
                    </div>

                    <h3>{{ $terbaru->pertemuan?->judul_pertemuan ?? 'Latihan' }}</h3>

                    @if ($terbaru->status_percobaan === 'selesai' && $terbaru->nilai_akhir !== null)
                        <div class="student-result">
                            <span>{{ $terbaru->status_hasil === 'sementara' ? 'Skor sementara' : 'Skor latihan' }}</span>
                            <strong>{{ rtrim(rtrim(number_format($terbaru->nilai_akhir, 2, ',', '.'), '0'), ',') }}</strong>
                        </div>
                    @endif

                    @if ($rute)
                        <a class="btn btn-outline-primary" href="{{ route($rute, $terbaru) }}">
                            {{ $rute === 'latihan.kerjakan' ? 'Lanjutkan latihan' : 'Lihat hasil latihan' }}
                            <i class="ti ti-chevron-right ms-1"></i>
                        </a>
                    @endif
                </div>
            @else
                <div class="student-activity-empty">
                    <img
                        class="student-activity-empty-art"
                        src="{{ asset('assets/images/dashboard/aktivitas.svg') }}"
                        alt=""
                        aria-hidden="true"
                    >

                    <h3>Belum ada aktivitas latihan</h3>

                    <p>
                        Anda belum memulai latihan. Aktivitas latihan Anda
                        akan ditampilkan di sini setelah Anda memulai latihan pertama.
                    </p>
                </div>
            @endif

            @if ($sebelumnya->isNotEmpty())
                <h3 class="student-previous-title">Aktivitas sebelumnya</h3>
                @foreach ($sebelumnya as $a)
                    @php
                        $jenis = match ($a->jenis_latihan ?? $a->tipe_percobaan) {
                            'awal' => 'Latihan utama',
                            'remedial' => 'Latihan remedial',
                            'penguatan' => 'Latihan penguatan',
                            'mandiri' => 'Latihan mandiri',
                            default => 'Latihan adaptif',
                        };
                        $tujuan = match ($a->status_percobaan) {
                            'dikerjakan' => 'latihan.kerjakan',
                            'selesai' => 'latihan.hasil',
                            default => null,
                        };
                        $labelSkor = $a->status_percobaan === 'dibatalkan'
                            ? 'Batal'
                            : ($a->status_hasil === 'sementara' ? 'Sementara' : 'Skor');
                        $tanggal = ($a->waktu_selesai ?? $a->waktu_mulai)?->format('d/m/Y');
                    @endphp
                    <div class="student-previous">
                        <span class="dash-file">
                            <i class="ti ti-{{ $a->tipe_percobaan === 'awal' ? 'clipboard-check' : 'refresh' }}"></i>
                        </span>
                        <div class="student-meeting-copy">
                            <strong>{{ $jenis }}</strong>
                            <span class="text-muted small">
                                {{ $tanggal }} · Pertemuan {{ $a->pertemuan?->nomor_pertemuan }}
                            </span>
                        </div>
                        <div class="text-end">
                            <strong>
                                {{ $a->status_percobaan === 'selesai' && $a->nilai_akhir !== null ? rtrim(rtrim(number_format($a->nilai_akhir, 2, ',', '.'), '0'), ',') : '—' }}
                            </strong>
                            <div class="text-muted small">{{ $labelSkor }}</div>
                        </div>
                        @if ($tujuan)
                            <a class="dash-arrow" href="{{ route($tujuan, $a) }}" aria-label="Buka {{ $jenis }}">
                                <i class="ti ti-chevron-right"></i>
                            </a>
                        @endif
                    </div>
                @endforeach
            @endif

            @if ($adaRiwayat)
                <a class="dash-link student-history" href="{{ route('latihan.riwayat') }}">
                    Lihat riwayat latihan <i class="ti ti-chevron-right"></i>
                </a>
            @endif
        </section>

    </div>

    {{-- Grafik Perkembangan Hasil Latihan --}}
    
</div>
@endsection

@section('ExtraJS')
    <script src="{{ asset('assets/js/dashboard-mahasiswa.js') }}" defer></script>
@endsection
