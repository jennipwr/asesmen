@extends('layouts.index')
@section('title', 'Detail Pertemuan')
@section('ExtraCSS')
    <link rel="stylesheet" href="{{ asset('assets/css/mahasiswa-pertemuan.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/mahasiswa-detail-pertemuan.css') }}">
@endsection
@section('ExtraJS')
    <script src="{{ asset('assets/js/mahasiswa-detail-pertemuan.js') }}" defer></script>
@endsection
@section('content')
@php
    $nomor = str_pad((string) $pertemuan->nomor_pertemuan, 2, '0', STR_PAD_LEFT);
    [$label, $warna, $ikon, $tindakLanjut] = match ($status) {
        'berjalan' => ['Belum selesai', 'purple', 'clock', 'Lanjutkan latihan yang sedang kamu kerjakan.'],
        'tuntas' => ['Tuntas', 'green', 'circle-check', 'Kamu sudah memenuhi KKM. Lanjutkan ke pertemuan berikutnya jika tersedia.'],
        'remedial' => ['Perlu remedial', 'orange', 'alert-circle', 'Pelajari kembali topik yang belum mencapai KKM, lalu mulai remedial.'],
        'sementara' => ['Hasil sementara', 'yellow', 'clock', 'Hasil terakhir belum final. Buka hasil asesmen untuk melihat rinciannya.'],
        'selesai' => ['Selesai', 'green', 'circle-check', 'Buka hasil asesmen untuk meninjau jawaban dan penguasaan topik.'],
        default => ['Belum dikerjakan', 'blue', 'book', 'Pelajari materi terlebih dahulu, lalu mulai latihan.'],
    };
    $kkm = $hasil?->batas_penguasaan_snapshot ?? $pertemuan->batas_penguasaan;
@endphp
<div class="meeting-page detail-meeting">
    <a class="detail-back" href="{{ route('latihan.index') }}"><i class="ti ti-arrow-left" aria-hidden="true"></i> Kembali ke daftar pertemuan</a>
    <header class="meeting-hero mb-4">
        <div class="meeting-hero-main">
            <span class="meeting-hero-icon"><i class="ti ti-book" aria-hidden="true"></i></span>
            <div>
                <div class="meeting-eyebrow">Pembelajaran / Pertemuan {{ $nomor }}</div>
                <h1>{{ $pertemuan->judul_pertemuan }}</h1>
                <p>Pelajari materi dan tingkatkan penguasaanmu melalui latihan.</p>
            </div>
        </div>
    </header>
    <div class="detail-meeting-grid">
        <div class="detail-materials">
            @forelse ($pertemuan->materi as $m)
                @php
                    $punyaFile = in_array($m->getKey(), $berkasTersedia, true);
                    $pdf = $punyaFile && strtolower((string) $m->tipe_file) === 'pdf';
                @endphp
                <section class="detail-reader" aria-label="{{ $m->judul_materi }}">
                    <div class="detail-reader-head">
                        <div class="detail-reader-title">
                            <h2>{{ $pertemuan->materi->count() > 1 ? $m->judul_materi : 'Materi pembelajaran' }}</h2>
                            <span>{{ $pdf ? 'Dokumen PDF' : ($m->nama_file_asli ?? 'Materi pembelajaran') }}</span>
                        </div>
                        @if ($punyaFile)
                            <a class="detail-tool" href="{{ route('latihan.unduh', $m) }}" title="Unduh materi" aria-label="Unduh materi"><i class="ti ti-download" aria-hidden="true"></i></a>
                        @endif
                        @if ($pdf)
                            <button class="detail-tool" type="button" data-reader-focus title="Perbesar tampilan" aria-label="Perbesar tampilan" aria-pressed="false"><i class="ti ti-maximize" aria-hidden="true"></i></button>
                        @endif
                    </div>
                    @if ($pdf)
                        <iframe class="detail-pdf" src="{{ route('latihan.pratinjau', $m) }}#view=FitH" title="Pratinjau PDF {{ $m->judul_materi }}" loading="lazy"></iframe>
                        <div class="detail-reader-footer"><span>Dokumen asli</span><a href="{{ route('latihan.pratinjau', $m) }}" target="_blank" rel="noopener">Buka di tab baru <i class="ti ti-external-link" aria-hidden="true"></i></a></div>
                    @else
                        <div class="detail-material-note">
                            <h3>{{ $m->judul_materi }}</h3>
                            @if ($m->deskripsi)<p>{{ $m->deskripsi }}</p>@endif
                            @if ($punyaFile)<a href="{{ route('latihan.unduh', $m) }}">Unduh materi</a>@else<p>Tidak ada berkas materi terlampir.</p>@endif
                        </div>
                    @endif
                </section>
            @empty
                <section class="detail-reader detail-material-note"><h2>Materi pembelajaran</h2><p>Belum ada materi yang diterbitkan.</p></section>
            @endforelse
        </div>
        <aside class="detail-status-card meeting-tone-{{ $warna }}" aria-labelledby="judul-status">
            <div class="meeting-cover">
                <span class="meeting-cover-label">Pertemuan</span>
                <strong class="meeting-cover-number">{{ $nomor }}</strong>
            </div>
            <div class="detail-status-body">
                <h2 id="judul-status">Status latihan</h2>
                <div class="meeting-status"><i class="ti ti-{{ $ikon }}" aria-hidden="true"></i>{{ $label }}</div>
                <div class="detail-status-section">
                    <span class="detail-muted">{{ $hasil?->status_hasil === 'sementara' ? 'Nilai terakhir · sementara' : 'Nilai terakhir' }}</span>
                    <strong class="detail-score">{{ $hasil?->nilai_akhir !== null ? $hasil->nilai_akhir . '%' : '—' }}</strong>
                    <div class="detail-kkm"><span>KKM per topik</span><strong>{{ $kkm }}%</strong></div>
                    @if ($hasil && $topik->isNotEmpty() && $hasil->status_hasil !== 'sementara')
                        <div class="meeting-topic-progress">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-muted">Ketuntasan topik</span>
                                <span class="fw-semibold">
                                    {{ $topikTuntas }} dari {{ $topik->count() }} topik
                                </span>
                            </div>
                            <div class="progress" style="height: 7px;">
                                <div class="progress-bar bg-success rounded-pill"
                                    role="progressbar"
                                    style="width: {{ ($topikTuntas / $topik->count()) * 100 }}%"
                                    aria-valuenow="{{ $topikTuntas }}"
                                    aria-valuemin="0"
                                    aria-valuemax="{{ $topik->count() }}">
                                </div>
                            </div>
                        </div>
                    @endif
                    @if ($hasil)
                        <a class="detail-result" href="{{ route('latihan.hasil', $hasil) }}">Lihat hasil asesmen <i class="ti ti-arrow-up-right" aria-hidden="true"></i></a>
                    @endif
                </div>
                <div class="detail-status-section">
                    <h3>Tindak lanjut</h3><p>{{ $tindakLanjut }}</p>
                </div>
                <div class="detail-actions">
                    @if ($aktif)
                        <a class="btn btn-primary w-100" href="{{ route('latihan.kerjakan', $aktif) }}">Lanjutkan latihan</a>
                    @elseif (in_array($status, ['belum_mulai', 'remedial', 'tuntas', 'selesai'], true))
                        <form method="POST" action="{{ route('latihan.mulai', $pertemuan) }}">
                            @csrf
                            <button class="btn btn-primary w-100" type="submit">{{ match ($status) { 'remedial' => 'Mulai remedial', 'tuntas', 'selesai' => 'Latihan ulang', default => 'Mulai latihan' } }}</button>
                        </form>
                    @endif
                    @if ($berikutnya)
                        @if ($bisaLanjut)
                            <a class="detail-next" href="{{ route('latihan.detail', $berikutnya) }}">
                                <span><small>Pertemuan berikutnya</small><strong>{{ $berikutnya->judul_pertemuan }}</strong></span><i class="ti ti-arrow-right" aria-hidden="true"></i>
                            </a>
                        @else
                            <button class="detail-next" type="button" disabled>
                                <span><small>Pertemuan berikutnya</small><strong>{{ $berikutnya->judul_pertemuan }}</strong></span><i class="ti ti-lock" aria-hidden="true"></i>
                            </button>
                            <p class="detail-lock-note">Pertemuan berikutnya masih terkunci.</p>
                        @endif
                    @endif
                </div>
            </div>
        </aside>
    </div>
</div>
@endsection
