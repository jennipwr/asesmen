@extends('layouts.index')

@section('title', 'Hasil Asesmen')

@section('ExtraCSS')
    <link rel="stylesheet" href="{{ asset('assets/css/penilaian-menunggu.css') }}">
@endsection

@section('content')
    @php
        $uraian = $percobaan->soalPercobaan()
            ->where('tipe_soal_snapshot', 'uraian')
            ->with('jawaban')
            ->get();

        $total = $uraian->count();
        $final = $uraian->filter(fn ($s) => $s->jawaban?->status_penilaian === 'final' && $s->jawaban->skor_normalisasi !== null)->count();
        $gagal = $uraian->contains(fn ($s) => $s->jawaban?->status_penilaian === 'gagal') || (bool) $percobaan->ringkasan_hasil;
        $persen = $total ? round(100 * $final / $total) : 0;
        $pertemuan = $percobaan->pertemuan;
        $jenis = $percobaan->jenis_latihan ?? $percobaan->tipe_percobaan;
        $label = match ($jenis) {
            'awal' => 'Latihan awal',
            'remedial' => 'Latihan remedial',
            'penguatan' => 'Latihan penguatan',
            'mandiri' => 'Latihan mandiri',
            default => 'Latihan adaptif',
        };
    @endphp

    <div class="pm-page" id="penilaian-menunggu" data-url="{{ url()->current() }}">
        <header class="mb-4">
            <div class="pm-eyebrow">EVALUASI PEMBELAJARAN</div>
            <h1>Hasil Asesmen</h1>
            <p class="text-muted mb-0">Penilaian hasil latihan mahasiswa</p>
        </header>

        <section class="pm-banner mb-4">
            <span class="pm-icon"><i class="ti ti-file-text"></i></span>
            <div class="flex-grow-1">
                <div class="pm-eyebrow">PERCOBAAN LATIHAN</div>
                <h2>{{ $pertemuan->judul_pertemuan }}</h2>
                <div class="text-muted">Pertemuan {{ str_pad((string) $pertemuan->nomor_pertemuan, 2, '0', STR_PAD_LEFT) }} · {{ $label }}</div>
            </div>
            <span id="pm-status" class="pm-status {{ $gagal ? 'pm-warning' : '' }}">
                {{ $gagal ? 'Penilaian tertunda' : 'Sedang dinilai' }}
            </span>
        </section>

        <section class="pm-card mb-3">
            <svg class="pm-art" viewBox="0 0 90 90" aria-hidden="true">
                <circle cx="45" cy="45" r="43" fill="#edf2fc"/>
                <rect x="26" y="19" width="39" height="51" rx="6" fill="white" stroke="#aebfe4"/>
                <rect x="35" y="14" width="21" height="10" rx="3" fill="#6584df"/>
                <path d="M34 34h23 M34 43h23 M34 52h15" stroke="#b8c8e7" stroke-width="3" stroke-linecap="round"/>
                <circle cx="65" cy="65" r="16" fill="#d9f3ea" stroke="white" stroke-width="2"/>
                <path d="M58 65l5 5 9 -11" fill="none" stroke="#16836b" stroke-width="2.5" stroke-linecap="round"/>
            </svg>
            <h2 id="pm-title">{{ $gagal ? 'Penilaian tertunda sementara' : 'Jawaban berhasil dikirim!' }}</h2>
            <p id="pm-description" class="text-muted">{{ $gagal ? 'Admin dapat mengantrekan ulang penilaian tanpa mengulang latihan.' : 'Sistem sedang menilai jawaban uraian berdasarkan rubrik penilaian.' }}</p>

            <div class="pm-progress" aria-live="polite">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                    <strong>Progres penilaian uraian</strong>
                    <strong id="pm-percent" class="pm-percent">{{ $persen }}%</strong>
                </div>
                <progress id="pm-meter" max="{{ max(1, $total) }}" value="{{ $final }}" aria-label="Progres penilaian uraian"></progress>
                <div class="pm-progress-meta mt-3">
                    <span id="pm-count">{{ $final }} dari {{ $total }} jawaban telah dinilai</span>
                    <span id="pm-live" class="pm-live">Diperbarui otomatis</span>
                </div>
                <small class="text-muted d-block mt-2">Terakhir diperbarui: <span id="pm-time">{{ now('Asia/Jakarta')->format('H.i.s') }} WIB</span></small>
            </div>
            <p class="pm-safe mb-0"><i class="ti ti-circle-check"></i> Seluruh jawaban latihan telah tersimpan dengan aman.</p>
        </section>

        <section class="pm-footer">
            <i class="ti ti-info-circle"></i>
            <div class="flex-grow-1">
                <strong>Tidak perlu menunggu di halaman ini</strong>
                <p class="text-muted mb-0">Penilaian tetap dapat berjalan meskipun kamu meninggalkan halaman.</p>
            </div>
            <a class="btn btn-primary" href="{{ route('mahasiswa.dashboard') }}">Kembali ke Beranda</a>
        </section>
    </div>
@endsection

@section('ExtraJS')
    <script src="{{ asset('assets/js/penilaian-menunggu.js') }}" defer></script>
@endsection
